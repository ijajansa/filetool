import logging
from importlib.util import find_spec
import uuid
from pathlib import Path
from tempfile import NamedTemporaryFile
from typing import Annotated, Literal

from fastapi import APIRouter, Depends, File, Form, HTTPException, UploadFile
from fastapi.responses import FileResponse
from starlette.concurrency import run_in_threadpool

from app.core.operations import OUTPUTS, UPLOADS, enqueue, get_job, job_manifest, job_timing, trusted_request, valid_path
from app.image.background import ready as background_removal_ready
from app.image.processing import (
    INPUT_FORMATS, MAX_BATCH_PIXELS, MAX_DIMENSION, METADATA_FIELDS,
    ImageProcessingError, check_dimensions, inspect_upload, resize_size, rotated_size,
)
from app.image.tessdata import available as ocr_available
from app.tasks import process_images_task

router = APIRouter(prefix="/api/image", tags=["Image"], dependencies=[Depends(trusted_request)])
logger = logging.getLogger(__name__)
MAX_FILES = 30
MAX_FILE_BYTES = 25 * 1024 * 1024
MAX_BATCH_BYTES = 100 * 1024 * 1024

ImageFile = Annotated[UploadFile, File()]
ImageFiles = Annotated[list[UploadFile], File()]
Format = Literal["jpeg", "jpg", "png", "webp", "bmp", "tiff"]
OutputFormat = Annotated[Format | None, Form()]
Quality = Annotated[int, Form(ge=1, le=100)]
Dimension = Annotated[int, Form(ge=1, le=MAX_DIMENSION)]
OptionalDimension = Annotated[int | None, Form(ge=1, le=MAX_DIMENSION)]
Background = Annotated[str | None, Form(pattern=r"^#[0-9a-fA-F]{6}$")]
MetadataField = Literal["title", "artist", "copyright", "comment"]


def format_name(value):
    return {"jpg": "JPEG"}.get(value, value.upper()) if value else None


async def submit(files, operation, *, required_format=None, **options):
    saved = []
    queued = False
    try:
        if not 1 <= len(files) <= MAX_FILES:
            raise HTTPException(422, f"Upload between 1 and {MAX_FILES} images.")
        if sum(file.size or 0 for file in files) > MAX_BATCH_BYTES:
            raise HTTPException(413, "The batch exceeds 100 MiB.")

        UPLOADS.mkdir(parents=True, exist_ok=True, mode=0o700)
        pixels = total_bytes = 0
        for number, file in enumerate(files, start=1):
            extension = Path(file.filename or "").suffix.lower()
            if extension not in INPUT_FORMATS:
                raise HTTPException(422, f"Image {number} must be JPEG, PNG, WebP, BMP, or TIFF.")
            if required_format and INPUT_FORMATS[extension] != required_format:
                raise HTTPException(422, f"Image {number} must be {required_format}.")
            if file.size is not None and file.size > MAX_FILE_BYTES:
                raise HTTPException(413, f"Image {number} exceeds 25 MiB.")

            file_bytes = 0
            with NamedTemporaryFile(dir=UPLOADS, suffix=extension, delete=False) as destination:
                path = Path(destination.name)
                saved.append(path)
                while chunk := await file.read(1024 * 1024):
                    file_bytes += len(chunk)
                    total_bytes += len(chunk)
                    if file_bytes > MAX_FILE_BYTES or total_bytes > MAX_BATCH_BYTES:
                        raise HTTPException(413, "Image upload exceeds the file or batch size limit.")
                    destination.write(chunk)

            try:
                image_format, (width, height) = await run_in_threadpool(inspect_upload, path)
                validate_source_options(operation, options, image_format, width, height)
            except ImageProcessingError as error:
                raise HTTPException(422, f"Image {number}: {error}") from error
            pixels += width * height
            if pixels > MAX_BATCH_PIXELS:
                raise HTTPException(422, "The batch exceeds 120 million pixels.")

        task = await run_in_threadpool(
            enqueue, process_images_task, [str(path) for path in saved], operation, options, kind="image"
        )
        queued = True
        return {"success": True, "job_id": task.id, "status": "PENDING", "input_count": len(saved)}
    except HTTPException:
        raise
    except Exception as error:
        logger.exception("Unable to submit image job")
        raise HTTPException(503, "Unable to submit the image job.") from error
    finally:
        if not queued:
            for path in saved:
                path.unlink(missing_ok=True)
        for file in files:
            await file.close()


def validate_source_options(operation, options, fmt, width, height):
    if operation == "smart-scan" and (fmt not in ("JPEG", "PNG", "WEBP") or min(width, height) < 32):
        raise ImageProcessingError("Use a JPG, PNG, or WebP photo at least 32 pixels wide and high.")
    if operation == "crop":
        if options["left"] + options["width"] > width or options["top"] + options["height"] > height:
            raise ImageProcessingError("The crop area must fit inside the image.")
    if operation in ("resize", "bulk-resize", "adjust-dimensions"):
        resize_size(width, height, options)
    if operation == "rotate":
        check_dimensions(*rotated_size(width, height, options["degrees"]))
    if options.get("target_kb") and (options.get("format") or fmt) not in ("JPEG", "WEBP"):
        raise ImageProcessingError("A target file size requires JPEG or WebP output.")
    if operation == "metadata" and options["action"] == "edit" and fmt not in ("JPEG", "PNG", "WEBP"):
        raise ImageProcessingError("Metadata editing supports JPEG, PNG, and WebP.")


def resize_options(width: OptionalDimension = None, height: OptionalDimension = None):
    if width is None and height is None:
        raise HTTPException(422, "Provide a width, height, or both.")
    return {"width": width, "height": height}


@router.post("/compress", status_code=202)
async def compress(file: ImageFile, quality: Quality = 75, format: OutputFormat = None):
    return await submit([file], "compress", quality=quality, format=format_name(format))


@router.post("/resize", status_code=202)
async def resize(file: ImageFile, dimensions: Annotated[dict, Depends(resize_options)]):
    return await submit([file], "resize", **dimensions)


@router.post("/remove-background", status_code=202)
async def remove_background(file: ImageFile):
    if not background_removal_ready():
        raise HTTPException(503, "The background-removal model is temporarily unavailable.")
    return await submit([file], "remove-background", format="PNG")


@router.post("/crop", status_code=202)
async def crop(
    file: ImageFile,
    left: Annotated[int, Form(ge=0, lt=MAX_DIMENSION)],
    top: Annotated[int, Form(ge=0, lt=MAX_DIMENSION)],
    width: Dimension,
    height: Dimension,
):
    return await submit([file], "crop", left=left, top=top, width=width, height=height)


@router.post("/jpg-to-png", status_code=202)
async def jpg_to_png(file: ImageFile):
    return await submit([file], "jpg-to-png", required_format="JPEG", format="PNG")


@router.post("/png-to-jpg", status_code=202)
async def png_to_jpg(file: ImageFile, quality: Quality = 90, background: Background = None):
    return await submit([file], "png-to-jpg", required_format="PNG", format="JPEG", quality=quality, background=background)


@router.post("/to-webp", status_code=202)
async def to_webp(file: ImageFile, quality: Quality = 85, lossless: Annotated[bool, Form()] = False):
    return await submit([file], "to-webp", format="WEBP", quality=quality, lossless=lossless)


@router.post("/to-pdf", status_code=202)
async def to_pdf(files: ImageFiles, dpi: Annotated[int, Form(ge=72, le=300)] = 150):
    return await submit(files, "to-pdf", dpi=dpi)


@router.post("/smart-scan", status_code=202)
async def smart_scan(
    files: ImageFiles,
    language: Annotated[Literal["eng", "ara", "eng+ara"], Form()] = "eng",
    mode: Annotated[Literal["color", "grayscale", "black_white"], Form()] = "color",
    auto_crop: Annotated[bool, Form()] = True,
):
    if len(files) > 12:
        raise HTTPException(422, "Smart Scan accepts up to 12 pages per job.")
    if find_spec("cv2") is None or not ocr_available(language):
        raise HTTPException(503, "Smart Scan is temporarily unavailable for the selected language.")
    return await submit(files, "smart-scan", language=language, mode=mode, auto_crop=auto_crop)


@router.post("/rotate", status_code=202)
async def rotate(file: ImageFile, degrees: Annotated[int, Form(ge=-360, le=360)]):
    return await submit([file], "rotate", degrees=degrees)


@router.post("/flip", status_code=202)
async def flip(file: ImageFile, direction: Annotated[Literal["horizontal", "vertical"], Form()]):
    return await submit([file], "flip", direction=direction)


@router.post("/bulk-compress", status_code=202)
async def bulk_compress(files: ImageFiles, quality: Quality = 75, format: OutputFormat = None):
    return await submit(files, "bulk-compress", quality=quality, format=format_name(format))


@router.post("/bulk-resize", status_code=202)
async def bulk_resize(files: ImageFiles, dimensions: Annotated[dict, Depends(resize_options)]):
    return await submit(files, "bulk-resize", **dimensions)


@router.post("/metadata", status_code=202)
async def metadata(
    file: ImageFile,
    action: Annotated[Literal["inspect", "strip", "edit"], Form()] = "inspect",
    title: Annotated[str | None, Form(max_length=500)] = None,
    artist: Annotated[str | None, Form(max_length=500)] = None,
    copyright: Annotated[str | None, Form(max_length=500)] = None,
    comment: Annotated[str | None, Form(max_length=500)] = None,
    clear_fields: Annotated[list[MetadataField] | None, Form()] = None,
):
    values = {"title": title, "artist": artist, "copyright": copyright, "comment": comment}
    # EXIF ASCII fields do not have a portable representation for Unicode.
    if action == "edit" and any(value and not value.isascii() for key, value in values.items() if key != "comment"):
        raise HTTPException(422, "Title, artist, and copyright use ASCII in EXIF. The comment accepts Unicode.")
    fields = {name: values[name] for name in METADATA_FIELDS if values[name] is not None}
    for name in clear_fields or []:
        fields[name] = ""
    if action == "edit" and not fields:
        raise HTTPException(422, "Provide at least one metadata field to edit or clear.")
    return await submit([file], "metadata", action=action, fields=fields)


@router.post("/convert", status_code=202)
async def convert(file: ImageFile, format: Annotated[Format, Form()], quality: Quality = 90, background: Background = None):
    return await submit([file], "convert", format=format_name(format), quality=quality, background=background)


@router.post("/optimize-quality", status_code=202)
async def optimize_quality(
    file: ImageFile,
    format: OutputFormat = None,
    quality: Quality = 85,
    target_kb: Annotated[int | None, Form(ge=1, le=25 * 1024)] = None,
):
    return await submit([file], "optimize-quality", format=format_name(format), quality=quality, target_kb=target_kb)


@router.post("/adjust-dimensions", status_code=202)
async def adjust_dimensions(
    file: ImageFile,
    width: Dimension,
    height: Dimension,
    mode: Annotated[Literal["pad", "fill", "stretch"], Form()] = "pad",
    background: Background = None,
):
    return await submit([file], "adjust-dimensions", width=width, height=height, mode=mode, background=background)


def image_job(job_id):
    manifest = job_manifest(job_id)
    if not manifest or manifest.get("kind") != "image":
        raise HTTPException(404, "Image job not found.")
    return get_job(str(job_id))


@router.get("/status/{job_id}")
def status(job_id: uuid.UUID):
    task = image_job(job_id)
    response = {"success": True, "job_id": str(job_id), "status": task.status}
    if response["status"] == "SUCCESS":
        if isinstance(task.result, dict) and task.result.get("success") is False:
            response["status"] = "FAILURE"
            response["error"] = task.result.get("message", "Image processing failed.")
        else:
            response["result"] = {key: value for key, value in task.result.items() if key not in ("file_path", "kind")}
    elif response["status"] == "FAILURE":
        response["error"] = task.error or "Image processing failed."
    if timing := job_timing(str(job_id)):
        response["timing"] = timing
    return response


@router.get("/download/{job_id}")
def download(job_id: uuid.UUID):
    task = image_job(job_id)
    if not task.successful():
        raise HTTPException(409, "The image result is not ready.")
    result = task.result
    path = valid_path(result["file_path"], OUTPUTS)
    if not path or path.parent != OUTPUTS / str(job_id) or not path.is_file():
        raise HTTPException(404, "The image result is unavailable.")
    return FileResponse(path, media_type=result["content_type"], filename=result["filename"],
                        headers={"Cache-Control": "private, no-store", "X-Content-Type-Options": "nosniff"})


@router.get("/preview/{job_id}/{page}")
def scan_preview(job_id: uuid.UUID, page: int):
    task = image_job(job_id)
    if not task.successful() or not 1 <= page <= task.result.get("preview_count", 0):
        raise HTTPException(404, "Scan preview is unavailable.")
    directory = OUTPUTS / str(job_id)
    path = valid_path(str(directory / f"scan-preview-{page}.jpg"), OUTPUTS)
    if not path or path.parent != directory or not path.is_file():
        raise HTTPException(404, "Scan preview is unavailable.")
    return FileResponse(path, media_type="image/jpeg",
                        headers={"Cache-Control": "private, no-store", "X-Content-Type-Options": "nosniff"})
