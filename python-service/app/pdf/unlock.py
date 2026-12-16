import os
from pypdf import PdfReader, PdfWriter


def unlock_pdf(input_path, output_path, password):
    reader = PdfReader(input_path)

    if reader.is_encrypted:
        if not reader.decrypt(password):
            raise ValueError("Incorrect PDF password")

    writer = PdfWriter()

    for page in reader.pages:
        writer.add_page(page)

    os.makedirs(os.path.dirname(output_path), exist_ok=True)

    with open(output_path, "wb") as output_file:
        writer.write(output_file)

    return output_path
