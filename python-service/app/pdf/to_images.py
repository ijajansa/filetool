import subprocess
from pathlib import Path


def pdf_to_images(
    input_path: str,
    output_dir: str,
    image_format: str = "jpg",
    dpi: int = 150
):
    input_file = Path(input_path).resolve()
    output_path = Path(output_dir).resolve()

    if not input_file.is_file():
        raise FileNotFoundError("Input PDF file not found")

    if image_format not in ["jpg", "png"]:
        raise ValueError("Format must be jpg or png")

    if not 72 <= dpi <= 600:
        raise ValueError("DPI must be between 72 and 600")

    output_path.mkdir(parents=True, exist_ok=True)

    prefix = output_path / "page"

    poppler_format = {
        "jpg": "-jpeg",
        "png": "-png"
    }

    command = [
        "pdftoppm",
        poppler_format[image_format],
        "-r",
        str(dpi),
        str(input_file),
        str(prefix)
    ]
    subprocess.run(
        command,
        check=True,
        capture_output=True,
        text=True,
        timeout=300
    )

    generated_files = sorted(
        output_path.glob(f"page-*.{image_format}")
    )

    if not generated_files:
        raise RuntimeError("PDF conversion failed")

    return {
        "files": [str(file) for file in generated_files],
        "total_pages": len(generated_files),
        "format": image_format,
        "dpi": dpi
    }
