
import subprocess
from pathlib import Path
from tempfile import TemporaryDirectory


def convert_word_to_pdf(input_path: str, output_path: str):
    try:
        word_path = Path(input_path).resolve()
        pdf_path = Path(output_path).resolve()

        if not word_path.exists():
            raise FileNotFoundError("Input Word document not found")

        if word_path.suffix.lower() not in [".docx", ".doc"]:
            raise ValueError("Only DOC and DOCX files are supported")

        if not pdf_path.parent.exists():
            pdf_path.parent.mkdir(parents=True, exist_ok=True)

        with TemporaryDirectory(prefix=".libreoffice-", dir=pdf_path.parent) as directory:
            workspace = Path(directory)
            profile = workspace / "profile"
            result = subprocess.run(
                [
                    "libreoffice",
                    "--headless",
                    f"-env:UserInstallation={profile.as_uri()}",
                    "--convert-to",
                    "pdf",
                    "--outdir",
                    str(workspace),
                    str(word_path),
                ],
                capture_output=True,
                text=True,
                timeout=120,
            )

            if result.returncode != 0:
                raise RuntimeError(result.stderr or "LibreOffice conversion failed")

            generated_pdf = workspace / f"{word_path.stem}.pdf"
            if not generated_pdf.is_file() or not generated_pdf.stat().st_size:
                raise RuntimeError("Converted PDF was not generated")

            generated_pdf.replace(pdf_path)

        return {
            "success": True,
            "message": "Word converted to PDF successfully",
            "file_path": str(pdf_path)
        }

    except Exception as error:
        return {
            "success": False,
            "message": str(error)
        }
