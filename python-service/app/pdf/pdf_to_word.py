
import pymupdf
from docx import Document
from pathlib import Path


def convert_pdf_to_word(input_path: str, output_path: str):
    try:
        pdf_path = Path(input_path)
        word_path = Path(output_path)

        if not pdf_path.exists():
            raise FileNotFoundError("Input PDF not found")

        pdf = pymupdf.open(str(pdf_path))

        if pdf.page_count == 0:
            raise ValueError("PDF contains no pages")

        document = Document()

        for page_number, page in enumerate(pdf):
            text = page.get_text("text")

            if text.strip():
                for paragraph in text.split("\n"):
                    if paragraph.strip():
                        document.add_paragraph(paragraph)

            if page_number < pdf.page_count - 1:
                document.add_page_break()

        word_path.parent.mkdir(parents=True, exist_ok=True)
        document.save(str(word_path))
        pdf.close()

        return {
            "success": True,
            "message": "PDF converted to Word successfully",
            "file_path": str(word_path)
        }

    except Exception as e:
        return {
            "success": False,
            "message": str(e)
        }
