import re
import uuid
import zipfile
from pathlib import Path
from tempfile import NamedTemporaryFile

from fastapi import APIRouter, UploadFile, File, HTTPException, Form, Depends
from fastapi.responses import FileResponse
from starlette.background import BackgroundTask
from app.core.operations import enqueue, enforce_page_limit, get_job, job_manifest, job_timing, trusted_request
from app.tasks import (
    merge_pdf_task,
    split_pdf_task,
    compress_pdf_task,
    pdf_to_images_task,
    images_to_pdf_task,
    rotate_pdf_task,
    protect_pdf_task,
    unlock_pdf_task,
    watermark_pdf_task,
    delete_pdf_pages_task,
    extract_pdf_pages_task,
    pdf_to_word_task,
    word_to_pdf_task,
    document_conversion_task,
)

router = APIRouter(
    prefix="/api/pdf", tags=["PDF"],
    dependencies=[Depends(trusted_request), Depends(enforce_page_limit)],
)

UPLOAD_DIR = Path("storage/uploads")
UPLOAD_DIR.mkdir(parents=True, exist_ok=True)

DOCUMENT_CONVERSIONS = {
    "excel-to-pdf": {"extensions": {".xlsx", ".xls"}, "output": ".pdf"},
    "powerpoint-to-pdf": {"extensions": {".pptx", ".ppt"}, "output": ".pdf"},
    "pdf-to-excel": {"extensions": {".pdf"}, "output": ".xlsx"},
    "pdf-to-powerpoint": {"extensions": {".pdf"}, "output": ".pptx"},
    "html-to-pdf": {"extensions": {".html", ".htm"}, "output": ".pdf"},
    "pdf-to-html": {"extensions": {".pdf"}, "output": ".html"},
    "text-to-pdf": {"extensions": {".txt"}, "output": ".pdf"},
    "csv-to-excel": {"extensions": {".csv"}, "output": ".xlsx"},
    "excel-to-csv": {"extensions": {".xlsx", ".xls"}, "output": ".csv"},
    "json-to-excel": {"extensions": {".json"}, "output": ".xlsx"},
}


@router.post("/document/{operation}")
async def submit_document_conversion(operation: str, file: UploadFile = File(...)):
    configuration = DOCUMENT_CONVERSIONS.get(operation)
    if configuration is None:
        raise HTTPException(status_code=404, detail="Document conversion not found")
    extension = Path(file.filename or "").suffix.lower()
    if extension not in configuration["extensions"]:
        raise HTTPException(status_code=422, detail="This file type is not supported for this conversion")

    source = UPLOAD_DIR / f"{uuid.uuid4()}{extension}"
    size = 0
    try:
        with source.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                size += len(chunk)
                if size > 50 * 1024 * 1024:
                    raise HTTPException(status_code=413, detail="The uploaded file is too large")
                destination.write(chunk)
        if size == 0:
            raise HTTPException(status_code=422, detail="The uploaded file is empty")
        output = Path("storage/processed") / f"{uuid.uuid4()}{configuration['output']}"
        task = enqueue(document_conversion_task, str(source.resolve()), operation.replace("-", "_"), str(output.resolve()))
        return {"success": True, "message": "Document conversion job submitted successfully", "job_id": task.id, "status": "PENDING"}
    except HTTPException:
        source.unlink(missing_ok=True)
        raise
    except Exception as error:
        source.unlink(missing_ok=True)
        raise HTTPException(status_code=500, detail="Unable to submit document conversion job") from error
    finally:
        await file.close()


@router.post("/merge")
async def upload_and_merge_pdfs(
    files: list[UploadFile] = File(...)
):
    if len(files) < 2:
        raise HTTPException(
            status_code=422,
            detail="At least two PDF files are required"
        )

    saved_files = []

    try:
        for uploaded_file in files:

            if not uploaded_file.filename.lower().endswith(".pdf"):
                raise HTTPException(
                    status_code=422,
                    detail=f"{uploaded_file.filename} is not a PDF"
                )

            file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"

            with file_path.open("wb") as destination:
                while chunk := await uploaded_file.read(1024 * 1024):
                    destination.write(chunk)

            saved_files.append(str(file_path.resolve()))

        task = enqueue(merge_pdf_task, saved_files)

        return {
            "success": True,
            "message": "PDF merge job submitted successfully",
            "job_id": task.id,
            "status": "PENDING"
        }

    except HTTPException:
        raise

    except Exception as error:
        for path in saved_files:
            Path(path).unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF merge job"
        )

    finally:
        for uploaded_file in files:
            await uploaded_file.close()

def pdf_job(job_id: str):
    manifest = job_manifest(job_id)
    if manifest and manifest.get("kind") == "image":
        raise HTTPException(status_code=404, detail="PDF job not found")
    return get_job(job_id)


@router.get("/status/{job_id}")
def get_pdf_merge_status(job_id: str):

    task = pdf_job(job_id)

    response = {
        "success": True,
        "job_id": job_id,
        "status": task.status
    }

    if task.successful():
        result = task.result
        if isinstance(result, dict) and result.get("success") is False:
            response["status"] = "FAILURE"
            response["error"] = result.get("message", "PDF processing failed")
        else:
            response["result"] = result

    elif task.failed():
        response["error"] = task.error or "PDF processing failed"

    timing = job_timing(job_id)
    if timing is not None:
        response["timing"] = timing

    return response


PROCESSED_DIR = Path("storage/processed").resolve()


@router.get("/download/{job_id}")
def download_merged_pdf(job_id: str):

    task = pdf_job(job_id)

    if not task.successful():
        raise HTTPException(
            status_code=400,
            detail="PDF processing is not completed yet"
        )

    result = task.result

    if not isinstance(result, dict) or not result.get("success"):
        raise HTTPException(
            status_code=404,
            detail="Processed PDF not found"
        )

    file_path = Path(
        result.get("file_path", "")
    ).resolve() if result.get("file_path") else None

    if file_path is None and result.get("files"):
        raise HTTPException(
            status_code=400,
            detail="Use the ZIP download endpoint for jobs with multiple files"
        )

    content_types = {
        ".pdf": "application/pdf",
        ".xlsx": "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
        ".pptx": "application/vnd.openxmlformats-officedocument.presentationml.presentation",
        ".html": "text/html",
        ".csv": "text/csv",
    }
    content_type = content_types.get(file_path.suffix.lower()) if file_path else None
    if file_path is None or content_type is None:
        raise HTTPException(status_code=404, detail="Processed document not found")

    if not file_path.is_relative_to(PROCESSED_DIR):
        raise HTTPException(
            status_code=403,
            detail="Invalid file location"
        )

    if not file_path.is_file():
        raise HTTPException(
            status_code=404,
            detail="PDF file does not exist"
        )

    return FileResponse(
        path=file_path,
        media_type=content_type,
        filename="filetool-merged.pdf" if file_path.suffix.lower() == ".pdf" else f"filetool-converted{file_path.suffix.lower()}"
    )

@router.post("/split")
async def upload_and_split_pdf(
    file: UploadFile = File(...),
    ranges: str | None = Form(default=None, max_length=1000),
):
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    page_ranges = None
    if ranges and ranges.strip():
        page_ranges = []
        for value in ranges.split(","):
            match = re.fullmatch(r"([1-9][0-9]*)(?:\s*-\s*([1-9][0-9]*))?", value.strip())
            if not match:
                raise HTTPException(status_code=422, detail="Enter page ranges such as 1-3, 5")
            first, last = int(match[1]), int(match[2] or match[1])
            if last < first:
                raise HTTPException(status_code=422, detail="A page range must end at or after its start")
            page_ranges.append((first, last))

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(split_pdf_task, str(file_path.resolve()), page_ranges)

        return {
            "success": True,
            "message": "PDF split job submitted successfully",
            "job_id": task.id,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF split job"
        )

    finally:
        await file.close()
        
def download_zip(job_id: str, filename: str, extensions: set[str]):
    task = pdf_job(job_id)
    if not task.successful():
        raise HTTPException(status_code=400, detail="PDF processing has not completed")

    result = task.result
    if not isinstance(result, dict) or not result.get("success") or not result.get("files"):
        raise HTTPException(status_code=404, detail="No files are available for this download")

    paths = [Path(file).resolve() for file in result["files"]]
    output_dir = paths[0].parent
    if not output_dir.is_relative_to(PROCESSED_DIR):
        raise HTTPException(status_code=403, detail="Invalid file location")

    for path in paths:
        if path.parent != output_dir:
            raise HTTPException(status_code=403, detail="Invalid file location")
        if not path.is_file() or path.suffix.lower() not in extensions:
            raise HTTPException(status_code=404, detail="A requested file is unavailable")

    with NamedTemporaryFile(suffix=".zip", delete=False) as temporary:
        archive_path = Path(temporary.name)
    try:
        with zipfile.ZipFile(archive_path, "w", zipfile.ZIP_DEFLATED) as archive:
            for path in paths:
                archive.write(path, arcname=path.name)
    except Exception:
        archive_path.unlink(missing_ok=True)
        raise

    return FileResponse(
        path=archive_path,
        media_type="application/zip",
        filename=filename,
        background=BackgroundTask(archive_path.unlink, missing_ok=True),
    )


@router.get("/download-split/{job_id}")
def download_split_pdfs(job_id: str):
    return download_zip(job_id, "filetool-split-pages.zip", {".pdf"})


@router.post("/compress")
async def upload_and_compress_pdf(
    file: UploadFile = File(...),
    quality: str = "ebook"
):
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    allowed_qualities = ["screen", "ebook", "printer", "prepress"]

    if quality not in allowed_qualities:
        raise HTTPException(
            status_code=422,
            detail="Invalid compression quality"
        )

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(compress_pdf_task, 
            str(file_path.resolve()),
            quality
        )

        return {
            "success": True,
            "message": "PDF compression job submitted successfully",
            "job_id": task.id,
            "quality": quality,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF compression job"
        )

    finally:
        await file.close()
        
@router.post("/to-images")
async def convert_pdf_to_images(
    file: UploadFile = File(...),
    image_format: str = "jpg",
    dpi: int = 150
):
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    if image_format not in ["jpg", "png"]:
        raise HTTPException(
            status_code=422,
            detail="Format must be jpg or png"
        )

    if not 72 <= dpi <= 600:
        raise HTTPException(
            status_code=422,
            detail="DPI must be between 72 and 600"
        )

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(pdf_to_images_task, 
            str(file_path.resolve()),
            image_format,
            dpi
        )

        return {
            "success": True,
            "message": "PDF to images job submitted successfully",
            "job_id": task.id,
            "format": image_format,
            "dpi": dpi,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF conversion job"
        )

    finally:
        await file.close()


@router.get("/download-images/{job_id}")
def download_pdf_images(job_id: str):
    return download_zip(job_id, "filetool-converted-images.zip", {".jpg", ".jpeg", ".png"})


@router.post("/images-to-pdf")
async def convert_images_to_pdf(
    files: list[UploadFile] = File(...)
):
    if not files:
        raise HTTPException(
            status_code=422,
            detail="At least one image is required"
        )

    if len(files) > 50:
        raise HTTPException(
            status_code=422,
            detail="Maximum 50 images are allowed"
        )

    allowed_extensions = [".jpg", ".jpeg", ".png"]

    saved_files = []

    try:
        for uploaded_file in files:

            extension = Path(uploaded_file.filename).suffix.lower()

            if extension not in allowed_extensions:
                raise HTTPException(
                    status_code=422,
                    detail=f"Unsupported image format: {uploaded_file.filename}"
                )

            file_path = UPLOAD_DIR / f"{uuid.uuid4()}{extension}"

            with file_path.open("wb") as destination:
                while chunk := await uploaded_file.read(1024 * 1024):
                    destination.write(chunk)

            saved_files.append(str(file_path.resolve()))

        task = enqueue(images_to_pdf_task, saved_files)

        return {
            "success": True,
            "message": "Images to PDF job submitted successfully",
            "job_id": task.id,
            "total_images": len(saved_files),
            "status": "PENDING"
        }

    except HTTPException:
        for path in saved_files:
            Path(path).unlink(missing_ok=True)
        raise

    except Exception:
        for path in saved_files:
            Path(path).unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit Images to PDF job"
        )

    finally:
        for uploaded_file in files:
            await uploaded_file.close()


@router.post("/rotate")
async def upload_and_rotate_pdf(
    file: UploadFile = File(...),
    rotation: int = 90,
    pages: list[int] | None = Form(default=None)
):
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    if rotation not in [90, 180, 270]:
        raise HTTPException(
            status_code=422,
            detail="Rotation must be 90, 180 or 270"
        )

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(rotate_pdf_task, 
            str(file_path.resolve()),
            rotation,
            pages
        )

        return {
            "success": True,
            "message": "PDF rotation job submitted successfully",
            "job_id": task.id,
            "rotation": rotation,
            "pages": pages if pages is not None else "all",
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF rotation job"
        )

    finally:
        await file.close()

@router.post("/protect")
async def upload_and_protect_pdf(
    file: UploadFile = File(...),
    password: str = Form(...)
):
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    if len(password) < 4:
        raise HTTPException(
            status_code=422,
            detail="Password must be at least 4 characters"
        )

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(protect_pdf_task, 
            str(file_path.resolve()),
            str((PROCESSED_DIR / f"{uuid.uuid4()}.pdf").resolve()),
            password
        )

        return {
            "success": True,
            "message": "PDF protection job submitted successfully",
            "job_id": task.id,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF protection job"
        )

    finally:
        await file.close()
        
@router.post("/unlock")
async def upload_and_unlock_pdf(
    file: UploadFile = File(...),
    password: str = Form(...)
):
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    if not password:
        raise HTTPException(
            status_code=422,
            detail="PDF password is required"
        )

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"
    output_path = PROCESSED_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(unlock_pdf_task, 
            str(file_path.resolve()),
            str(output_path.resolve()),
            password
        )

        return {
            "success": True,
            "message": "PDF unlock job submitted successfully",
            "job_id": task.id,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF unlock job"
        )

    finally:
        await file.close()
        

async def submit_single_pdf(file: UploadFile, task, message: str, *options):
    if not file.filename or not file.filename.lower().endswith(".pdf"):
        raise HTTPException(status_code=422, detail="Only PDF files are allowed")

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"
    output_path = PROCESSED_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        job = enqueue(task, str(file_path.resolve()), str(output_path), *options)
    except Exception as error:
        file_path.unlink(missing_ok=True)
        raise HTTPException(status_code=500, detail="Unable to submit PDF job") from error
    finally:
        await file.close()

    return {"success": True, "message": message, "job_id": job.id, "status": "PENDING"}


@router.post("/watermark")
async def upload_and_watermark_pdf(
    file: UploadFile = File(...),
    watermark_text: str = Form(..., max_length=200),
    opacity: float = Form(0.3, ge=0, le=1),
    rotation: int = Form(45, ge=-360, le=360),
    position: str = Form("center"),
):
    if not watermark_text.strip():
        raise HTTPException(status_code=422, detail="Watermark text is required")
    if position not in ("top", "center", "bottom"):
        raise HTTPException(status_code=422, detail="Choose top, center or bottom")

    return await submit_single_pdf(
        file, watermark_pdf_task, "PDF watermark job submitted successfully",
        watermark_text, opacity, rotation, position,
    )


@router.post("/delete-pages")
async def upload_and_delete_pdf_pages(
    file: UploadFile = File(...),
    pages: list[int] = Form(...),
):
    if not pages or any(page < 1 for page in pages):
        raise HTTPException(status_code=422, detail="Enter page numbers starting from 1")

    return await submit_single_pdf(
        file, delete_pdf_pages_task, "PDF page deletion job submitted successfully", pages,
    )


@router.post("/extract-pages")
async def upload_and_extract_pdf_pages(
    file: UploadFile = File(...),
    pages: list[int] = Form(...)
):
    if not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    if not pages or any(page < 1 for page in pages):
        raise HTTPException(
            status_code=422,
            detail="Please provide valid page numbers starting from 1"
        )

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"
    output_path = PROCESSED_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(extract_pdf_pages_task, 
            str(file_path.resolve()),
            str(output_path.resolve()),
            pages
        )

        return {
            "success": True,
            "message": "PDF page extraction job submitted successfully",
            "job_id": task.id,
            "pages": pages,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF extraction job"
        )

    finally:
        await file.close()


@router.get("/download-extracted/{job_id}")
def download_extracted_pdf(job_id: str):

    task = pdf_job(job_id)

    if not task.successful():
        raise HTTPException(
            status_code=400,
            detail="PDF extraction is not completed yet"
        )

    result = task.result

    if not isinstance(result, dict) or not result.get("success"):
        raise HTTPException(
            status_code=404,
            detail="Extracted PDF not found"
        )

    file_path = Path(result.get("file_path", "")).resolve()

    if not file_path.is_relative_to(PROCESSED_DIR):
        raise HTTPException(
            status_code=403,
            detail="Invalid file location"
        )

    if not file_path.is_file():
        raise HTTPException(
            status_code=404,
            detail="Extracted PDF file does not exist"
        )

    return FileResponse(
        path=file_path,
        media_type="application/pdf",
        filename="filetool-extracted-pages.pdf"
    )


@router.post("/to-word")
async def convert_pdf_to_word_api(
    file: UploadFile = File(...)
):
    if not file.filename or not file.filename.lower().endswith(".pdf"):
        raise HTTPException(
            status_code=422,
            detail="Only PDF files are allowed"
        )

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}.pdf"
    output_path = PROCESSED_DIR / f"{uuid.uuid4()}.docx"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(pdf_to_word_task, 
            str(file_path.resolve()),
            str(output_path.resolve())
        )

        return {
            "success": True,
            "message": "PDF to Word conversion job submitted successfully",
            "job_id": task.id,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)
        output_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit PDF to Word conversion job"
        )

    finally:
        await file.close()


@router.get("/download-word/{job_id}")
def download_word_file(job_id: str):

    task = pdf_job(job_id)

    if not task.successful():
        raise HTTPException(
            status_code=400,
            detail="PDF to Word conversion is not completed yet"
        )

    result = task.result

    if not isinstance(result, dict) or not result.get("success"):
        raise HTTPException(
            status_code=404,
            detail="Converted Word file not found"
        )

    file_path = Path(result.get("file_path", "")).resolve()

    if not file_path.is_relative_to(PROCESSED_DIR):
        raise HTTPException(
            status_code=403,
            detail="Invalid file location"
        )

    if not file_path.is_file() or file_path.suffix.lower() != ".docx":
        raise HTTPException(
            status_code=404,
            detail="Word document does not exist"
        )

    return FileResponse(
        path=file_path,
        media_type="application/vnd.openxmlformats-officedocument.wordprocessingml.document",
        filename="filetool-converted.docx"
    )



@router.post("/word-to-pdf")
async def convert_word_to_pdf_api(
    file: UploadFile = File(...)
):
    if not file.filename or Path(file.filename).suffix.lower() not in [".docx", ".doc"]:
        raise HTTPException(
            status_code=422,
            detail="Only DOC and DOCX files are allowed"
        )

    extension = Path(file.filename).suffix.lower()

    file_path = UPLOAD_DIR / f"{uuid.uuid4()}{extension}"
    output_path = PROCESSED_DIR / f"{uuid.uuid4()}.pdf"

    try:
        with file_path.open("wb") as destination:
            while chunk := await file.read(1024 * 1024):
                destination.write(chunk)

        task = enqueue(word_to_pdf_task, 
            str(file_path.resolve()),
            str(output_path.resolve())
        )

        return {
            "success": True,
            "message": "Word to PDF conversion job submitted successfully",
            "job_id": task.id,
            "status": "PENDING"
        }

    except Exception:
        file_path.unlink(missing_ok=True)
        output_path.unlink(missing_ok=True)

        raise HTTPException(
            status_code=500,
            detail="Unable to submit Word to PDF conversion job"
        )

    finally:
        await file.close()


@router.get("/download-word-pdf/{job_id}")
def download_word_converted_pdf(job_id: str):

    task = pdf_job(job_id)

    if not task.successful():
        raise HTTPException(
            status_code=400,
            detail="Word to PDF conversion is not completed yet"
        )

    result = task.result

    if not isinstance(result, dict) or not result.get("success"):
        raise HTTPException(
            status_code=404,
            detail="Converted PDF not found"
        )

    file_path = Path(result.get("file_path", "")).resolve()

    if not file_path.is_relative_to(PROCESSED_DIR):
        raise HTTPException(
            status_code=403,
            detail="Invalid file location"
        )

    if not file_path.is_file() or file_path.suffix.lower() != ".pdf":
        raise HTTPException(
            status_code=404,
            detail="Converted PDF file does not exist"
        )

    return FileResponse(
        path=file_path,
        media_type="application/pdf",
        filename="filetool-word-converted.pdf"
    )
