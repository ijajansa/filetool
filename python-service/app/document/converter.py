import csv
import html
import json
import subprocess
from html.parser import HTMLParser
from pathlib import Path
from tempfile import TemporaryDirectory

import pymupdf


OUTPUTS = {
    "excel_to_pdf": ("pdf", "application/pdf"),
    "powerpoint_to_pdf": ("pdf", "application/pdf"),
    "pdf_to_excel": ("xlsx", "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"),
    "pdf_to_powerpoint": ("pptx", "application/vnd.openxmlformats-officedocument.presentationml.presentation"),
    "html_to_pdf": ("pdf", "application/pdf"),
    "pdf_to_html": ("html", "text/html"),
    "text_to_pdf": ("pdf", "application/pdf"),
    "csv_to_excel": ("xlsx", "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"),
    "excel_to_csv": ("csv", "text/csv"),
    "json_to_excel": ("xlsx", "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"),
}


class SafeHtml(HTMLParser):
    ALLOWED_TAGS = {
        "a", "b", "blockquote", "br", "caption", "code", "div", "em", "h1", "h2", "h3",
        "h4", "h5", "h6", "hr", "i", "li", "ol", "p", "pre", "span", "strong", "table",
        "tbody", "td", "tfoot", "th", "thead", "tr", "u", "ul",
    }
    VOID_TAGS = {"br", "hr"}

    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.parts = ["<!doctype html><html><head><meta charset=\"utf-8\"></head><body>"]
        self.hidden_depth = 0

    def handle_starttag(self, tag, attrs):
        if tag in {"script", "style", "head", "noscript"}:
            self.hidden_depth += 1
        elif not self.hidden_depth and tag in self.ALLOWED_TAGS:
            self.parts.append(f"<{tag}>")

    def handle_endtag(self, tag):
        if tag in {"script", "style", "head", "noscript"} and self.hidden_depth:
            self.hidden_depth -= 1
        elif not self.hidden_depth and tag in self.ALLOWED_TAGS and tag not in self.VOID_TAGS:
            self.parts.append(f"</{tag}>")

    def handle_data(self, data):
        if not self.hidden_depth:
            self.parts.append(html.escape(data))

    def document(self):
        return "".join([*self.parts, "</body></html>"])


def _run_libreoffice(source: Path, target_dir: Path, output_format: str):
    profile = target_dir / "lo-profile"
    result = subprocess.run(
        ["libreoffice", "--headless", f"-env:UserInstallation={profile.as_uri()}",
         "--convert-to", output_format, "--outdir", str(target_dir), str(source)],
        capture_output=True, text=True, timeout=120, check=False,
    )
    generated = target_dir / f"{source.stem}.{output_format}"
    if result.returncode or not generated.is_file() or generated.stat().st_size == 0:
        raise ValueError("This file could not be converted. Check that it is valid and try again.")
    return generated


def _pdf_lines(source: Path):
    with pymupdf.open(str(source)) as document:
        if not document.page_count:
            raise ValueError("The PDF contains no pages.")
        return [(page_number, line) for page_number, page in enumerate(document, 1)
                for line in page.get_text("text").splitlines() if line.strip()]


def _convert(source: Path, operation: str, target_dir: Path):
    extension, content_type = OUTPUTS[operation]
    target = target_dir / f"converted.{extension}"

    if operation in {"excel_to_pdf", "powerpoint_to_pdf", "excel_to_csv", "csv_to_excel"}:
        fmt = "pdf" if operation.endswith("to_pdf") else "csv" if operation == "excel_to_csv" else "xlsx"
        generated = _run_libreoffice(source, target_dir, fmt)
        if generated != target:
            generated.replace(target)
    elif operation == "html_to_pdf":
        parser = SafeHtml()
        parser.feed(source.read_text(encoding="utf-8", errors="replace"))
        html_path = target_dir / "sanitized.html"
        html_path.write_text(parser.document(), encoding="utf-8")
        _run_libreoffice(html_path, target_dir, "pdf").replace(target)
    elif operation == "text_to_pdf":
        _run_libreoffice(source, target_dir, "pdf").replace(target)
    elif operation == "pdf_to_html":
        pages = []
        with pymupdf.open(str(source)) as document:
            if not document.page_count:
                raise ValueError("The PDF contains no pages.")
            for page in document:
                pages.append(f"<section><pre>{html.escape(page.get_text('text'))}</pre></section>")
        target.write_text("<!doctype html><html><head><meta charset=\"utf-8\"><title>Converted PDF</title></head><body>" + "".join(pages) + "</body></html>", encoding="utf-8")
    elif operation in {"pdf_to_excel", "json_to_excel"}:
        csv_path = target_dir / "converted.csv"
        with csv_path.open("w", newline="", encoding="utf-8-sig") as output:
            writer = csv.writer(output)
            if operation == "pdf_to_excel":
                writer.writerow(["Page", "Text"])
                writer.writerows(_pdf_lines(source))
            else:
                value = json.loads(source.read_text(encoding="utf-8"))
                records = value if isinstance(value, list) else [value]
                if not records:
                    raise ValueError("The JSON file does not contain any records.")
                if all(isinstance(row, dict) for row in records):
                    columns = list(dict.fromkeys(key for row in records for key in row))
                    writer.writerow(columns)
                    writer.writerows([json.dumps(row.get(key), ensure_ascii=False) if isinstance(row.get(key), (dict, list)) else row.get(key, "") for key in columns] for row in records)
                else:
                    writer.writerow(["Value"])
                    writer.writerows([[json.dumps(row, ensure_ascii=False) if isinstance(row, (dict, list)) else row] for row in records])
        generated = _run_libreoffice(csv_path, target_dir, "xlsx")
        generated.replace(target)
    elif operation == "pdf_to_powerpoint":
        generated = _run_libreoffice(source, target_dir, "pptx")
        generated.replace(target)
    else:
        raise ValueError("Unsupported document conversion.")

    return target, content_type


def convert_document(input_path: str, operation: str, output_path: str):
    source = Path(input_path).resolve()
    target = Path(output_path).resolve()
    if operation not in OUTPUTS:
        raise ValueError("Unsupported document conversion.")
    if not source.is_file():
        raise ValueError("The uploaded file is unavailable.")
    target.parent.mkdir(parents=True, exist_ok=True)
    try:
        with TemporaryDirectory(prefix=".document-convert-", dir=target.parent) as temporary:
            converted, content_type = _convert(source, operation, Path(temporary))
            converted.replace(target)
        return {"success": True, "message": "Document converted successfully", "file_path": str(target), "content_type": content_type}
    except Exception as error:
        target.unlink(missing_ok=True)
        if isinstance(error, (ValueError, json.JSONDecodeError)):
            raise ValueError(str(error)) from error
        raise ValueError("This file could not be converted. Check that it is valid and try again.") from error
