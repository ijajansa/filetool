import hashlib
import os
from functools import lru_cache
from importlib.util import find_spec
from pathlib import Path
from tempfile import NamedTemporaryFile
from urllib.error import URLError
from urllib.request import urlopen

from PIL import Image, ImageChops

MODEL_SHA256 = "309c8469258dda742793dce0ebea8e6dd393174f89934733ecc8b14c76f4ddd8"
MODEL_BYTES = 4_574_861
MODEL_SOURCES = (
    "https://github.com/danielgatis/rembg/releases/download/v0.0.0/u2netp.onnx",
    "https://huggingface.co/nfa04/u2netp-onnx/resolve/main/u2netp.onnx",
)
MODEL_PATH = Path(os.environ.get(
    "FILETOOL_BACKGROUND_MODEL", Path(__file__).resolve().parents[2] / "storage/models/u2netp.onnx",
))


class BackgroundRemovalError(ValueError):
    """An expected background-removal failure."""


def ready() -> bool:
    try:
        return (
            MODEL_PATH.is_file()
            and MODEL_PATH.stat().st_size == MODEL_BYTES
            and find_spec("onnxruntime") is not None
            and find_spec("numpy") is not None
        )
    except OSError:
        return False


def verify_model(data: bytes) -> bytes:
    if len(data) != MODEL_BYTES or hashlib.sha256(data).hexdigest() != MODEL_SHA256:
        raise ValueError("The U²-Net model checksum does not match.")
    return data


def install_model() -> Path:
    if MODEL_PATH.is_file():
        try:
            verify_model(MODEL_PATH.read_bytes())
            return MODEL_PATH
        except ValueError:
            pass

    for source in MODEL_SOURCES:
        try:
            with urlopen(source, timeout=20) as response:
                model = verify_model(response.read(MODEL_BYTES + 1))
            break
        except (URLError, OSError, ValueError):
            continue
    else:
        raise RuntimeError("The verified U²-Net model could not be downloaded.")

    MODEL_PATH.parent.mkdir(mode=0o755, parents=True, exist_ok=True)
    with NamedTemporaryFile(dir=MODEL_PATH.parent, delete=False) as temporary:
        staged = Path(temporary.name)
        try:
            temporary.write(model)
            temporary.flush()
            staged.chmod(0o644)
            staged.replace(MODEL_PATH)
        finally:
            staged.unlink(missing_ok=True)
    return MODEL_PATH


@lru_cache(maxsize=1)
def session():
    import onnxruntime

    settings = onnxruntime.SessionOptions()
    settings.inter_op_num_threads = 1
    settings.intra_op_num_threads = 1
    return onnxruntime.InferenceSession(
        verify_model(MODEL_PATH.read_bytes()),
        sess_options=settings,
        providers=["CPUExecutionProvider"],
    )


def remove_background(image: Image.Image) -> Image.Image:
    import numpy as np

    rgba = image.convert("RGBA")
    thumbnail = rgba.resize((320, 320), Image.Resampling.LANCZOS)
    # Composite previously transparent pixels before inference so hidden RGB does not affect the mask.
    rgb = Image.new("RGB", thumbnail.size, "white")
    rgb.paste(thumbnail, mask=thumbnail.getchannel("A"))
    pixels = np.asarray(rgb, dtype=np.float32)
    pixels /= max(float(pixels.max()), 1.0)
    means = np.array([0.485, 0.456, 0.406], dtype=np.float32)
    deviations = np.array([0.229, 0.224, 0.225], dtype=np.float32)
    tensor = ((pixels - means) / deviations).transpose(2, 0, 1)[None, ...].copy()

    model = session()
    first_output = model.get_outputs()[0].name
    probabilities = model.run([first_output], {model.get_inputs()[0].name: tensor})[0][0, 0]
    low, high = float(probabilities.min()), float(probabilities.max())
    if not np.isfinite([low, high]).all() or high < 0.3 or high - low < 0.05:
        raise BackgroundRemovalError("A clear foreground could not be detected. Try a photo with a distinct subject.")

    probabilities = (probabilities - low) / (high - low)
    mask_pixels = (np.clip((probabilities - 0.04) / 0.92, 0, 1) * 255).astype(np.uint8)
    mask = Image.fromarray(mask_pixels).resize(rgba.size, Image.Resampling.BILINEAR)
    alpha = ImageChops.multiply(rgba.getchannel("A"), mask)
    rgba.putalpha(alpha)
    rgba.paste((0, 0, 0, 0), mask=alpha.point(lambda value: 0 if value else 255))
    return rgba


if __name__ == "__main__":
    print(install_model())
