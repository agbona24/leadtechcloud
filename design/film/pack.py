"""Turn rendered frames into the site's pictures. Usage: pack.py day|night"""
from multiprocessing import Pool
from PIL import Image
import glob, os, sys
os.chdir(os.path.dirname(os.path.abspath(__file__)))
T = sys.argv[1]
OUT = '../../public/'
DIRS = {'D': ('film', 'd', 48, 120), 'M': ('film', 'm', 44, 72), 'TD': ('tour', 'd', 55, 96), 'TM': ('tour', 'm', 50, 64)}
# Frames that pages also use as still pictures.
STILLS = {'D/000', 'D/030', 'D/106', 'M/000', 'M/018', 'M/064', 'TD/018', 'TD/034', 'TD/090', 'TM/012', 'TM/023', 'TM/060'}

def frame(p):
    d, n = p.split('/')[-2:]
    film, size, q, _ = DIRS[d]
    Image.open(p).convert('RGB').save(f'{OUT}{film}/{T}/{size}/{n}', 'WEBP', quality=76 if f'{d}/{n[:3]}' in STILLS else q, method=5)

if __name__ == '__main__':
    os.makedirs(f'{OUT}img/{T}', exist_ok=True)
    for k in ('semi', 'vps', 'dedicated'):
        Image.open(f'R/{T}/h_{k}/000.webp').convert('RGB').save(f'{OUT}img/{T}/{k}-hero.webp', 'WEBP', quality=80, method=6)
        Image.open(f'{k}.png').save(f'{OUT}img/{k}.webp', 'WEBP', quality=84, method=6)
    for i in range(1, 5):
        Image.open(f'p{i}.png').save(f'{OUT}img/plan-{i}.webp', 'WEBP', quality=84, method=6)
    for d, (film, size, _, count) in DIRS.items():
        files = sorted(glob.glob(f'R/{T}/{d}/*.webp'))
        if len(files) < count:
            print('not finished:', d, len(files)); continue
        os.makedirs(f'{OUT}{film}/{T}/{size}', exist_ok=True)
        with Pool(4) as pool:
            pool.map(frame, files)
