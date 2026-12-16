import json
import warnings
from io import BytesIO
from math import ceil, cos, radians, sin
from pathlib import Path
from zipfile import ZIP_STORED, ZipFile

import pymupdf
from PIL import ExifTags, Image, ImageColor, ImageOps, UnidentifiedImageError

from app.image.background import BackgroundRemovalError, remove_background

FORMAT_EXTENSIONS = {
    "JPEG": ".jpg",
    "PNG": ".png",
    "WEBP": ".webp",
    "BMP": ".bmp",
    "TIFF": ".tiff",
}
INPUT_FORMATS = {
    **{extension: fmt for fmt, extension in FORMAT_EXTENSIONS.items()},
    ".jpeg": "JPEG",
    ".tif": "TIFF",
}
CONTENT_TYPES = {
    "JPEG": "image/jpeg",
    "PNG": "image/png",
    "WEBP": "image/webp",
    "BMP": "image/bmp",
    "TIFF": "image/tiff",
    "PDF": "application/pdf",
    "JSON": "application/json",
    "ZIP": "application/zip",
}
MAX_DIMENSION = 10_000
MAX_PIXELS = 25_000_000
MAX_BATCH_PIXELS = 120_000_000
METADATA_FIELDS = {"title": 270, "artist": 315, "copyright": 33432, "comment": 40092}


class ImageProcessingError(ValueError):
    """A processing error safe to show to the caller."""


def check_dimensions(width, height):
    if min(width, height) < 1 or max(width, height) > MAX_DIMENSION or width * height > MAX_PIXELS:
        raise ImageProcessingError(
            f"Images must be at most {MAX_DIMENSION:,} pixels per side and {MAX_PIXELS:,} pixels total."
        )


def rotated_size(width, height, degrees):
    angle = degrees % 360
    if angle % 90 == 0:
        return (height, width) if angle in (90, 270) else (width, height)
    sine, cosine = abs(sin(radians(angle))), abs(cos(radians(angle)))
    return ceil(width * cosine + height * sine) + 1, ceil(width * sine + height * cosine) + 1


def resize_size(width, height, options):
    target_width, target_height = options["width"], options["height"]
    target_width = target_width or max(1, round(width * target_height / height))
    target_height = target_height or max(1, round(height * target_width / width))
    check_dimensions(target_width, target_height)
    return target_width, target_height


def inspect_upload(path: Path):
    """Check the decoded format, frame count, and size before queueing."""
    try:
        with warnings.catch_warnings():
            warnings.simplefilter("error", Image.DecompressionBombWarning)
            with Image.open(path, formats=list(FORMAT_EXTENSIONS)) as image:
                if image.format != INPUT_FORMATS[path.suffix]:
                    raise ImageProcessingError("The image contents do not match the file extension.")
                check_dimensions(*image.size)
                if getattr(image, "n_frames", 1) != 1:
                    raise ImageProcessingError("Upload a still image with a single frame or page.")
                image.verify()
                image_format = image.format
            # Some decoders only check truncated data when pixels are loaded.
            with Image.open(path, formats=[image_format]) as image:
                image.load()
                size = image.size
                if image.getexif().get(274) in (5, 6, 7, 8):
                    size = size[::-1]
                return image_format, size
    except (Image.DecompressionBombWarning, Image.DecompressionBombError) as error:
        raise ImageProcessingError("The image exceeds the safe pixel limit.") from error
    except (UnidentifiedImageError, OSError, SyntaxError, ValueError) as error:
        if isinstance(error, ImageProcessingError):
            raise
        raise ImageProcessingError("The file is not a valid, readable image.") from error


def transparent(image):
    return "A" in image.getbands() or "transparency" in image.info


def flatten(image, background="white"):
    if image.mode.startswith("I;16"):
        return image.convert("I").point(lambda value: value / 257).convert("RGB")
    if not transparent(image):
        return image.convert("RGB")
    layer = image.convert("RGBA")
    result = Image.new("RGB", layer.size, background)
    result.paste(layer, mask=layer.getchannel("A"))
    return result


def resize(image, options):
    size = resize_size(*image.size, options)
    resample = Image.Resampling.LANCZOS
    mode = options.get("mode", "contain")
    if mode in ("contain", "pad"):
        scale = min(size[0] / image.width, size[1] / image.height)
        scaled = image.resize(tuple(max(1, round(side * scale)) for side in image.size), resample)
        if mode == "contain":
            return scaled
        color = options.get("background") or ("#00000000" if image.mode == "RGBA" else "#ffffff")
        if image.mode == "I;16":
            color = ImageColor.getcolor(color, "L") * 257
        canvas = Image.new(image.mode, size, color)
        canvas.paste(scaled, ((size[0] - scaled.width) // 2, (size[1] - scaled.height) // 2))
        return canvas
    if mode == "fill":
        return ImageOps.fit(image, size, resample)
    return image.resize(size, resample)


def metadata_value(value):
    if isinstance(value, str):
        return value[:4096]
    if isinstance(value, bytes):
        return {"bytes": len(value)}
    if isinstance(value, (tuple, list)):
        return [metadata_value(item) for item in value[:32]]
    if isinstance(value, (int, float)):
        return value
    return str(value)[:4096]


def metadata_report(image):
    exif = image.getexif()
    tags = {
        ExifTags.TAGS.get(tag, str(tag)): metadata_value(value)
        for tag, value in exif.items() if tag not in (34665, 34853)
    }
    for directory in (ExifTags.IFD.Exif, ExifTags.IFD.GPSInfo):
        if directory in exif:
            names = ExifTags.GPSTAGS if directory == ExifTags.IFD.GPSInfo else ExifTags.TAGS
            tags[directory.name] = {
                names.get(tag, str(tag)): metadata_value(value)
                for tag, value in exif.get_ifd(directory).items()
            }
    return {
        "format": image.format,
        "width": image.width,
        "height": image.height,
        "exif": tags,
        "text": {
            name[:256]: metadata_value(value)
            for name, value in list(getattr(image, "text", {}).items())[:100]
        },
        "icc_profile_bytes": len(image.info.get("icc_profile") or b""),
        "dpi": metadata_value(image.info["dpi"]) if "dpi" in image.info else None,
    }


def save_image(image, output, fmt, options, exif=None):
    if fmt in ("JPEG", "BMP"):
        image = flatten(image, options.get("background") or "white")
    image.info.clear()

    settings = {}
    if fmt in ("JPEG", "WEBP"):
        settings["quality"] = options.get("quality", 80)
    if fmt == "JPEG":
        settings.update(optimize=True, progressive=True)
    if fmt == "WEBP":
        settings.update(method=4, lossless=options.get("lossless", False))
    if fmt == "PNG":
        settings["optimize"] = True
    if fmt == "TIFF":
        settings["compression"] = "tiff_deflate"
    if exif is not None:
        settings["exif"] = exif

    target = options.get("target_kb")
    if not target:
        image.save(output, format=fmt, **settings)
        return

    # Keep the highest tested quality that fits the requested size.
    limit = target * 1024
    best = None
    low, high = 1, settings["quality"]
    with BytesIO() as buffer:
        while low <= high:
            quality = (low + high) // 2
            buffer.seek(0)
            buffer.truncate()
            image.save(buffer, format=fmt, **{**settings, "quality": quality})
            if buffer.tell() <= limit:
                best = buffer.getvalue()
                low = quality + 1
            else:
                high = quality - 1
    if best is None:
        raise ImageProcessingError("The target size could not be reached at these dimensions.")
    output.write_bytes(best)


def render_image(path, directory, stem, operation, options):
    with Image.open(path, formats=list(FORMAT_EXTENSIONS)) as original:
        original.load()
        if operation == "metadata" and options["action"] == "inspect":
            output = directory / f"{stem}.json"
            output.write_text(json.dumps(metadata_report(original), indent=2, ensure_ascii=True), encoding="utf-8")
            return output, "JSON", None

        image = ImageOps.exif_transpose(original)
        fmt = options.get("format") or original.format
        exif = None
        if operation == "metadata" and options["action"] == "edit":
            if original.format not in ("JPEG", "PNG", "WEBP"):
                raise ImageProcessingError("Metadata editing supports JPEG, PNG, and WebP.")
            exif = image.getexif()
            for field, value in options["fields"].items():
                tag = METADATA_FIELDS[field]
                if value == "":
                    exif.pop(tag, None)
                else:
                    exif[tag] = value.encode("utf-16-le") + b"\0\0" if field == "comment" else value

        if image.mode.startswith("I;16") and not transparent(image):
            image = image.convert("I;16") if fmt in ("PNG", "TIFF") else flatten(image)
        else:
            image = image.convert("RGBA" if transparent(image) else "RGB")
        if operation == "remove-background":
            try:
                image = remove_background(image)
            except BackgroundRemovalError as error:
                raise ImageProcessingError(str(error)) from error
        elif operation in ("resize", "bulk-resize", "adjust-dimensions"):
            image = resize(image, options)
        elif operation == "crop":
            left, top, width, height = (options[key] for key in ("left", "top", "width", "height"))
            if left + width > image.width or top + height > image.height:
                raise ImageProcessingError("The crop area must fit inside the image.")
            image = image.crop((left, top, left + width, top + height))
        elif operation == "rotate":
            degrees = options["degrees"]
            check_dimensions(*rotated_size(*image.size, degrees))
            if degrees % 90 == 0:
                rotations = {90: Image.Transpose.ROTATE_270, 180: Image.Transpose.ROTATE_180, 270: Image.Transpose.ROTATE_90}
                if angle := degrees % 360:
                    image = image.transpose(rotations[angle])
            else:
                background = {"RGBA": (0, 0, 0, 0), "I;16": 65535}.get(image.mode, "white")
                image = image.rotate(
                    -degrees, expand=True, resample=Image.Resampling.BICUBIC,
                    fillcolor=background,
                )
            check_dimensions(*image.size)
        elif operation == "flip":
            image = image.transpose(
                Image.Transpose.FLIP_LEFT_RIGHT if options["direction"] == "horizontal" else Image.Transpose.FLIP_TOP_BOTTOM
            )

        output = directory / f"{stem}{FORMAT_EXTENSIONS[fmt]}"
        save_image(image, output, fmt, options, exif)
        return output, fmt, image.size


def render_pdf(paths, output, dpi):
    # Embed each page separately so decoded pages do not accumulate in memory.
    with pymupdf.open() as document:
        for path in paths:
            with Image.open(path, formats=list(FORMAT_EXTENSIONS)) as image, BytesIO() as stream:
                rgb = flatten(ImageOps.exif_transpose(image))
                rgb.save(stream, format="JPEG", quality=92)
                page = document.new_page(width=rgb.width * 72 / dpi, height=rgb.height * 72 / dpi)
                page.insert_image(page.rect, stream=stream.getvalue())
        document.save(output, garbage=3, deflate=True)


def process_images(paths, directory, operation, options):
    directory.mkdir(parents=True, exist_ok=True, mode=0o700)
    size = None
    metadata = {}
    if operation == "smart-scan":
        from app.image.smart_scan import render_scan

        output, fmt = directory / "smart-scan.pdf", "PDF"
        metadata = render_scan(paths, output, **options)
    elif operation == "to-pdf":
        output, fmt = directory / "images.pdf", "PDF"
        render_pdf(paths, output, options["dpi"])
    elif operation in ("bulk-compress", "bulk-resize"):
        output, fmt = directory / f"{operation}.zip", "ZIP"
        with ZipFile(output, "w", ZIP_STORED) as archive:
            for number, path in enumerate(paths, start=1):
                item, _, _ = render_image(path, directory, f"image-{number:03}", operation, options)
                archive.write(item, arcname=item.name)
                item.unlink()
    else:
        output, fmt, size = render_image(paths[0], directory, operation, operation, options)

    result = {
        "success": True,
        "kind": "image",
        "file_path": str(output),
        "filename": output.name,
        "content_type": CONTENT_TYPES[fmt],
        "input_count": len(paths),
        "input_bytes": sum(path.stat().st_size for path in paths),
        "output_bytes": output.stat().st_size,
    }
    result.update(metadata)
    if size is not None:
        result.update(width=size[0], height=size[1])
    return result
