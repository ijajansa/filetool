import hashlib
import os
from pathlib import Path
from tempfile import NamedTemporaryFile
from urllib.request import urlopen

TESSDATA = Path(os.environ.get(
    "FILETOOL_OCR_DATA", Path(__file__).resolve().parents[2] / "storage/models/tessdata",
))
LANGUAGES = {
    "eng": (4_113_088, "7d4322bd2a7749724879683fc3912cb542f19906c83bcc1a52132556427170b2"),
    "ara": (1_432_056, "e3206d3dc87fd50c24a0fb9f01838615911d25168f4e64415244b67d2bb3e729"),
}


def available(language: str) -> bool:
    try:
        return all(
            (TESSDATA / f"{code}.traineddata").stat().st_size == LANGUAGES[code][0]
            for code in language.split("+")
        )
    except (OSError, KeyError):
        return False


def install() -> None:
    TESSDATA.mkdir(mode=0o755, parents=True, exist_ok=True)
    for code, (size, checksum) in LANGUAGES.items():
        target = TESSDATA / f"{code}.traineddata"
        if target.is_file() and target.stat().st_size == size and hashlib.sha256(target.read_bytes()).hexdigest() == checksum:
            continue
        address = f"https://raw.githubusercontent.com/tesseract-ocr/tessdata_fast/4.1.0/{target.name}"
        with urlopen(address, timeout=30) as response:
            data = response.read(size + 1)
        if len(data) != size or hashlib.sha256(data).hexdigest() != checksum:
            raise RuntimeError(f"Unexpected checksum for {target.name}")
        with NamedTemporaryFile(dir=TESSDATA, delete=False) as output:
            staged = Path(output.name)
            try:
                output.write(data)
                output.flush()
                staged.chmod(0o644)
                staged.replace(target)
            finally:
                staged.unlink(missing_ok=True)


if __name__ == "__main__":
    install()
    print(TESSDATA)
