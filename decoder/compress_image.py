import json
import sys
import io
from pathlib import Path
from PIL import Image, ImageOps

SUPPORTED_EXTS = {".jpg", ".jpeg", ".png", ".webp"}


def compress_image(input_path: Path, output_path: Path, jpg_quality: int = 85) -> dict:
    original_bytes = input_path.read_bytes()
    original_size = len(original_bytes)

    with Image.open(io.BytesIO(original_bytes)) as img:
        # Jaga orientasi foto HP sebelum EXIF dibuang
        img = ImageOps.exif_transpose(img)
        ext = (output_path.suffix or input_path.suffix or f".{(img.format or 'jpeg').lower()}").lower()
        if max(img.size) > 1600:
            img.thumbnail((1600, 1600), Image.Resampling.LANCZOS)

            buf = io.BytesIO()

            if ext in {".jpg", ".jpeg"}:
                if img.mode in ("RGBA", "P", "LA"):
                    img = img.convert("RGB")

                img.save(
                    buf,
                    format="JPEG",
                    quality=jpg_quality,
                    optimize=True,
                    progressive=True,
                    subsampling=2,
                )

            elif ext == ".png":
                img.save(
                    buf,
                    format="PNG",
                    optimize=True,
                    compress_level=9,
                )
            elif ext == ".webp":
                img.save(
                    buf,
                    format="WEBP",
                    quality=jpg_quality,
                    method=6,
                )
        
    compressed_bytes = buf.getvalue()
    compressed_size = len(compressed_bytes)

    output_path.parent.mkdir(parents=True, exist_ok=True)

    # Kalau hasil kompresi tidak lebih kecil, pakai file asli
    if compressed_size >= original_size:
        output_path.write_bytes(original_bytes)
        return {
            "file": input_path.name,
            "original_kb": round(original_size / 1024, 2),
            "final_kb": round(original_size / 1024, 2),
            "saved_pct": 0.0,
            "note": "Sudah optimal (pakai file asli)",
        }

    output_path.write_bytes(compressed_bytes)
    saved_pct = round((1 - compressed_size / original_size) * 100, 2)
    return {
        "file": input_path.name,
        "original_kb": round(original_size / 1024, 2),
        "final_kb": round(compressed_size / 1024, 2),
        "saved_pct": saved_pct,
        "note": "Terkompresi",
    }


def batch_compress(input_dir: str, output_dir: str, jpg_quality: int = 85):
    src = Path(input_dir)
    dst = Path(output_dir)

    for file_path in src.iterdir():
        if file_path.is_file() and file_path.suffix.lower() in SUPPORTED_EXTS:
            result = compress_image(file_path, dst / file_path.name, jpg_quality=jpg_quality)
            print(
                f"{result['file']}: {result['original_kb']} KB -> "
                f"{result['final_kb']} KB (-{result['saved_pct']}%) [{result['note']}]"
            )


if __name__ == "__main__":
    if len(sys.argv) >= 3:
        in_path = Path(sys.argv[1])
        out_path = Path(sys.argv[2])
        quality = int(sys.argv[3]) if len(sys.argv) >=4 else 85
        res =   compress_image(in_path,out_path,jpg_quality=quality)
        print(json.dumps(res))
    else:
        batch_compress("./input_images", "./output_images", jpg_quality=85)
    

