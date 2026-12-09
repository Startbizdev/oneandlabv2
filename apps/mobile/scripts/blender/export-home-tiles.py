"""
Prépare les rendus Blender pour l'app : retire le voile d'ombre ambiante du sol (garde l'ombre de contact),
recadre sur l'objet et réduit en 288 × 288.
Usage : python scripts/blender/export-home-tiles.py <dossier des rendus> src/assets/home-tiles
"""
import os
import sys

from PIL import Image

SHADOW_FLOOR = 70  # alpha sous lequel l'ombre du sol est effacée (sur 255)

src, dst = sys.argv[1], sys.argv[2]
os.makedirs(dst, exist_ok=True)
for name in sorted(os.listdir(src)):
    if not name.endswith('.png'):
        continue
    im = Image.open(os.path.join(src, name)).convert('RGBA')
    r, g, b, a = im.split()
    a = a.point(lambda v: 255 if v == 255 else max(0, round((v - SHADOW_FLOOR) * 255 / (255 - SHADOW_FLOOR))))
    im = Image.merge('RGBA', (r, g, b, a))
    bbox = a.point(lambda v: 255 if v > 12 else 0).getbbox()
    cx, cy = (bbox[0] + bbox[2]) / 2, (bbox[1] + bbox[3]) / 2
    side = max(bbox[2] - bbox[0], bbox[3] - bbox[1]) * 1.06
    box = tuple(int(v) for v in (cx - side / 2, cy - side / 2, cx + side / 2, cy + side / 2))
    out = Image.new('RGBA', (box[2] - box[0], box[3] - box[1]), (0, 0, 0, 0))
    out.paste(im.crop(box), (0, 0))
    out.resize((288, 288), Image.LANCZOS).save(os.path.join(dst, name), optimize=True)
    print(name, os.path.getsize(os.path.join(dst, name)))
