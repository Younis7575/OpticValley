"""Original synthesised score + Urdu voiceover for the three OpticValley ads.  Usage: python3 audio.py <1|2|3>"""
import os, subprocess, sys, wave
import numpy as np

AD = int(sys.argv[1])
SR = 48000
# scene start times (s) and total length — must match render.py
CUTS = {1: [0, 5, 10, 17, 22, 28, 31], 2: [0, 5, 12, 18, 24, 29, 32], 3: [0, 5, 11, 17, 24, 29, 32]}[AD]
DUR = {1: 35.0, 2: 36.0, 3: 36.0}[AD]
# Urdu lines, written in Devanagari so the system voice pronounces them (Roman Urdu in STORYBOARD.md)
VO = {
    1: [(0.6, 'आपका अंदाज़, आपकी पहचान।'),
        (5.5, 'हर फ़्रेम, नफ़ासत और मज़बूती के साथ।'),
        (10.6, 'मर्द, ख़वातीन और बच्चों के लिए, हर चेहरे के लिए बेहतरीन फ़्रेम।'),
        (17.5, 'नए डिज़ाइन, नए रंग।'),
        (22.4, 'प्रीमियम फ़्रेम, प्रिस्क्रिप्शन लेंस, और कैश ऑन डिलीवरी, पूरे पाकिस्तान में।'),
        (28.3, 'ऑप्टिक वैली।'),
        (31.3, 'आज ही ऑप्टिक वैली डॉट को पर अपना फ़्रेम चुनिए।')],
    2: [(0.6, 'कौन सा फ़्रेम आप पर जचेगा? अब सोचिए मत।'),
        (5.6, 'ऑप्टिक वैली के वर्चुअल ट्राई ऑन से, हर फ़्रेम अपने चेहरे पर आज़माइए।'),
        (12.4, 'बस अपने फ़ोन का कैमरा खोलिए, बिल्कुल लाइव।'),
        (18.4, 'फ़्रेम चुनिए, ट्राई ऑन दबाइए, और फ़ौरन देखिए।'),
        (24.4, 'पसंद आए, तो इत्मीनान से ऑर्डर कीजिए।'),
        (29.3, 'ऑप्टिक वैली।'),
        (32.3, 'अभी ट्राई कीजिए, ऑप्टिक वैली डॉट को पर।')],
    3: [(0.5, 'हर तफ़सील, बिल्कुल साफ़।'),
        (5.5, 'आपका नुस्ख़ा, बेहतरीन लेंस, और पसंदीदा फ़्रेम, सब एक जगह।'),
        (11.4, 'ऑनलाइन फ़्रेम चुनिए, लेंस सेलेक्ट कीजिए, और प्रिस्क्रिप्शन अपलोड कीजिए।'),
        (17.4, 'ब्लू लाइट और एंटी ग्लेयर लेंस, और कैश ऑन डिलीवरी, पूरे पाकिस्तान में।'),
        (24.4, 'आपका चश्मा, सीधा आपके घर।'),
        (29.3, 'ऑप्टिक वैली। आई केयर और आई वियर।'),
        (32.3, 'आज ही ऑर्डर कीजिए।')],
}[AD]

N = int(SR * DUR); t = np.arange(N) / SR
rng = np.random.default_rng(AD)
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'out'); os.makedirs(OUT, exist_ok=True)

def env(start, attack, hold, release):
    e = np.zeros(N); s = int(start * SR)
    seg = np.concatenate([np.linspace(0, 1, max(int(attack * SR), 1)), np.ones(max(int(hold * SR), 0)), np.linspace(1, 0, max(int(release * SR), 1))])
    e[s:s + len(seg)] = seg[:max(0, N - s)]; return e

def lp(x, cutoff):
    X = np.fft.rfft(x); f = np.fft.rfftfreq(len(x), 1 / SR); X *= 1 / np.sqrt(1 + (f / cutoff) ** 4); return np.fft.irfft(X, len(x))

def note(freq, start, length, vol):
    s = np.zeros(N)
    for k, h in enumerate((1, 0.5, 0.25), 1):
        for det in (-0.3, 0.3): s += h * np.sin(2 * np.pi * (freq * k + det) * t + k)
    return s * env(start, 1.0, max(0, length - 2.2), 1.2) * vol

# chord per scene; each ad gets its own key so they don't sound identical
KEYS = {1: 1.0, 2: 2 ** (2 / 12), 3: 2 ** (-2 / 12)}[AD]
PROG = [[146.83, 220.0, 261.63, 329.63], [116.54, 174.61, 233.08, 293.66], [130.81, 196.0, 261.63, 329.63],
        [110.0, 164.81, 220.0, 277.18], [116.54, 174.61, 233.08, 293.66], [174.61, 261.63, 349.23, 440.0], [146.83, 220.0, 293.66, 349.23]]
mix = np.zeros(N)
ends = CUTS[1:] + [DUR]
for (st, en), ch in zip(zip(CUTS, ends), PROG):
    for fr in ch: mix += note(fr * KEYS, st, en - st + 0.6, 0.033)
mix = lp(mix, 2600)

for i, st in enumerate(CUTS + [DUR - 0.8]):
    s = int(st * SR); L = int(2.2 * SR); tt = np.arange(L) / SR
    boom = np.sin(2 * np.pi * (55 * np.exp(-tt * 1.4) + 30) * tt) * np.exp(-tt * 2.2) + 0.3 * rng.standard_normal(L) * np.exp(-tt * 18)
    big = st in (CUTS[5], DUR - 0.8)
    mix[s:s + L] += boom[:max(0, N - s)] * (0.75 if big else 0.5)

bpm = 100; beat = 60 / bpm
for i in range(int((CUTS[5] - CUTS[1]) / beat)):
    st = CUTS[1] + i * beat; s = int(st * SR); L = int(0.35 * SR); tt = np.arange(L) / SR
    lvl = 0.22 if st < CUTS[2] else 0.3
    mix[s:s + L] += (np.sin(2 * np.pi * (90 * np.exp(-tt * 25) + 45) * tt) * np.exp(-tt * 9) * lvl)[:max(0, N - s)]
    hs = int((st + beat / 2) * SR); HL = int(0.08 * SR)
    hat = rng.standard_normal(HL) * np.exp(-np.arange(HL) / SR * 60)
    mix[hs:hs + HL] += np.diff(np.concatenate([[0], hat])) * (0.05 if st < CUTS[2] else 0.08)
arp = [523.25, 659.25, 783.99, 987.77]
for i in range(int((CUTS[3] - CUTS[2]) / (beat / 2))):
    st = CUTS[2] + i * beat / 2; s = int(st * SR); L = int(0.5 * SR); tt = np.arange(L) / SR
    mix[s:s + L] += (np.sin(2 * np.pi * arp[i % 4] * KEYS * tt) * np.exp(-tt * 7) * 0.04)[:max(0, N - s)]
rs = (t >= CUTS[5] - 2.5) & (t < CUTS[5])
mix += lp(rng.standard_normal(N) * rs, 3000) * ((t - (CUTS[5] - 2.5)) / 2.5).clip(0, 1) ** 2 * 0.2
for st in [c - 0.25 for c in CUTS[1:]]:
    s = int(st * SR); L = int(0.6 * SR); tt = np.arange(L) / SR
    w = rng.standard_normal(L) * np.sin(np.pi * tt / 0.6) ** 2
    mix[s:s + L] += lp(w, 2500)[:max(0, N - s)] * 0.22

# ---- Urdu voiceover (macOS "Lekha"), auto-fitted so no line overruns the next ----
vo = np.zeros(N)
starts = [s for s, _ in VO] + [DUR - 0.3]
for i, (st, line) in enumerate(VO):
    aiff = os.path.join(OUT, f'_vo{AD}_{i}.aiff'); raw = aiff[:-5] + '.raw'
    subprocess.run(['say', '-v', 'Lekha', '-r', '158', '-o', aiff, line], check=True)
    room = starts[i + 1] - st - 0.25
    dur = float(subprocess.run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', aiff], capture_output=True, text=True).stdout)
    tempo = min(1.3, max(1.0, dur / room))
    subprocess.run(['ffmpeg', '-y', '-loglevel', 'error', '-i', aiff, '-af', f'atempo={tempo:.3f}', '-f', 's16le', '-ac', '1', '-ar', str(SR), raw], check=True)
    v = np.frombuffer(open(raw, 'rb').read(), dtype=np.int16).astype(float) / 32768
    print(f'line {i}: {dur:.2f}s room {room:.2f}s tempo {tempo:.2f}' + ('  !! still long' if dur / tempo > room + 0.1 else ''))
    s = int(st * SR); vo[s:s + len(v)] += v[:max(0, N - s)] * 0.9
    os.remove(raw); os.remove(aiff)

vo = vo - lp(vo, 120); vo = vo + 0.25 * (vo - lp(vo, 3500))
ir_len = int(0.9 * SR); ir = rng.standard_normal(ir_len) * np.exp(-np.arange(ir_len) / SR * 6.5); ir[0] = 0
wet = np.fft.irfft(np.fft.rfft(vo, 2 * N) * np.fft.rfft(ir, 2 * N), 2 * N)[:N]
vo = vo + wet / np.abs(wet).max() * np.abs(vo).max() * 0.1
venv = np.convolve(np.abs(vo), np.ones(4800) / 4800, mode='same')
final = mix * (1 - 0.5 * np.clip(venv * 12, 0, 1)) + vo
final[-int(0.8 * SR):] *= np.linspace(1, 0, int(0.8 * SR))
final = final / max(1e-6, np.abs(final).max()) * 0.89
stereo = np.stack([final, np.roll(final, 24)], axis=1)
with wave.open(os.path.join(OUT, f'soundtrack_ad{AD}.wav'), 'wb') as w:
    w.setnchannels(2); w.setsampwidth(2); w.setframerate(SR); w.writeframes((stereo * 32767).astype(np.int16).tobytes())
print('written', AD)
