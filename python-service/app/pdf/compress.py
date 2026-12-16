import subprocess
import shutil
from pathlib import Path


def compress_pdf(input_path: str, output_path: str, quality: str = "ebook"):
    input_file = Path(input_path).resolve()
    output_file = Path(output_path).resolve()

    if not input_file.is_file():
        raise FileNotFoundError("Input PDF file not found")

    output_file.parent.mkdir(parents=True, exist_ok=True)

    quality_settings = {
        "screen": "/screen",
        "ebook": "/ebook",
        "printer": "/printer",
        "prepress": "/prepress"
    }

    if quality not in quality_settings:
        raise ValueError("Invalid compression quality")

    command = [
        "gs",
        "-sDEVICE=pdfwrite",
        "-dCompatibilityLevel=1.4",
        f"-dPDFSETTINGS={quality_settings[quality]}",
        "-dNOPAUSE",
        "-dQUIET",
        "-dBATCH",
        f"-sOutputFile={output_file}",
        str(input_file)
    ]

    subprocess.run(
        command,
        check=True,
        capture_output=True,
        text=True,
        timeout=300
    )

    if not output_file.is_file() or output_file.stat().st_size == 0:
        raise RuntimeError("PDF compression failed")

    original_size = input_file.stat().st_size
    compressed_size = output_file.stat().st_size

    compression_applied = compressed_size < original_size

    if not compression_applied:
        shutil.copy2(input_file, output_file)
        compressed_size = output_file.stat().st_size

    return {
        "file_path": str(output_file),
        "original_size": original_size,
        "compressed_size": compressed_size,
        "compression_applied": compression_applied,
        "saved_bytes": original_size - compressed_size
    }
