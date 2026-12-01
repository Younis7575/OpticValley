"""
OpticValley — three 30–40 s commercials (English on-screen text, Urdu voiceover).
Built only from genuine OpticValley assets. Usage:
    python3 render.py <ad 1|2|3> 1920 1080 out/ad1_169 [start end]
"""
import math, os, sys, random
import numpy as np
from PIL import Image, ImageDraw, ImageFont, ImageFilter, ImageEnhance

AD = int(sys.argv[1]); W, H = int(sys.argv[2]), int(sys.argv[3]); OUT = sys.argv[4]
LANG = 'en'
FPS = 30
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
A = lambda p: os.path.join(ROOT, p)
os.makedirs(OUT, exist_ok=True)
PORTRAIT = H > W
U = min(W, H) / 1080.0
random.seed(7); np.random.seed(7)
GOLD = (232, 211, 162); CHAMP = (182, 154, 112); ONYX = (16, 17, 19); IVORY = (247, 246, 242)
SERIF = '/System/Library/Fonts/Supplemental/Georgia.ttf'
SANS = '/System/Library/Fonts/Helvetica.ttc'
random.seed(7); np.random.seed(7)

def font(path, size): return ImageFont.truetype(path, max(8, int(size)))
def clamp(x, a=0.0, b=1.0): return max(a, min(b, x))
def ease(t): t = clamp(t); return 1 - (1 - t) ** 3
def ease_io(t): t = clamp(t); return t * t * (3 - 2 * t)
def seg(f, a, b): return clamp((f - a) / max(1, (b - a)))

def load(p, mode='RGBA'): return Image.open(A(p)).convert(mode)
def trim(im):
    bb = im.split()[3].point(lambda v: 255 if v > 20 else 0).getbbox()
    return im.crop(bb) if bb else im

LOGO = trim(load('public/images/logo.png'))
LOGO_L = trim(load('public/images/logo-light.png'))
MARK_L = trim(load('public/images/logo-mark-light.png'))
def tint_lenses(im):
    # Replace the washed-out lens interior with a smooth smoked tint for dark scenes.
    a = np.asarray(im).astype(float); rgb = a[..., :3]; al = a[..., 3] / 255
    mn = rgb.min(2); sat = rgb.max(2) - mn
    core = np.asarray(Image.fromarray((np.clip((al - 0.05) * 3, 0, 1) * 255).astype('uint8')).filter(ImageFilter.MaxFilter(9))).astype(float) / 255
    # lens = inside the frame outline (dilated alpha) but where the overlay itself is mostly transparent
    lens = np.clip(core - al * 1.4, 0, 1)
    lens = np.maximum(lens, np.clip((mn - 110) / 70, 0, 1) * np.clip((55 - sat) / 35, 0, 1) * (al > 0.05))
    lens = np.asarray(Image.fromarray((lens * 255).astype('uint8')).filter(ImageFilter.GaussianBlur(6))).astype(float) / 255
    tint = np.array([38, 34, 30], float)
    yy = np.linspace(0, 1, a.shape[0])[:, None, None]
    tint_img = tint + (1 - yy) * 40  # subtle top highlight gradient
    out = rgb * (1 - lens[..., None]) + tint_img * lens[..., None]
    na = np.maximum(al * (1 - lens), lens * 0.82)
    return Image.fromarray(np.dstack([out, na * 255]).clip(0, 255).astype('uint8'), 'RGBA')

# Real frames from opticvalley.co (Glasses page), background removed, clear lenses see-through.
NAMES = {
    61: ('Clear Frame', 'Crystal Rectangle'), 62: ('Blush Frame', 'Soft Pink Rectangle'), 63: ('Premium Frame', 'Double Bridge'),
    64: ('Sunglasses', 'Navigator Gradient'), 65: ('Premium Optical', 'Amber Brow-Line'), 66: ('Sunglasses', 'Classic Aviator'),
    67: ('Sunglasses', 'Polarized Shield'), 68: ('Sunglasses', 'Bold Wayfarer'), 69: ('Eyeglasses', 'Ruby Cat Eye'),
    70: ('Premium Metal', 'Round Wire'), 71: ('Sunglasses', 'Black Double Bridge'), 72: ('Eyeglasses', 'Plum Rectangle'),
    73: ('Eyeglasses', 'Double Colour'), 74: ('Eyeglasses', 'Slim Frame'), 75: ('Eyeglasses', 'Gold Bowline'),
    76: ('Premium Frame', 'Half Rim'), 77: ('Premium Frame', 'Thick Black Square'), 78: ('Premium Frame', 'Transparent Hexagon'),
    79: ('Eyeglasses', 'Office Style'), 90: ('Premium Frame', 'Gold Rimless'), 91: ('Premium Frame', 'Rimless Glasses'),
    92: ('Premium Frame', 'Half Rim Classic'), 93: ('Eyeglasses', 'Gradient Square'), 94: ('Premium Frame', 'Silver Metal'),
    95: ('Sunglasses', 'Rose Rimless'), 96: ('Sunglasses', 'Black Flat-Top'), 97: ('Sunglasses', 'Gold Rimless Gradient'),
}
_FR = lambda i: Image.open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'assets', 'frames', f'p{i}.png')).convert('RGBA')
PROD = {str(i): (n[0], n[1], _FR(i)) for i, n in NAMES.items()}
TRYON = {k: v[2] for k, v in PROD.items()}
def fit(im, w, h):
    im = im.copy(); im.thumbnail((int(w), int(h)), Image.LANCZOS); return im

def paste_center(base, im, cx, cy, alpha=1.0):
    if alpha <= 0: return
    if alpha < 1:
        im = im.copy(); a = im.split()[3].point(lambda v: int(v * alpha)); im.putalpha(a)
    base.alpha_composite(im, (int(cx - im.width / 2), int(cy - im.height / 2)))

def text_tracked(draw, xy, s, fnt, fill, tracking=0.0, anchor='mm'):
    """Draws letter-spaced text centred on xy (tracking in em)."""
    widths = [draw.textlength(ch, font=fnt) for ch in s]
    sp = fnt.size * tracking
    total = sum(widths) + sp * (len(s) - 1)
    x = xy[0] - total / 2 if anchor[0] == 'm' else xy[0]
    for ch, w in zip(s, widths):
        draw.text((x, xy[1]), ch, font=fnt, fill=fill, anchor='lm')
        x += w + sp
    return total

URDU = {
    'SEE THE WORLD DIFFERENTLY.': 'دنیا کو نئے انداز سے دیکھیں',
    'STYLE THAT DEFINES YOU.': 'وہ انداز جو آپ کی پہچان ہے',
    'DISCOVER YOUR PERFECT FRAME.': 'اپنا بہترین فریم تلاش کریں',
    'PRECISION.  COMFORT.  CONFIDENCE.': 'درستگی  ۔  آرام  ۔  اعتماد',
    'Luxury Meets Technology.': 'لگژری اور ٹیکنالوجی کا حسین امتزاج',
    'FIND YOUR PERFECT VISION.': 'اپنا پرفیکٹ چشمہ آج ہی چُنیں',
    'SHOP NOW': 'ابھی خریدیں',
}
_UR_CACHE = {}
URDU_BIN = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'out', 'urdu')
def urdu_img(text, size, color, bold=True):
    key = (text, int(size), color, bold)
    if key not in _UR_CACHE:
        import subprocess, tempfile
        if not os.path.exists(URDU_BIN):
            subprocess.run(['swiftc', '-O', os.path.join(os.path.dirname(os.path.abspath(__file__)), 'urdu.swift'), '-o', URDU_BIN], check=True)
        tmp = tempfile.NamedTemporaryFile(suffix='.png', delete=False).name
        hexc = '%02x%02x%02x' % color
        subprocess.run([URDU_BIN, text, 'NotoNastaliqUrdu-Bold' if bold else 'NotoNastaliqUrdu', str(int(size)), hexc, tmp], check=True)
        im = Image.open(tmp).convert('RGBA'); os.remove(tmp)
        bb = im.split()[3].getbbox(); _UR_CACHE[key] = im.crop(bb) if bb else im
    return _UR_CACHE[key]

def overlay_text(base, lines, cy, alpha, color=(255, 255, 255)):
    if LANG == 'ur' and lines and lines[0][0] in URDU:
        s0, fp, sz = lines[0][:3]; col = lines[0][4] if len(lines[0]) > 4 else color
        im = urdu_img(URDU[s0], sz * U * 1.25, col)
        maxw = W * 0.9
        if im.width > maxw: im = im.resize((int(maxw), int(im.height * maxw / im.width)), Image.LANCZOS)
        paste_center(base, im, W / 2, cy, alpha)
        return
    return _overlay_text_en(base, lines, cy, alpha, color)

def _overlay_text_en(base, lines, cy, alpha, color=(255, 255, 255)):
    """lines: list of (text, fontpath, size, tracking, color?)"""
    if alpha <= 0: return
    layer = Image.new('RGBA', base.size, (0, 0, 0, 0)); d = ImageDraw.Draw(layer)
    y = cy
    for ln in lines:
        s, fp, sz, tr = ln[:4]; col = ln[4] if len(ln) > 4 else color
        f = font(fp, sz * U)
        text_tracked(d, (W / 2, y), s, f, col + (int(255 * alpha),), tr)
        y += sz * U * 1.45
    base.alpha_composite(layer)

def vignette(strength=0.6):
    y, x = np.ogrid[:H, :W]
    r = np.sqrt(((x - W / 2) / (W / 2)) ** 2 + ((y - H / 2) / (H / 2)) ** 2)
    v = 1 - strength * np.clip(r - 0.35, 0, 1) ** 1.6
    return v[..., None]
VIG = vignette(0.75)

def radial(color_in, color_out, cx=0.5, cy=0.45, rad=0.9):
    y, x = np.ogrid[:H, :W]
    r = np.sqrt(((x - W * cx) / W) ** 2 + ((y - H * cy) / H) ** 2) / rad
    t = np.clip(r, 0, 1)[..., None]
    a = np.array(color_in, float); b = np.array(color_out, float)
    return (a * (1 - t) + b * t)
BG_DARK = radial((34, 30, 26), ONYX, rad=0.75)
BG_IVORY = radial((255, 255, 255), (236, 232, 224), rad=1.1)

# ---- particles (champagne dust) ----
P = 140
px = np.random.rand(P) * W; py = np.random.rand(P) * H; ps = np.random.rand(P); pph = np.random.rand(P) * 6.28
def particles(f, strength=1.0):
    layer = Image.new('RGBA', (W, H), (0, 0, 0, 0)); d = ImageDraw.Draw(layer)
    t = f / FPS
    for i in range(P):
        x = (px[i] + math.sin(t * 0.3 + pph[i]) * 40 * U) % W
        y = (py[i] - t * (8 + 18 * ps[i]) * U) % H
        r = (1.2 + 2.8 * ps[i]) * U
        a = int((60 + 140 * ps[i]) * strength * (0.6 + 0.4 * math.sin(t * 1.3 + pph[i])))
        d.ellipse((x - r, y - r, x + r, y + r), fill=GOLD + (max(0, a),))
    return layer.filter(ImageFilter.GaussianBlur(1.2 * U))

def soft_shadow(w, alpha):
    sh = Image.new('RGBA', (int(w * 1.3), int(w * 0.32)), (0, 0, 0, 0))
    ImageDraw.Draw(sh).ellipse((sh.width * 0.12, sh.height * 0.35, sh.width * 0.88, sh.height * 0.65), fill=(0, 0, 0, alpha))
    return sh.filter(ImageFilter.GaussianBlur(w * 0.05))

def to_img(arr): return Image.fromarray(np.clip(arr, 0, 255).astype('uint8')).convert('RGBA')

def light_beam(f, a, b, base_alpha=0.55):
    """Diagonal soft beam sweeping left→right between frames a..b."""
    t = ease_io(seg(f, a, b))
    y, x = np.ogrid[:H, :W]
    pos = -0.4 * W + t * 1.8 * W
    dist = np.abs((x - pos) + (y - H / 2) * 0.45)
    beam = np.exp(-(dist / (W * 0.12)) ** 2) * base_alpha
    return beam[..., None]

SITE_TRYON = load('marketing/ad-30s/assets/site-tryon.jpg', 'RGB')
SITE_PRODUCT = load('marketing/ads-urdu/assets/site-product-new.png', 'RGB')
SITE_HOME = load('marketing/ads-urdu/assets/site-shop.png', 'RGB')
INK = (21, 21, 21); BRONZE = (143, 106, 47)

def headline(img, text, y, a, color=(255, 255, 255), size=56, fnt=None, tr=0.08):
    size = size * (0.86 if PORTRAIT else 1)
    f = font(fnt or SERIF, size * U)
    d0 = ImageDraw.Draw(Image.new('RGBA', (1, 1)))
    while d0.textlength(text, font=f) * (1 + tr) > W * 0.88 and size > 20:
        size -= 2; f = font(fnt or SERIF, size * U)
    _overlay_text_en(img, [(text, fnt or SERIF, size, tr, color)], y, a)

def dark_bg(f, beam=None, strength=0.35, dust=0.7):
    arr = BG_DARK.copy()
    if beam: arr = arr + light_beam(f, beam[0], beam[1], strength) * np.array(GOLD) * 0.35
    img = to_img(arr * VIG); img.alpha_composite(particles(f, dust)); return img

# ---------------- scene types (f = local frame, n = scene length) ----------------
def s_hero(f, n, p):
    img = dark_bg(f, (5, n - 5), 0.35, ease(seg(f, 10, 60)))
    g = TRYON[p['frame']]
    s = 0.62 + 0.14 * ease_io(f / n)
    gi = fit(g, W * (0.9 if PORTRAIT else 0.55) * s, H * 0.5)
    rev = ease(seg(f, 8, 60))
    gi2 = ImageEnhance.Brightness(gi).enhance(0.55 + 0.75 * rev)
    cy = H * (0.42 if PORTRAIT else 0.43) + math.sin(f / FPS * 1.6) * 8 * U
    paste_center(img, soft_shadow(gi.width, 170), W / 2, cy + gi.height * 0.62, rev)
    paste_center(img, gi2, W / 2, cy, rev)
    headline(img, p['text'], H * (0.76 if PORTRAIT else 0.8), ease(seg(f, 40, 65)))
    return img

def s_macro(f, n, p):
    img = dark_bg(f, (0, n), 0.3, 0.6)
    g = TRYON[p['frame']]
    t = ease_io(seg(f, 0, n - 15))
    zoom = 1.9 - 1.05 * t
    gi = fit(g, W * 0.6 * zoom * (1.6 if PORTRAIT else 1), H * 2)
    pan = math.sin((1 - t) * math.pi * 0.5) * gi.width * 0.22
    paste_center(img, gi, W / 2 + pan, H * 0.46, ease(seg(f, 0, 20)))
    headline(img, p['text'], H * (0.8 if PORTRAIT else 0.85), ease(seg(f, 35, 60)))
    return img

def s_grid(f, n, p):
    img = to_img(BG_IVORY)
    codes = p['frames']; k = len(codes)
    cols = 2 if PORTRAIT else k
    rows = math.ceil(k / cols)
    cw = W * 0.9 / cols; ch = H * (0.5 if PORTRAIT else 0.42) / rows
    for i, code in enumerate(codes):
        name, sub, pim = PROD[code]
        t = ease(seg(f, 8 + i * 10, 34 + i * 10))
        cx = W * 0.05 + cw * (i % cols + 0.5); cy = H * (0.36 if PORTRAIT else 0.47) + ch * (i // cols) * 1.25 + (1 - t) * 80 * U
        gi = fit(pim, cw * 0.86, ch * 0.62)
        fl = math.sin(f / FPS * 1.5 + i) * 5 * U
        paste_center(img, soft_shadow(gi.width, 55), cx, cy + gi.height * 0.62, t)
        paste_center(img, gi, cx, cy + fl, t)
        lab = Image.new('RGBA', (W, H), (0, 0, 0, 0)); d = ImageDraw.Draw(lab); la = int(255 * t)
        ly = cy + ch * 0.5
        d.text((cx, ly), name.upper(), font=font(SANS, (16 if not PORTRAIT else 20) * U), fill=BRONZE + (la,), anchor='mm')
        d.text((cx, ly + 30 * U), sub, font=font(SERIF, (22 if not PORTRAIT else 26) * U), fill=INK + (la,), anchor='mm')
        img.alpha_composite(lab)
    headline(img, p['text'], H * (0.14 if PORTRAIT else 0.15), ease(seg(f, 4, 26)), INK, 50)
    return img

def s_spot(f, n, p):
    img = to_img(BG_IVORY)
    _, _, pim = PROD[p['frame']]
    t = f / n
    gi = fit(pim, W * (0.86 if PORTRAIT else 0.5), H * 0.42)
    sq = 0.78 + 0.22 * abs(math.cos(t * math.pi * 1.1))
    gi = gi.resize((max(1, int(gi.width * sq)), gi.height), Image.LANCZOS)
    a = ease(seg(f, 0, 18))
    cy = H * (0.42 if PORTRAIT else 0.42) + math.sin(f / FPS * 1.4) * 7 * U
    paste_center(img, soft_shadow(gi.width, 60), W / 2, cy + gi.height * 0.62, a)
    paste_center(img, gi, W / 2, cy, a)
    headline(img, p['text'], H * (0.72 if PORTRAIT else 0.76), ease(seg(f, 20, 42)), INK, 52)
    if p.get('sub'):
        headline(img, p['sub'], H * (0.79 if PORTRAIT else 0.84), ease(seg(f, 32, 54)), BRONZE, 26, SANS, 0.3)
    return img

def device_card(shot, sw, sh):
    si = fit(shot.convert('RGBA'), sw, sh)
    m = Image.new('L', si.size, 0); ImageDraw.Draw(m).rounded_rectangle((0, 0, si.width, si.height), radius=int(22 * U), fill=255); si.putalpha(m)
    glow = Image.new('RGBA', (si.width + int(80 * U), si.height + int(80 * U)), (0, 0, 0, 0))
    ImageDraw.Draw(glow).rounded_rectangle((40 * U, 40 * U, glow.width - 40 * U, glow.height - 40 * U), radius=int(30 * U), fill=CHAMP + (110,))
    return si, glow.filter(ImageFilter.GaussianBlur(30 * U))

def s_site(f, n, p):
    img = dark_bg(f, None, 0, 0.5)
    shot = {'tryon': SITE_TRYON, 'product': SITE_PRODUCT, 'home': SITE_HOME}[p['shot'] if not PORTRAIT else p.get('shot_p', p['shot'])]
    t = ease_io(f / n)
    si, glow = device_card(shot, W * (0.78 if not PORTRAIT else 0.92) * (0.92 + 0.08 * t), H * (0.66 if not PORTRAIT else 0.55))
    a = ease(seg(f, 0, 22)); y = H * 0.45 + (1 - ease(seg(f, 0, 30))) * 60 * U
    paste_center(img, glow, W / 2, y, a); paste_center(img, si, W / 2, y, a)
    headline(img, p['text'], H * (0.88 if not PORTRAIT else 0.84), ease(seg(f, 15, 40)), GOLD, 36, SANS, 0.2)
    return img

def check_icon(d, cx, cy, r, a):
    d.ellipse((cx - r, cy - r, cx + r, cy + r), outline=GOLD + (a,), width=max(2, int(2.5 * U)))
    d.line((cx - r * 0.45, cy, cx - r * 0.1, cy + r * 0.38, cx + r * 0.5, cy - r * 0.35), fill=GOLD + (a,), width=max(2, int(3 * U)), joint='curve')

def s_features(f, n, p):
    img = dark_bg(f, (0, n), 0.18, 0.6)
    headline(img, p['text'], H * (0.2 if not PORTRAIT else 0.22), ease(seg(f, 0, 20)), GOLD, 30, SANS, 0.3)
    items = p['items']
    lay = Image.new('RGBA', (W, H), (0, 0, 0, 0)); d = ImageDraw.Draw(lay)
    fs = (46 if not PORTRAIT else 40) * U; fnt = font(SERIF, fs)
    widest = max(d.textlength(s, font=fnt) for s in items)
    while widest + fs * 1.6 > W * 0.88: fs *= 0.95; fnt = font(SERIF, fs); widest = max(d.textlength(s, font=fnt) for s in items)
    x0 = W / 2 - (widest + fs * 1.6) / 2
    step = H * (0.15 if not PORTRAIT else 0.11)
    y0 = H * 0.5 - step * (len(items) - 1) / 2 + H * 0.04
    for i, s in enumerate(items):
        t = ease(seg(f, 18 + i * 28, 40 + i * 28)); a = int(255 * t)
        x = x0 + (1 - t) * 40 * U; y = y0 + i * step
        check_icon(d, x + fs * 0.45, y, fs * 0.45, a)
        d.text((x + fs * 1.6, y), s, font=fnt, fill=(255, 255, 255, a), anchor='lm')
        d.line((x + fs * 1.6, y + fs * 0.75, x + fs * 1.6 + d.textlength(s, font=fnt) * t, y + fs * 0.75), fill=CHAMP + (int(a * 0.5),), width=max(1, int(1.5 * U)))
    img.alpha_composite(lay)
    return img

def face_outline(w):
    """Minimal line-art face used to demonstrate try-on (no real person is shown)."""
    h = int(w * 1.28); im = Image.new('RGBA', (w, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    lw = max(2, int(w * 0.008)); col = CHAMP + (200,)
    d.ellipse((w * 0.14, h * 0.06, w * 0.86, h * 0.94), outline=col, width=lw)
    for ex in (0.36, 0.64):
        d.arc((w * (ex - 0.07), h * 0.42, w * (ex + 0.07), h * 0.48), 200, 340, fill=col, width=lw)
        d.ellipse((w * ex - w * 0.018, h * 0.445 - w * 0.018, w * ex + w * 0.018, h * 0.445 + w * 0.018), fill=col)
    d.line((w * 0.5, h * 0.47, w * 0.47, h * 0.6, w * 0.52, h * 0.61), fill=col, width=lw)
    d.arc((w * 0.4, h * 0.66, w * 0.6, h * 0.74), 20, 160, fill=col, width=lw)
    return im

FACE = None
def s_tryon(f, n, p):
    global FACE
    img = dark_bg(f, None, 0, 0.5)
    fw = int(min(W * (0.62 if PORTRAIT else 0.3), H * 0.5))
    if FACE is None or FACE.width != fw: FACE = face_outline(fw)
    cx, cy = W / 2, H * (0.42 if PORTRAIT else 0.45)
    # scanning frame corners
    lay = Image.new('RGBA', (W, H), (0, 0, 0, 0)); d = ImageDraw.Draw(lay)
    bw, bh = fw * 1.25, FACE.height * 1.1; L = 40 * U; a = int(255 * ease(seg(f, 0, 15)))
    for sx in (-1, 1):
        for sy in (-1, 1):
            x, y = cx + sx * bw / 2, cy + sy * bh / 2
            d.line((x, y, x - sx * L, y), fill=GOLD + (a,), width=int(3 * U)); d.line((x, y, x, y - sy * L), fill=GOLD + (a,), width=int(3 * U))
    scan = cy - bh / 2 + bh * ((f / 40) % 1)
    d.line((cx - bw / 2 + 10 * U, scan, cx + bw / 2 - 10 * U, scan), fill=GOLD + (int(a * 0.35),), width=int(2 * U))
    img.alpha_composite(lay)
    paste_center(img, FACE, cx, cy, ease(seg(f, 0, 15)))
    frames = p['frames']; per = (n - 20) / len(frames)
    k = min(len(frames) - 1, int(max(0, f - 20) // per)); lt = (f - 20 - k * per) / per
    if f >= 20:
        g = fit(TRYON[frames[k]], fw * 0.86, fw * 0.5)
        drop = (1 - ease(clamp(lt * 4))) * 60 * U
        paste_center(img, g, cx, cy - FACE.height * 0.055 - drop, ease(clamp(lt * 4)) * (1 - ease(clamp((lt - 0.88) * 8))))
        name = PROD[frames[k]][1]
        lay2 = Image.new('RGBA', (W, H), (0, 0, 0, 0)); d2 = ImageDraw.Draw(lay2)
        d2.text((cx, cy + bh / 2 + 34 * U), name.upper(), font=font(SANS, 20 * U), fill=GOLD + (int(255 * ease(clamp(lt * 4))),), anchor='mm')
        img.alpha_composite(lay2)
    headline(img, p['text'], H * (0.86 if PORTRAIT else 0.9), ease(seg(f, 10, 35)))
    return img

CHART = None
YY, XX = np.mgrid[0:H, 0:W].astype(np.float32)
def eye_chart():
    c = Image.new('RGB', (W, H), ONYX); d = ImageDraw.Draw(c)
    rows = ['E', 'F P', 'T O Z', 'L P E D', 'P E C F D', 'E D F C Z P', 'F E L O P Z D', 'D E F P O T E C']
    y = H * 0.08
    for i, r in enumerate(rows):
        sz = max(H * 0.15 * (0.74 ** i), 14)
        d.text((W / 2, y + sz / 2), '   '.join(r.split()), font=font(SERIF, sz), fill=(232, 211, 162) if i % 2 else (245, 245, 245), anchor='mm')
        y += sz * 1.38
    return np.asarray(c).astype(float)
CHART_BLUR = None
def s_chart(f, n, p):
    """Blurry eye chart; a lens glides across and everything snaps sharp."""
    global CHART, CHART_BLUR
    if CHART is None:
        CHART = eye_chart(); CHART_BLUR = np.asarray(Image.fromarray(CHART.astype('uint8')).filter(ImageFilter.GaussianBlur(14 * U))).astype(float)
    t = seg(f, 0, n * 0.7)
    cx = W * (0.15 + 0.7 * ease_io(t)); cy = H * (0.42 + 0.05 * math.sin(t * 3)); R = 0.24 * min(W, H)
    dx = XX - cx; dy = YY - cy; r = np.sqrt(dx * dx + dy * dy); inside = r < R
    k = np.where(inside, 1 - 0.4 * (1 - (r / R) ** 2), 1.0)
    sx = np.clip(cx + dx * k, 0, W - 1).astype(np.int32); sy = np.clip(cy + dy * k, 0, H - 1).astype(np.int32)
    clear = ease(seg(f, n * 0.7, n * 0.85))
    back = CHART_BLUR * (1 - clear) + CHART * clear
    out = np.where(inside[..., None], CHART[sy, sx] * 1.05, back * (0.45 + 0.4 * clear))
    ring = np.exp(-((r - R) / (3 * U)) ** 2)[..., None] * (1 - clear)
    out = out + ring * np.array(GOLD) * 0.9
    img = to_img(out * VIG); img.alpha_composite(particles(f, 0.5))
    headline(img, p['text'], H * (0.86 if PORTRAIT else 0.9), ease(seg(f, 12, 36)))
    return img

def s_logo(f, n, p):
    img = to_img(BG_DARK * 0.8 * VIG); img.alpha_composite(particles(f, 0.8))
    lg = fit(LOGO_L, W * (0.62 if PORTRAIT else 0.32), H * 0.36)
    rev = ease_io(seg(f, 6, 40))
    m = Image.new('L', lg.size, 0); ImageDraw.Draw(m).rectangle((0, 0, int(lg.width * rev), lg.height), fill=255)
    lgm = lg.copy(); lgm.putalpha(Image.fromarray(np.minimum(np.asarray(lg.split()[3]), np.asarray(m))))
    paste_center(img, lgm, W / 2, H * 0.45)
    if 20 < f < 70:
        sheen = light_beam(f, 20, 70, 0.5); arr = np.asarray(img).astype(float); arr[..., :3] += sheen * np.array(GOLD) * 0.35; img = to_img(arr[..., :3])
    headline(img, p['text'], H * (0.72 if PORTRAIT else 0.76), ease(seg(f, 40, 62)), GOLD, 42, SERIF, 0.04)
    return img

def s_cta(f, n, p):
    img = to_img(BG_IVORY)
    _, _, pim = PROD[p['frame']]
    gi = fit(pim, W * (0.7 if PORTRAIT else 0.34), H * 0.28)
    paste_center(img, gi, W / 2, H * 0.22 - 8 * U * ease_io(f / n), ease(seg(f, 0, 20)))
    lg = fit(LOGO, W * (0.42 if PORTRAIT else 0.17), H * 0.19)
    paste_center(img, lg, W / 2, H * (0.47 if PORTRAIT else 0.5), ease(seg(f, 6, 26)))
    headline(img, p['text'], H * (0.62 if PORTRAIT else 0.67), ease(seg(f, 14, 34)), INK, 44)
    headline(img, 'OPTICVALLEY.CO', H * (0.69 if PORTRAIT else 0.76), ease(seg(f, 22, 42)), BRONZE, 38, SANS, 0.32)
    if p.get('sub'):
        headline(img, p['sub'], H * (0.74 if PORTRAIT else 0.82), ease(seg(f, 26, 46)), (90, 90, 90), 22, SANS, 0.18)
    pa = ease(seg(f, 32, 52))
    if pa > 0:
        lay = Image.new('RGBA', (W, H), (0, 0, 0, 0)); d = ImageDraw.Draw(lay)
        label = p.get('button', 'SHOP NOW')
        bw, bh = (len(label) * 22 + 120) * U, 70 * U; cx, cy = W / 2, H * (0.82 if PORTRAIT else 0.91)
        pulse = 1 + 0.03 * math.sin(f / FPS * 6) * (f > 52); bw *= pulse; bh *= pulse
        d.rounded_rectangle((cx - bw / 2, cy - bh / 2, cx + bw / 2, cy + bh / 2), radius=int(bh / 2), fill=INK + (int(255 * pa),))
        text_tracked(d, (cx, cy), label, font(SANS, 24 * U), GOLD + (int(255 * pa),), 0.25)
        img.alpha_composite(lay)
    return img

T = {'hero': s_hero, 'macro': s_macro, 'grid': s_grid, 'spot': s_spot, 'site': s_site, 'features': s_features, 'tryon': s_tryon, 'chart': s_chart, 'logo': s_logo, 'cta': s_cta}

# ---------------- the three ads (seconds, type, params) ----------------
ADS = {
    1: [  # "Style That Speaks" — the collection
        (5, 'hero', {'frame': '97', 'text': 'YOUR STYLE. YOUR IDENTITY.'}),
        (5, 'macro', {'frame': '69', 'text': 'CRAFTED TO STAND OUT.'}),
        (7, 'grid', {'frames': ['65', '75', '73', '71'], 'text': 'A FRAME FOR EVERY FACE.'}),
        (5, 'spot', {'frame': '95', 'text': 'New Designs. New Colours.', 'sub': 'MEN  ·  WOMEN  ·  KIDS'}),
        (6, 'features', {'text': 'WHY OPTICVALLEY', 'items': ['Premium frames', 'Prescription lenses', 'Cash on delivery across Pakistan']}),
        (3, 'logo', {'text': 'Luxury Meets Technology.'}),
        (4, 'cta', {'frame': '64', 'text': 'SHOP THE COLLECTION', 'button': 'SHOP NOW'}),
    ],
    2: [  # "Try Before You Buy" — Virtual Try-On
        (5, 'hero', {'frame': '64', 'text': 'WHICH FRAME SUITS YOU?'}),
        (7, 'tryon', {'frames': ['71', '69', '97', '75'], 'text': 'TRY IT ON. VIRTUALLY.'}),
        (6, 'site', {'shot': 'tryon', 'shot_p': 'tryon', 'text': 'LIVE ON YOUR PHONE CAMERA'}),
        (6, 'features', {'text': '3 SIMPLE STEPS', 'items': ['Choose a frame', 'Tap “Try On”', 'See it on your face instantly']}),
        (5, 'grid', {'frames': ['72', '78', '95', '94'], 'text': 'THEN ORDER WITH CONFIDENCE.'}),
        (3, 'logo', {'text': 'Luxury Meets Technology.'}),
        (4, 'cta', {'frame': '97', 'text': 'TRY BEFORE YOU BUY', 'button': 'TRY ON NOW'}),
    ],
    3: [  # "Clear Vision, Delivered" — prescription eyewear
        (5, 'chart', {'text': 'SEE EVERY DETAIL CLEARLY.'}),
        (6, 'hero', {'frame': '75', 'text': 'YOUR PRESCRIPTION. PERFECTED.'}),
        (6, 'site', {'shot': 'product', 'shot_p': 'product', 'text': 'FRAME + LENSES, ORDERED ONLINE'}),
        (7, 'features', {'text': 'EYECARE MADE EASY', 'items': ['Blue-light & anti-glare lenses', 'Upload your prescription', 'Cash on delivery nationwide']}),
        (5, 'spot', {'frame': '65', 'text': 'Delivered To Your Door.', 'sub': 'ALL OVER PAKISTAN'}),
        (3, 'logo', {'text': 'EyeCare & EyeWear'}),
        (4, 'cta', {'frame': '72', 'text': 'ORDER YOUR GLASSES TODAY', 'button': 'ORDER NOW'}),
    ],
}
SCENES = []; _t = 0
for sec, typ, prm in ADS[AD]:
    SCENES.append((_t, _t + sec * FPS, T[typ], prm)); _t += sec * FPS
N = _t
XF = 10

def frame(f):
    for i, (a, b, fn, prm) in enumerate(SCENES):
        if a <= f < b:
            img = fn(f - a, b - a, prm)
            if i > 0 and f < a + XF:
                pa, pb, pfn, pprm = SCENES[i - 1]
                img = Image.blend(pfn(pb - pa - 1, pb - pa, pprm), img, ease_io((f - a + 1) / XF))
            return img
    return Image.new('RGBA', (W, H), (0, 0, 0, 255))

if __name__ == '__main__':
    start, end = (int(sys.argv[5]), int(sys.argv[6])) if len(sys.argv) > 6 else (0, N)
    for f in range(start, min(end, N)):
        p = os.path.join(OUT, f'{f:04d}.jpg')
        if os.path.exists(p): continue
        im = frame(f).convert('RGB')
        g = np.random.default_rng(f).normal(0, 5.0, (H // 2, W // 2)).astype(np.float32)
        g = np.asarray(Image.fromarray(np.clip(g + 128, 0, 255).astype('uint8')).resize((W, H), Image.BILINEAR)).astype(np.float32)[..., None] - 128
        Image.fromarray(np.clip(np.asarray(im).astype(np.float32) + g, 0, 255).astype('uint8')).save(p, quality=93)
        if f % 60 == 0: print(AD, f, '/', N, flush=True)
