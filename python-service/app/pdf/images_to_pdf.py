
from pathlib import Path

from PIL import Image, ImageOps


def images_to_pdf(input_files: list[str], output_file: str) -> dict:

    if not input_files:
        raise ValueError("At least one image is required")

    output_path = Path(output_file)
    output_path.parent.mkdir(parents=True, exist_ok=True)

    pdf_images = []

    try:
        for file in input_files:

            image_path = Path(file)

            if not image_path.is_file():
                raise FileNotFoundError(
                    f"Image not found: {file}"
                )

            if image_path.suffix.lower() not in [
                ".jpg", ".jpeg", ".png"
            ]:
                raise ValueError(
                    f"Unsupported image format: {file}"
                )

            with Image.open(image_path) as image:

                image = ImageOps.exif_transpose(image)

                if image.mode in ("RGBA", "LA") or "transparency" in image.info:
                    rgba = image.convert("RGBA")
                    background = Image.new(
                        "RGB",
                        rgba.size,
                        (255, 255, 255)
                    )
                    background.paste(
                        rgba,
                        mask=rgba.getchannel("A")
                    )
                    converted = background
                else:
                    converted = image.convert("RGB")

                pdf_images.append(converted.copy())

        pdf_images[0].save(
            output_path,
            "PDF",
            resolution=150.0,
            save_all=True,
            append_images=pdf_images[1:]
        )

        return {
            "file_path": str(output_path.resolve()),
            "total_images": len(pdf_images)
        }

    finally:
        for image in pdf_images:
            image.close()
