
from pathlib import Path
from pypdf import PdfReader, PdfWriter


def rotate_pdf(
    input_file: str,
    output_file: str,
    rotation: int = 90,
    pages: list[int] | None = None
) -> dict:

    if rotation not in [90, 180, 270]:
        raise ValueError("Rotation must be 90, 180 or 270")

    input_path = Path(input_file)
    output_path = Path(output_file)

    if not input_path.is_file():
        raise FileNotFoundError("Input PDF not found")

    output_path.parent.mkdir(parents=True, exist_ok=True)

    reader = PdfReader(str(input_path))

    if reader.is_encrypted:
        raise ValueError("Encrypted PDFs are not supported")

    total_pages = len(reader.pages)

    if total_pages == 0:
        raise ValueError("PDF contains no pages")

    if pages is not None:
        if not pages:
            raise ValueError("Select at least one page")

        if len(set(pages)) != len(pages):
            raise ValueError("Duplicate page numbers are not allowed")

        for page_number in pages:
            if page_number < 1 or page_number > total_pages:
                raise ValueError(
                    f"Invalid page number: {page_number}"
                )

    selected_pages = set(pages) if pages is not None else None

    writer = PdfWriter()

    for page_number, page in enumerate(reader.pages, start=1):

        if selected_pages is None or page_number in selected_pages:
            page.rotate(rotation)

        writer.add_page(page)

    with output_path.open("wb") as output:
        writer.write(output)

    return {
        "file_path": str(output_path.resolve()),
        "total_pages": total_pages,
        "rotated_pages": (
            sorted(selected_pages)
            if selected_pages is not None
            else "all"
        ),
        "rotation": rotation
    }
