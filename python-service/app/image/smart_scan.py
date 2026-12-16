from pathlib import Path

import cv2 as cv
import numpy as np
import pymupdf
from PIL import Image, ImageOps

from app.image.tessdata import TESSDATA

SCAN_DPI = 220
MAX_SCAN_EDGE = 2800


def find_page(gray):
    height, width = gray.shape
    scale = min(1, 950 / max(height, width))
    sample = cv.resize(gray, (max(1, round(width * scale)), max(1, round(height * scale))), interpolation=cv.INTER_AREA)
    softened = cv.GaussianBlur(sample, (5, 5), 0)
    edges = cv.Canny(softened, 45, 130)
    edges = cv.morphologyEx(edges, cv.MORPH_CLOSE, np.ones((5, 5), np.uint8))
    _, bright = cv.threshold(softened, 0, 255, cv.THRESH_BINARY | cv.THRESH_OTSU)
    contours = []
    for mask in (edges, bright):
        found, _ = cv.findContours(mask, cv.RETR_EXTERNAL, cv.CHAIN_APPROX_SIMPLE)
        contours.extend(found)

    for contour in sorted(contours, key=cv.contourArea, reverse=True)[:12]:
        border = cv.approxPolyDP(contour, 0.025 * cv.arcLength(contour, True), True)
        coverage = cv.contourArea(border) / sample.size
        if len(border) != 4 or not 0.23 <= coverage <= 0.96 or not cv.isContourConvex(border):
            continue

        points = border.reshape(4, 2).astype(np.float32)
        if np.ptp(points[:, 0]) < sample.shape[1] * 0.45 or np.ptp(points[:, 1]) < sample.shape[0] * 0.45:
            continue
        # Keep all corners distinct, including on strongly rotated pages.
        start = int(np.argmin(points.sum(axis=1)))
        points = np.roll(points, -start, axis=0)
        if points[1, 0] < points[-1, 0]:
            points = points[[0, 3, 2, 1]]
        points[:, 0] *= width / sample.shape[1]
        points[:, 1] *= height / sample.shape[0]
        return points

    return None


def crop_page(rgb, corners):
    top_left, top_right, bottom_right, bottom_left = corners
    width = max(np.linalg.norm(top_right - top_left), np.linalg.norm(bottom_right - bottom_left))
    height = max(np.linalg.norm(bottom_left - top_left), np.linalg.norm(bottom_right - top_right))
    scale = min(1, MAX_SCAN_EDGE / max(width, height))
    width, height = max(2, round(width * scale)), max(2, round(height * scale))
    target = np.float32([[0, 0], [width - 1, 0], [width - 1, height - 1], [0, height - 1]])
    transform = cv.getPerspectiveTransform(corners, target)
    return cv.warpPerspective(rgb, transform, (width, height), borderMode=cv.BORDER_REPLICATE)


def straighten(rgb):
    gray = cv.cvtColor(rgb, cv.COLOR_RGB2GRAY)
    height, width = gray.shape
    factor = min(1, 1200 / max(width, height))
    sample = cv.resize(gray, (max(1, round(width * factor)), max(1, round(height * factor))), interpolation=cv.INTER_AREA)
    edges = cv.Canny(sample, 65, 160)
    lines = cv.HoughLinesP(edges, 1, np.pi / 180, 45, minLineLength=max(18, sample.shape[1] // 9), maxLineGap=16)
    if lines is None:
        return rgb

    angles = []
    for x1, y1, x2, y2 in lines[:, 0]:
        angle = (np.degrees(np.arctan2(y2 - y1, x2 - x1)) + 90) % 180 - 90
        if abs(angle) <= 16:
            angles.append(angle)
    if len(angles) < 3:
        return rgb
    angle = float(np.median(angles))
    if abs(angle) < 0.8 or np.median(np.abs(np.asarray(angles) - angle)) > 3:
        return rgb

    matrix = cv.getRotationMatrix2D((width / 2, height / 2), angle, 1)
    cosine, sine = abs(matrix[0, 0]), abs(matrix[0, 1])
    new_width = int(np.ceil(width * cosine + height * sine))
    new_height = int(np.ceil(height * cosine + width * sine))
    matrix[:, 2] += [(new_width - width) / 2, (new_height - height) / 2]
    return cv.warpAffine(rgb, matrix, (new_width, new_height), borderValue=(255, 255, 255))


def clean_page(rgb, mode):
    color = cv.cvtColor(rgb, cv.COLOR_RGB2YCrCb)
    luminance = color[:, :, 0]
    height, width = luminance.shape
    small = cv.resize(luminance, (max(1, width // 6), max(1, height // 6)), interpolation=cv.INTER_AREA)
    illumination = cv.dilate(small, np.ones((9, 9), np.uint8))
    illumination = cv.GaussianBlur(illumination, (0, 0), 3)
    illumination = cv.resize(illumination, (width, height), interpolation=cv.INTER_LINEAR)
    paper = cv.divide(luminance, np.maximum(illumination, 72), scale=248)
    if mode == "black_white":
        _, paper = cv.threshold(paper, 0, 255, cv.THRESH_BINARY | cv.THRESH_OTSU)
    if mode != "color":
        return cv.cvtColor(paper, cv.COLOR_GRAY2RGB)
    color[:, :, 0] = paper
    return cv.cvtColor(color, cv.COLOR_YCrCb2RGB)


def scan_page(path: Path, auto_crop: bool, mode: str):
    with Image.open(path) as source:
        oriented = ImageOps.exif_transpose(source).convert("RGBA")
        oriented.thumbnail((MAX_SCAN_EDGE, MAX_SCAN_EDGE), Image.Resampling.LANCZOS)
        paper = Image.new("RGB", oriented.size, "white")
        paper.paste(oriented, mask=oriented.getchannel("A"))
    rgb = np.asarray(paper)
    corners = find_page(cv.cvtColor(rgb, cv.COLOR_RGB2GRAY)) if auto_crop else None
    if corners is not None:
        rgb = crop_page(rgb, corners)
    rgb = straighten(rgb)
    return clean_page(rgb, mode), corners is not None


def render_scan(paths, output, language, mode, auto_crop):
    cv.setNumThreads(1)
    cropped_pages = searchable_pages = 0
    with pymupdf.open() as document:
        for page, path in enumerate(paths, start=1):
            rgb, cropped = scan_page(path, auto_crop, mode)
            cropped_pages += cropped
            height, width = rgb.shape[:2]
            pixmap = pymupdf.Pixmap(pymupdf.csRGB, width, height, rgb.tobytes(), 0)
            pixmap.set_dpi(SCAN_DPI, SCAN_DPI)
            data = pixmap.pdfocr_tobytes(language=language, tessdata=str(TESSDATA))
            with pymupdf.open("pdf", data) as scanned:
                searchable_pages += bool(scanned[0].get_text().strip())
                document.insert_pdf(scanned)

            preview = Image.fromarray(rgb)
            preview.thumbnail((900, 900), Image.Resampling.LANCZOS)
            preview.save(output.parent / f"scan-preview-{page}.jpg", quality=86)

        document.save(output, garbage=3, deflate=True, use_objstms=1)

    return {"preview_count": len(paths), "page_count": len(paths), "cropped_pages": cropped_pages,
            "searchable_pages": searchable_pages}
