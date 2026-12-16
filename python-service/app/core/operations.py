import json
import os
import secrets
import sqlite3
import shutil
import time
import uuid
from contextlib import contextmanager
from functools import lru_cache
from ipaddress import ip_address
from pathlib import Path
from tempfile import NamedTemporaryFile

from fastapi import APIRouter, HTTPException, Request
from pypdf import PdfReader
from starlette.concurrency import run_in_threadpool
from starlette.datastructures import UploadFile


ROOT = Path("storage").resolve()
UPLOADS = ROOT / "uploads"
OUTPUTS = ROOT / "processed"
MANIFESTS = ROOT / "manifests"
router = APIRouter()
QUEUE_DB = ROOT / "jobs.sqlite3"
WORKER_LEASE_SECONDS = 30


class JobResult:
    def __init__(self, payload):
        self.status = payload.get("status", "PENDING")
        self.result = payload.get("result")
        self.error = payload.get("error")

    def successful(self):
        return self.status == "SUCCESS"

    def failed(self):
        return self.status == "FAILURE"


def trusted_request(request: Request):
    key = os.environ.get("FILETOOL_INTERNAL_TOKEN")
    if key:
        candidate = request.headers.get("Authorization", "")
        allowed = secrets.compare_digest(candidate.encode(), f"Bearer {key}".encode())
    else:
        try:
            allowed = request.client is not None and ip_address(request.client.host).is_loopback
        except ValueError:
            allowed = False
    if not allowed:
        raise HTTPException(status_code=401, detail="Processing service authentication required")


async def enforce_page_limit(request: Request):
    configured = request.headers.get("X-FileTool-Max-Pages")
    if request.method != "POST" or configured is None:
        return
    if not configured.isascii() or not configured.isdecimal() or len(configured) > 6:
        raise HTTPException(status_code=422, detail="Invalid PDF page limit")

    limit = int(configured)
    values = await request.form()
    password = values.get("password")
    for _, value in values.multi_items():
        if isinstance(value, UploadFile) and (value.filename or "").lower().endswith(".pdf"):
            try:
                def count():
                    reader = PdfReader(value.file)
                    if reader.is_encrypted:
                        reader.decrypt(password if isinstance(password, str) else "")
                    return len(reader.pages)

                pages = await run_in_threadpool(count)
            except Exception as error:
                raise HTTPException(status_code=422, detail="The PDF page count could not be checked") from error
            finally:
                await value.seek(0)
            if pages > limit:
                raise HTTPException(status_code=422, detail=f"Each PDF may contain at most {limit} pages")


def write_manifest(path: Path, payload: dict):
    path.parent.mkdir(parents=True, exist_ok=True)
    with NamedTemporaryFile(mode="w", dir=path.parent, delete=False, encoding="utf-8") as temporary:
        json.dump(payload, temporary)
        staged = Path(temporary.name)
    staged.replace(path)


def valid_path(value, directory):
    if not isinstance(value, str):
        return None
    path = Path(value).resolve()
    return path if path != directory and path.is_relative_to(directory) else None


def enqueue(task, *args, kind=None):
    identifier = str(uuid.uuid4())
    submitted = args[0] if isinstance(args[0], list) else [args[0]]
    originals = [str(path) for entry in submitted if (path := valid_path(entry, UPLOADS))]
    outputs = [str(OUTPUTS / identifier), str(OUTPUTS / f"{identifier}.pdf")]
    if len(args) > 1 and (path := valid_path(args[1], OUTPUTS)):
        outputs.append(str(path))
    manifest = MANIFESTS / f"{identifier}.json"
    payload = {
        "inputs": originals, "outputs": outputs, "submitted_at": time.time(),
        "finished_at": None, "status": "PENDING", "result": None, "error": None,
    }
    if kind is not None:
        payload["kind"] = kind
    write_manifest(manifest, payload)
    try:
        queue_job(identifier, task.__name__, args, time.time())
        return type("QueuedJob", (), {"id": identifier})()
    except Exception:
        manifest.unlink(missing_ok=True)
        raise


def record_job_start(task_id):
    manifest = MANIFESTS / f"{task_id}.json"
    try:
        payload = json.loads(manifest.read_text())
    except FileNotFoundError:
        return
    started = time.time()
    payload.setdefault("first_started_at", started)
    payload["attempt_started_at"] = started
    payload["status"] = "STARTED"
    write_manifest(manifest, payload)


def job_manifest(task_id):
    try:
        identifier = uuid.UUID(str(task_id))
        return json.loads((MANIFESTS / f"{identifier}.json").read_text())
    except (FileNotFoundError, ValueError, TypeError):
        return None


def job_timing(task_id):
    payload = job_manifest(task_id)
    if payload is None:
        return None
    if payload.get("finished_at") is None or "first_started_at" not in payload or "submitted_at" not in payload:
        return None
    return {
        "processing_ms": round(payload.get("processing_ms", 0)),
        "queue_wait_ms": max(0, round((payload["first_started_at"] - payload["submitted_at"]) * 1000)),
    }


def record_completion(task_id, retval=None, error=None):
    manifest = MANIFESTS / f"{task_id}.json"
    if not manifest.is_file():
        return
    payload = json.loads(manifest.read_text())
    finished = time.time()
    start = payload.pop("attempt_started_at", None)
    if start is not None:
        payload["processing_ms"] = payload.get("processing_ms", 0) + max(0, (finished - start) * 1000)
    outputs = []
    if isinstance(retval, dict):
        outputs = list(retval.get("files") or [])
        if retval.get("file_path"):
            outputs.append(retval["file_path"])
    for output in outputs:
        if path := valid_path(output, OUTPUTS):
            payload["outputs"].append(str(path))
    payload["finished_at"] = finished
    payload["status"] = "FAILURE" if error else "SUCCESS"
    payload["result"] = retval
    payload["error"] = str(error) if error else None
    write_manifest(manifest, payload)


def get_job(job_id):
    payload = job_manifest(job_id)
    if payload is None:
        payload = {"status": "PENDING", "result": None, "error": None}
    return JobResult(payload)


@contextmanager
def queue_connection():
    QUEUE_DB.parent.mkdir(parents=True, exist_ok=True)
    connection = sqlite3.connect(QUEUE_DB, timeout=10)
    connection.row_factory = sqlite3.Row
    connection.execute("PRAGMA busy_timeout = 10000")
    try:
        yield connection
    except Exception:
        connection.rollback()
        raise
    else:
        connection.commit()
    finally:
        connection.close()


def initialize_queue():
    with queue_connection() as connection:
        connection.execute("PRAGMA journal_mode = WAL")
        connection.executescript("""
            CREATE TABLE IF NOT EXISTS processing_jobs (
                id TEXT PRIMARY KEY,
                task TEXT NOT NULL,
                args TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'PENDING',
                attempt INTEGER NOT NULL DEFAULT 0,
                available_at REAL NOT NULL,
                worker_id TEXT,
                lease_at REAL
            );
            CREATE INDEX IF NOT EXISTS processing_jobs_ready
                ON processing_jobs(status, available_at);
            CREATE TABLE IF NOT EXISTS processing_workers (
                id TEXT PRIMARY KEY,
                last_seen REAL NOT NULL,
                current_job TEXT
            );
            CREATE TABLE IF NOT EXISTS processing_controls (
                name TEXT PRIMARY KEY,
                value TEXT NOT NULL
            );
            INSERT OR IGNORE INTO processing_controls(name, value)
                VALUES ('paused', '0');
        """)


def queue_job(job_id, task, args, submitted_at):
    initialize_queue()
    with queue_connection() as connection:
        connection.execute(
            "INSERT INTO processing_jobs(id, task, args, available_at) VALUES (?, ?, ?, ?)",
            (job_id, task, json.dumps(args), submitted_at),
        )


def claim_job(worker_id):
    now = time.time()
    with queue_connection() as connection:
        connection.execute("BEGIN IMMEDIATE")
        connection.execute(
            "UPDATE processing_jobs SET status = 'PENDING', worker_id = NULL, lease_at = NULL "
            "WHERE status = 'STARTED' AND lease_at < ?", (now - WORKER_LEASE_SECONDS,),
        )
        job = connection.execute(
            "SELECT * FROM processing_jobs WHERE status = 'PENDING' AND available_at <= ? "
            "ORDER BY available_at, rowid LIMIT 1", (now,),
        ).fetchone()
        if job is None:
            connection.commit()
            return None
        connection.execute(
            "UPDATE processing_jobs SET status = 'STARTED', worker_id = ?, lease_at = ? WHERE id = ?",
            (worker_id, now, job["id"]),
        )
        connection.execute(
            "INSERT INTO processing_workers(id, last_seen, current_job) VALUES (?, ?, ?) "
            "ON CONFLICT(id) DO UPDATE SET last_seen = excluded.last_seen, current_job = excluded.current_job",
            (worker_id, now, job["id"]),
        )
        connection.commit()
        return {**dict(job), "worker_id": worker_id}


def heartbeat_worker(worker_id):
    now = time.time()
    with queue_connection() as connection:
        connection.execute(
            "INSERT INTO processing_workers(id, last_seen, current_job) VALUES (?, ?, NULL) "
            "ON CONFLICT(id) DO UPDATE SET last_seen = excluded.last_seen",
            (worker_id, now),
        )
        connection.execute(
            "UPDATE processing_jobs SET lease_at = ? WHERE worker_id = ? AND status = 'STARTED'",
            (now, worker_id),
        )


def finish_queue_job(job_id, worker_id):
    with queue_connection() as connection:
        connection.execute("DELETE FROM processing_jobs WHERE id = ?", (job_id,))
        connection.execute(
            "UPDATE processing_workers SET current_job = NULL, last_seen = ? WHERE id = ?",
            (time.time(), worker_id),
        )


def unregister_worker(worker_id):
    with queue_connection() as connection:
        connection.execute("DELETE FROM processing_workers WHERE id = ?", (worker_id,))


def retry_queue_job(job_id, worker_id, delay_seconds):
    now = time.time()
    with queue_connection() as connection:
        connection.execute(
            "UPDATE processing_jobs SET status = 'PENDING', attempt = attempt + 1, "
            "available_at = ?, worker_id = NULL, lease_at = NULL WHERE id = ?",
            (now + delay_seconds, job_id),
        )
        connection.execute(
            "UPDATE processing_workers SET current_job = NULL, last_seen = ? WHERE id = ?",
            (now, worker_id),
        )


def queue_paused():
    with queue_connection() as connection:
        row = connection.execute("SELECT value FROM processing_controls WHERE name = 'paused'").fetchone()
        return row is not None and row["value"] == "1"


@router.post("/internal/cleanup")
def cleanup(retention_hours: int = 24):
    if not 1 <= retention_hours <= 720:
        raise HTTPException(status_code=422, detail="Retention must be between 1 and 720 hours")
    cutoff = time.time() - retention_hours * 3600
    removed = 0
    for manifest in MANIFESTS.glob("*.json"):
        payload = json.loads(manifest.read_text())
        if payload["finished_at"] is None or payload["finished_at"] > cutoff:
            continue
        for field, root in (("inputs", UPLOADS), ("outputs", OUTPUTS)):
            for name in payload[field]:
                if path := valid_path(name, root):
                    if path.is_dir():
                        if field == "outputs" and path == root / manifest.stem:
                            for child in path.iterdir():
                                if child.is_file() and not child.is_symlink():
                                    child.unlink(missing_ok=True)
                            path.rmdir()
                        continue
                    path.unlink(missing_ok=True)
                    if field == "outputs" and path.parent != root:
                        try:
                            path.parent.rmdir()
                        except OSError:
                            pass
        manifest.unlink(missing_ok=True)
        removed += 1
    return {"success": True, "removed_jobs": removed}


@lru_cache(maxsize=1)
def storage_bytes(_minute):
    total = 0
    for root in (UPLOADS, OUTPUTS):
        for directory, _, names in os.walk(root):
            for name in names:
                file = Path(directory) / name
                try:
                    if not file.is_symlink():
                        total += file.stat().st_size
                except FileNotFoundError:
                    pass
    return total


@router.post("/internal/workers")
def control_workers(paused: bool):
    try:
        initialize_queue()
        with queue_connection() as connection:
            connection.execute(
                "UPDATE processing_controls SET value = ? WHERE name = 'paused'",
                ("1" if paused else "0",),
            )
            replies = connection.execute(
                "SELECT COUNT(*) FROM processing_workers WHERE last_seen >= ?",
                (time.time() - WORKER_LEASE_SECONDS,),
            ).fetchone()[0]
    except Exception as error:
        raise HTTPException(status_code=503, detail="Worker control could not be confirmed") from error

    return {"success": True, "workers_paused": paused, "acknowledged_workers": replies}


def cpu_counters():
    parts = Path("/proc/stat").read_text().splitlines()[0].split()[1:9]
    values = list(map(int, parts))
    return sum(values), values[3] + values[4]


def resources():
    disk = shutil.disk_usage(ROOT)
    cpu = None
    ram = None
    try:
        before, idle_before = cpu_counters()
        time.sleep(0.08)
        after, idle_after = cpu_counters()
        if after > before:
            cpu = round(100 * (1 - (idle_after - idle_before) / (after - before)), 1)
        total = available = 0
        for line in Path("/proc/meminfo").read_text().splitlines():
            if line.startswith("MemTotal:"):
                total = int(line.split()[1]) * 1024
            if line.startswith("MemAvailable:"):
                available = int(line.split()[1]) * 1024
        if total:
            ram = {"total_bytes": total, "used_bytes": total - available}
    except (OSError, ValueError, IndexError):
        pass

    return {"cpu_percent": cpu, "ram": ram, "disk": {"total_bytes": disk.total, "used_bytes": disk.used}}


@router.get("/internal/operations")
def operations():
    pending = None
    workers = None
    paused = None
    try:
        initialize_queue()
        with queue_connection() as connection:
            pending = connection.execute(
                "SELECT COUNT(*) FROM processing_jobs WHERE status = 'PENDING'",
            ).fetchone()[0]
            pause_row = connection.execute(
                "SELECT value FROM processing_controls WHERE name = 'paused'",
            ).fetchone()
            paused = pause_row is not None and pause_row["value"] == "1"
            workers = connection.execute(
                "SELECT COUNT(*) FROM processing_workers WHERE last_seen >= ?",
                (time.time() - WORKER_LEASE_SECONDS,),
            ).fetchone()[0]
    except Exception:
        pass

    return {
        "success": True,
        "storage_bytes": storage_bytes(int(time.time() // 60)),
        "queued_messages": pending,
        "responding_workers": workers,
        "workers_paused": paused,
        **resources(),
    }
