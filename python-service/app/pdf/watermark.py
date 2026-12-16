import os
import io
from reportlab.pdfgen import canvas
from reportlab.lib.colors import Color
from pypdf import PdfReader, PdfWriter


def add_watermark(
    input_path,
    output_path,
    watermark_text,
    opacity=0.3,
    rotation=45,
    position="center"
):
    if not 0 <= opacity <= 1:
        raise ValueError("Opacity must be between 0 and 1")

    if not watermark_text.strip():
        raise ValueError("Watermark text is required")

    reader = PdfReader(input_path)
    writer = PdfWriter()

    for page in reader.pages:
        width = float(page.mediabox.width)
        height = float(page.mediabox.height)

        packet = io.BytesIO()

        watermark_canvas = canvas.Canvas(
            packet,
            pagesize=(width, height)
        )

        watermark_canvas.saveState()

        watermark_canvas.setFillColor(Color(0, 0, 0))
        watermark_canvas.setFillAlpha(opacity)

        watermark_canvas.setFont("Helvetica-Bold", 40)

        positions = {
            "center": (width / 2, height / 2),
            "top": (width / 2, height - 60),
            "bottom": (width / 2, 60)
        }

        if position not in positions:
            raise ValueError("Invalid watermark position")

        x, y = positions[position]

        watermark_canvas.translate(x, y)
        watermark_canvas.rotate(rotation)
        watermark_canvas.drawCentredString(
            0, 0, watermark_text
        )

        watermark_canvas.restoreState()
        watermark_canvas.save()

        packet.seek(0)

        watermark_pdf = PdfReader(packet)
        writer.add_page(page).merge_page(watermark_pdf.pages[0])

    os.makedirs(os.path.dirname(output_path), exist_ok=True)

    with open(output_path, "wb") as output_file:
        writer.write(output_file)

    return output_path
