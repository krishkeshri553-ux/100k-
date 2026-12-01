# Converts every PNG in a folder to WebP (quality 80) and removes the PNG.
import sys, os
from PIL import Image
d = sys.argv[1]
for f in os.listdir(d):
    if f.endswith('.png'):
        p = os.path.join(d, f)
        Image.open(p).convert('RGB').save(p[:-4] + '.webp', 'WEBP', quality=80, method=6)
        os.remove(p)
