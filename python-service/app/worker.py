import json
import logging
import os
import signal
import socket
import threading
import time
import uuid

from app.core import operations

logging.basicConfig(level=os.environ.get("LOG_LEVEL", "INFO"))
logger = logging.getLogger("filetool.worker")
RETRYABLE_TASKS = {
    "merge_pdf_task", "split_pdf_task", "compress_pdf_task", "pdf_to_images_task",
    "images_to_pdf_task", "rotate_pdf_task",
}
MAX_RETRIES = 2
RETRY_DELAY_SECONDS = 5


def heartbeat(worker_id, stopped):
    while not stopped.wait(5):
        try:
            operations.heartbeat_worker(worker_id)
        except Exception:
            logger.exception("Worker heartbeat update failed")


def process_job(job, worker_id):
    job_id = job["id"]
    manifest_path = operations.MANIFESTS / f"{job_id}.json"
    payload = operations.job_manifest(job_id)
    if payload is None:
        logger.warning("Discarding queued job without a manifest: %s", job_id)
        operations.finish_queue_job(job_id, worker_id)
        return
    if payload.get("status") in {"SUCCESS", "FAILURE"}:
        operations.finish_queue_job(job_id, worker_id)
        return

    try:
        from app import tasks

        function = getattr(tasks, job["task"])
        operations.record_job_start(job_id)
        result = function(job_id, *json.loads(job["args"]))
        operations.record_completion(job_id, retval=result)
    except Exception as error:
        if job["task"] in RETRYABLE_TASKS and job["attempt"] < MAX_RETRIES:
            started = payload.pop("attempt_started_at", None)
            if started is not None:
                payload["processing_ms"] = payload.get("processing_ms", 0) + max(0, (time.time() - started) * 1000)
            payload["status"] = "PENDING"
            payload["error"] = None
            operations.write_manifest(manifest_path, payload)
            operations.retry_queue_job(job_id, worker_id, RETRY_DELAY_SECONDS)
            logger.warning("Retrying job %s (%s/%s): %s", job_id, job["attempt"] + 1, MAX_RETRIES, error)
        else:
            logger.exception("Job %s failed", job_id)
            operations.record_completion(job_id, error=error)
            operations.finish_queue_job(job_id, worker_id)
    else:
        operations.finish_queue_job(job_id, worker_id)


def main():
    operations.initialize_queue()
    worker_id = f"{socket.gethostname()}-{os.getpid()}-{uuid.uuid4().hex[:8]}"
    stopping = threading.Event()
    heartbeat_stopped = threading.Event()
    signal.signal(signal.SIGTERM, lambda *_: stopping.set())
    signal.signal(signal.SIGINT, lambda *_: stopping.set())
    operations.heartbeat_worker(worker_id)
    beat = threading.Thread(target=heartbeat, args=(worker_id, heartbeat_stopped), daemon=True)
    beat.start()
    logger.info("Python worker %s is ready", worker_id)

    try:
        while not stopping.is_set():
            if operations.queue_paused():
                time.sleep(1)
                continue
            job = operations.claim_job(worker_id)
            if job is None:
                time.sleep(0.5)
                continue
            process_job(job, worker_id)
    finally:
        heartbeat_stopped.set()
        beat.join(timeout=1)
        operations.unregister_worker(worker_id)


if __name__ == "__main__":
    main()
