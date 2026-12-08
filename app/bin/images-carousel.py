"""Générer les variantes publiques du carrousel avec Python et Pillow."""
from pathlib import Path

from PIL import Image, ImageOps

racine = Path(__file__).resolve().parents[1]
destination = racine / "public" / "photos"
destination.mkdir(exist_ok=True)

for source in sorted((racine / "assets" / "img").iterdir()):
    if source.suffix.lower() not in {".jpg", ".jpeg", ".png", ".webp"}:
        continue
    with Image.open(source) as original:
        photo = ImageOps.exif_transpose(original).convert("RGB")
        for largeur in (84, 168, 360, 720, 1080):
            hauteur = largeur * 2 // 3
            variante = ImageOps.fit(photo, (largeur, hauteur), Image.Resampling.LANCZOS)
            variante.save(destination / f"{source.name}-{largeur}.webp", quality=78)
