
from pathlib import Path
from pypdf import PdfWriter


def merge_pdfs(input_files: list[str], output_file: str):
    if len(input_files) < 2:
        raise ValueError("At least two PDF files are required")

    writer = PdfWriter()

    try:
        for file_path in input_files:
            path = Path(file_path)

            if not path.exists():
                raise FileNotFoundError(f"PDF not found: {path.name}")

            writer.append(str(path))

        output_path = Path(output_file)
        output_path.parent.mkdir(parents=True, exist_ok=True)

        with output_path.open("wb") as output:
            writer.write(output)

        return str(output_path)

    finally:
        writer.close()
