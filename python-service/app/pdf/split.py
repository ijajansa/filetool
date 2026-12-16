from pypdf import PdfReader, PdfWriter
from pathlib import Path


def split_pdf(
    input_path: str,
    output_dir: str,
    ranges: list[tuple[int, int]] | None = None,
):
    reader = PdfReader(input_path)
    total_pages = len(reader.pages)
    if not total_pages:
        raise ValueError("PDF contains no pages")

    groups = ranges or [(page, page) for page in range(1, total_pages + 1)]
    if any(not 1 <= first <= last <= total_pages for first, last in groups):
        raise ValueError(f"Page ranges must be within pages 1 to {total_pages}")

    output_path = Path(output_dir)
    output_path.mkdir(parents=True, exist_ok=True)

    generated_files = []

    for index, (first, last) in enumerate(groups, start=1):
        writer = PdfWriter()
        for page in range(first - 1, last):
            writer.add_page(reader.pages[page])

        filename = f"range_{index}_{first}-{last}.pdf" if ranges else f"page_{index}.pdf"
        file_path = output_path / filename

        with open(file_path, "wb") as file:
            writer.write(file)

        generated_files.append(str(file_path))

    return generated_files
