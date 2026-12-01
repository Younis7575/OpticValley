import sys, runpy
from PIL import Image
ad, w, h = sys.argv[1], int(sys.argv[2]), int(sys.argv[3])
sys.argv = ['render.py', ad, str(w), str(h), '/tmp/_unused_prev']
g = runpy.run_path('render.py')
shots = []
for a, b, fn, prm in g['SCENES']:
    for fr in (a + int((b - a) * 0.75),):
        shots.append(g['frame'](fr).convert('RGB'))
tw = 480 if w > h else 240; th = int(tw * h / w)
cols = 4; rows = (len(shots) + cols - 1) // cols
sheet = Image.new('RGB', (tw * cols, th * rows), 'white')
for i, s in enumerate(shots):
    sheet.paste(s.resize((tw, th)), ((i % cols) * tw, (i // cols) * th))
sheet.save(f'/private/tmp/claude-501/-Users-apple-Desktop-OpticValley/a8a4874e-d6fc-40ca-93dd-68c2fa48fbce/scratchpad/prev_{ad}_{w}x{h}.jpg', quality=85)
print('N', g['N'])
