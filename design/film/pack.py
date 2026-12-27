from multiprocessing import Pool
from PIL import Image
import glob, os
os.chdir(os.path.dirname(os.path.abspath(__file__)))
OUT = '/home/user/leadtechcloud/public/'
DIRS = {'D': ('film/d', 48), 'M': ('film/m', 44), 'TD': ('tour/d', 55), 'TM': ('tour/m', 50)}

def frame(p):
    d, n = p.split('/')
    out, q = DIRS[d]
    still = n == '000.webp' or p in ('TD/018.webp', 'TM/012.webp')
    Image.open(p).convert('RGB').save(f'{OUT}{out}/{n}', 'WEBP', quality=76 if still else q, method=5)

if __name__ == '__main__':
    for out, _ in DIRS.values():
        os.makedirs(OUT + out, exist_ok=True)
    for k in ('semi', 'vps', 'dedicated'):
        Image.open(f'h_{k}/000.webp').convert('RGB').save(f'{OUT}img/{k}-hero.webp', 'WEBP', quality=80, method=6)
    for i in range(1, 5):
        Image.open(f'p{i}.png').save(f'{OUT}img/plan-{i}.webp', 'WEBP', quality=84, method=6)
    files = [p for d in DIRS for p in glob.glob(d + '/*.webp')]
    if len(files) == 120 + 72 + 96 + 64:
        Pool(4).map(frame, files)
        Image.open('D/106.webp').convert('RGB').save(OUT + 'film/end.webp', 'WEBP', quality=78)
    print(len(files))
