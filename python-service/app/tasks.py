import shutil

from app.core import operations
from app.image.processing import process_images
from app.pdf.compress import compress_pdf
from app.pdf.extract_pages import delete_pdf_pages, extract_pdf_pages
from app.pdf.images_to_pdf import images_to_pdf
from app.pdf.merge import merge_pdfs
from app.pdf.pdf_to_word import convert_pdf_to_word
from app.pdf.protect import protect_pdf
from app.pdf.rotate import rotate_pdf
from app.pdf.split import split_pdf
from app.pdf.to_images import pdf_to_images
from app.pdf.unlock import unlock_pdf
from app.pdf.watermark import add_watermark
from app.pdf.word_to_pdf import convert_word_to_pdf
from app.document.converter import convert_document


def process_images_task(job_id: str, input_files: list[str], operation: str, options: dict):
    directory = operations.OUTPUTS / job_id
    paths = [operations.valid_path(file, operations.UPLOADS) for file in input_files]
    if not paths or any(path is None or not path.is_file() for path in paths):
        raise ValueError("The uploaded images are unavailable")
    try:
        return process_images(paths, directory, operation, options)
    except Exception:
        shutil.rmtree(directory, ignore_errors=True)
        raise


def test_filekaro_task(job_id: str):
    return {"success": True, "message": "fileTool background worker is working!"}


def merge_pdf_task(job_id: str, input_files: list[str]):
    merged_file = merge_pdfs(input_files, f"storage/processed/{job_id}.pdf")
    return {"success": True, "message": "PDFs merged successfully", "file_path": merged_file}


def split_pdf_task(job_id: str, input_file: str, ranges=None):
    try:
        generated_files = split_pdf(input_file, f"storage/processed/{job_id}", ranges)
    except ValueError as error:
        return {"success": False, "message": str(error)}
    return {
        "success": True, "message": "PDF split successfully", "files": generated_files,
        "total_pages": len(generated_files) if ranges is None else sum(last - first + 1 for first, last in ranges),
        "total_files": len(generated_files),
    }


def compress_pdf_task(job_id: str, input_file: str, quality: str = "ebook"):
    result = compress_pdf(input_file, f"storage/processed/{job_id}.pdf", quality)
    return {"success": True, "message": "PDF compressed successfully", **result}


def pdf_to_images_task(job_id: str, input_file: str, image_format: str = "jpg", dpi: int = 150):
    result = pdf_to_images(input_file, f"storage/processed/{job_id}", image_format, dpi)
    return {"success": True, "message": "PDF converted to images successfully", **result}


def images_to_pdf_task(job_id: str, input_files: list[str]):
    result = images_to_pdf(input_files, f"storage/processed/{job_id}.pdf")
    return {"success": True, "message": "Images converted to PDF successfully", **result}


def rotate_pdf_task(job_id: str, input_file: str, rotation: int = 90, pages: list[int] | None = None):
    result = rotate_pdf(input_file, f"storage/processed/{job_id}.pdf", rotation, pages)
    return {"success": True, "message": "PDF rotated successfully", **result}


def protect_pdf_task(job_id, input_path, output_path, password):
    try:
        protect_pdf(input_path, output_path, password)
        return {"success": True, "message": "PDF protected successfully", "file_path": output_path}
    except Exception as error:
        return {"success": False, "message": str(error)}


def unlock_pdf_task(job_id, input_path, output_path, password):
    try:
        unlock_pdf(input_path, output_path, password)
        return {"success": True, "message": "PDF unlocked successfully", "file_path": output_path}
    except Exception as error:
        return {"success": False, "message": str(error)}


def watermark_pdf_task(job_id, input_path, output_path, watermark_text, opacity=0.3, rotation=45, position="center"):
    try:
        add_watermark(input_path, output_path, watermark_text, opacity, rotation, position)
        return {"success": True, "message": "PDF watermark added successfully", "file_path": output_path}
    except Exception as error:
        return {"success": False, "message": str(error)}


def extract_pdf_pages_task(job_id, input_path, output_path, pages):
    try:
        result = extract_pdf_pages(input_path, output_path, pages)
        return {"success": True, "message": "PDF pages extracted successfully", **result}
    except Exception as error:
        return {"success": False, "message": str(error)}


def pdf_to_word_task(job_id: str, input_path: str, output_path: str):
    return convert_pdf_to_word(input_path, output_path)


def word_to_pdf_task(job_id: str, input_path: str, output_path: str):
    return convert_word_to_pdf(input_path, output_path)


def document_conversion_task(job_id: str, input_path: str, operation: str, output_path: str):
    return convert_document(input_path, operation, output_path)


def delete_pdf_pages_task(job_id: str, input_path: str, output_path: str, pages: list[int]):
    try:
        result = delete_pdf_pages(input_path, output_path, pages)
        return {"success": True, "message": "PDF pages deleted successfully", **result}
    except ValueError as error:
        return {"success": False, "message": str(error)}
