
import os
from pypdf import PdfReader, PdfWriter


def extract_pdf_pages(input_path, output_path, pages):
    reader = PdfReader(input_path)
    writer = PdfWriter()

    total_pages = len(reader.pages)

    if not pages:
        raise ValueError("Please select at least one page")

    for page_number in pages:
        if page_number < 1 or page_number > total_pages:
            raise ValueError(
                f"Invalid page number: {page_number}"
            )

        writer.add_page(reader.pages[page_number - 1])

    output_dir = os.path.dirname(output_path)
    if output_dir:
        os.makedirs(output_dir, exist_ok=True)

    with open(output_path, "wb") as output_file:
        writer.write(output_file)

    return {
        "file_path": output_path,
        "total_pages": len(pages)
    }


def delete_pdf_pages(input_path: str, output_path: str, pages: list[int]):
    reader = PdfReader(input_path)
    total_pages = len(reader.pages)
    selected_pages = set(pages)

    if not selected_pages or not all(1 <= page <= total_pages for page in selected_pages):
        raise ValueError(f"Select page numbers from 1 to {total_pages}")
    if len(selected_pages) == total_pages:
        raise ValueError("Keep at least one page in the PDF")

    writer = PdfWriter()
    for number, page in enumerate(reader.pages, start=1):
        if number not in selected_pages:
            writer.add_page(page)

    os.makedirs(os.path.dirname(output_path), exist_ok=True)
    with open(output_path, "wb") as output_file:
        writer.write(output_file)

    return {
        "file_path": output_path,
        "total_pages": len(writer.pages),
    }
