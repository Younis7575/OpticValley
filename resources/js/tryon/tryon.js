/**
 * Virtual Try-On — runs entirely in the browser. Camera frames and face
 * landmarks never leave the device; nothing is uploaded or stored.
 */
// Model is self-hosted (same domain, cached by the browser); Google is only a fallback.
const MODEL_URLS = ['/models/face_landmarker.task', 'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task'];
let landmarkerPromise = null, currentMode = 'VIDEO';

function createLandmarker() {
    return (async () => {
        const { FaceLandmarker, FilesetResolver } = await import('@mediapipe/tasks-vision');
        const fileset = await FilesetResolver.forVisionTasks('/mediapipe/wasm');
        const opts = (url, delegate) => ({ baseOptions: { modelAssetPath: url, delegate }, runningMode: 'VIDEO', numFaces: 1 });
        for (const url of MODEL_URLS) {
            for (const delegate of ['GPU', 'CPU']) {
                try { return await FaceLandmarker.createFromOptions(fileset, opts(url, delegate)); } catch { /* try next */ }
            }
        }
        throw new Error('Face tracking unavailable');
    })();
}

/** Start downloading the face-tracking engine early (e.g. when the try-on modal opens). */
export function preload() {
    if (!landmarkerPromise) landmarkerPromise = createLandmarker().catch((e) => { landmarkerPromise = null; throw e; });
    return landmarkerPromise;
}

async function getLandmarker(mode) {
    const lm = await preload();
    if (mode !== currentMode) { await lm.setOptions({ runningMode: mode }); currentMode = mode; }
    return lm;
}

const imgCache = new Map();
function loadImg(src) {
    if (!imgCache.has(src)) {
        imgCache.set(src, new Promise((res, rej) => { const i = new Image(); i.decoding = 'async'; i.onload = () => res(i); i.onerror = rej; i.src = src; }));
    }
    return imgCache.get(src);
}

/**
 * Draws the frame overlay. Uses the outer eye corners (33/263) and eye centres
 * (iris 468/473 when available, else eye-corner midpoints) for position and roll,
 * and the face edges (234/454) for width. Works for mirrored (selfie) and
 * non-mirrored video because left/right are decided on screen, not by landmark id.
 */
export function placement(lm, W, H, mirror, frame, imgW, imgH) {
    const P = (i) => ({ x: (mirror ? 1 - lm[i].x : lm[i].x) * W, y: lm[i].y * H });
    const mid = (a, b) => ({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 });
    let a = P(33), b = P(263);                      // outer eye corners
    let ca = lm[468] ? P(468) : mid(P(33), P(133));  // eye centres
    let cb = lm[473] ? P(473) : mid(P(263), P(362));
    if (a.x > b.x) { [a, b] = [b, a]; [ca, cb] = [cb, ca]; } // a = screen-left eye
    const faceL = P(234), faceR = P(454);
    const faceW = Math.hypot(faceR.x - faceL.x, faceR.y - faceL.y);
    const angle = Math.atan2(b.y - a.y, b.x - a.x);   // always within ±90° → never upside down
    const centre = mid(ca, cb);
    const w = faceW * 0.98 * (frame.scale || 1);
    const h = w * (imgH / imgW);
    // lens centres sit ~45% down the overlay image
    const ox = (frame.dx || 0) * w, oy = h * (0.05 + (frame.dy || 0));
    return { x: centre.x + Math.cos(angle) * ox - Math.sin(angle) * oy, y: centre.y + Math.sin(angle) * ox + Math.cos(angle) * oy, angle, w, h };
}

// Face outline (MediaPipe FACE_OVAL), used to hide the far temple behind the head.
const FACE_OVAL = [10, 338, 297, 332, 284, 251, 389, 356, 454, 323, 361, 288, 397, 365, 379, 378, 400, 377, 152, 148, 176, 149, 150, 136, 172, 58, 132, 93, 234, 127, 162, 21, 54, 103, 67, 109];

/**
 * Prepares an overlay once: trims thin leg strokes that stick out sideways in
 * product photos (only the front of the frame is kept), finds the hinge height
 * and samples the frame colour for the drawn temples.
 */
const prepCache = new WeakMap();
function prepare(img) {
    if (prepCache.has(img)) return prepCache.get(img);
    const W = img.naturalWidth, H = img.naturalHeight;
    const c = document.createElement('canvas'); c.width = W; c.height = H;
    const g = c.getContext('2d', { willReadFrequently: true });
    g.drawImage(img, 0, 0);
    let out = { canvas: img, sx: 0, sw: W, hingeY: 0.32, color: 'rgba(30,30,30,0.95)' };
    try {
        const d = g.getImageData(0, 0, W, H).data;
        const col = new Array(W).fill(0);
        for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) if (d[(y * W + x) * 4 + 3] > 140) col[x]++;
        const max = Math.max(...col) || 1;
        let L = 0, R = W - 1;
        while (L < W / 3 && col[L] < max * 0.12) L++;
        while (R > W * 2 / 3 && col[R] < max * 0.12) R--;
        // hinge = topmost solid row near the outer edges
        const edgeTop = (x0, x1) => { for (let y = 0; y < H; y++) for (let x = x0; x <= x1; x++) if (d[(y * W + x) * 4 + 3] > 140) return y; return H * 0.3; };
        const bw = Math.max(2, Math.round((R - L) * 0.04));
        const hingeY = (edgeTop(L, L + bw) + edgeTop(R - bw, R)) / 2 / H + 0.06;
        let r = 0, gg = 0, b = 0, n = 0;
        for (let y = 0; y < H; y++) for (const x0 of [L, R - bw]) for (let x = x0; x < x0 + bw; x++) {
            const i = (y * W + x) * 4; if (d[i + 3] > 200) { r += d[i]; gg += d[i + 1]; b += d[i + 2]; n++; }
        }
        const t = document.createElement('canvas'); t.width = R - L + 1; t.height = H;
        t.getContext('2d').drawImage(img, L, 0, R - L + 1, H, 0, 0, R - L + 1, H);
        out = { canvas: t, sx: L, sw: R - L + 1, hingeY: Math.min(0.6, Math.max(0.1, hingeY)), color: n ? `rgb(${r / n | 0},${gg / n | 0},${b / n | 0})` : out.color };
    } catch { /* cross-origin image: draw as is */ }
    prepCache.set(img, out);
    return out;
}

export function drawGlasses(ctx, lm, img, frame, W, H, mirror) {
    drawAt(ctx, img, placement(lm, W, H, mirror, frame, img.naturalWidth, img.naturalHeight), lm, W, H, mirror);
}

/** Draws the two temples from the hinges back to the ears; the far one is hidden behind the face. */
function drawTemples(ctx, prep, p, lm, W, H, mirror) {
    const P = (i) => ({ x: (mirror ? 1 - lm[i].x : lm[i].x) * W, y: lm[i].y * H, z: lm[i].z * W });
    const cos = Math.cos(p.angle), sin = Math.sin(p.angle);
    const toScreen = (lx, ly) => ({ x: p.x + lx * cos - ly * sin, y: p.y + lx * sin + ly * cos });
    const hy = -p.h / 2 + prep.hingeY * p.h;
    const hingeA = toScreen(-p.w / 2, hy), hingeB = toScreen(p.w / 2, hy);
    // ear anchor: just above the tragus (between face-edge points 127/234 and 356/454)
    let earA = P(127), earB = P(356), lowA = P(234), lowB = P(454);
    if (earA.x > earB.x) { [earA, earB] = [earB, earA]; [lowA, lowB] = [lowB, lowA]; }
    const anchor = (e, l) => ({ x: e.x * 0.6 + l.x * 0.4, y: e.y * 0.6 + l.y * 0.4, z: e.z });
    const ears = [anchor(earA, lowA), anchor(earB, lowB)];
    const thick = Math.max(2, p.w * 0.028);

    const faceW = Math.hypot(lowB.x - lowA.x, lowB.y - lowA.y) || 1;
    const dz = (ears[0].z - ears[1].z) / faceW; // > 0: left ear is farther from the camera
    const temple = ([h, e]) => {
        const dx = e.x - h.x, dy = e.y - h.y, len = Math.hypot(dx, dy) || 1;
        const nx = -dy / len, ny = dx / len;
        ctx.beginPath();
        ctx.moveTo(h.x + nx * thick / 2, h.y + ny * thick / 2);
        ctx.lineTo(e.x + nx * thick * 0.3, e.y + ny * thick * 0.3);
        ctx.quadraticCurveTo(e.x + dx / len * thick, e.y + dy / len * thick + thick, e.x - nx * thick * 0.3, e.y - ny * thick * 0.3); // bend over the ear
        ctx.lineTo(h.x - nx * thick / 2, h.y - ny * thick / 2);
        ctx.closePath();
        ctx.fill();
    };
    ctx.fillStyle = prep.color;
    [[hingeA, ears[0], dz < -0.06], [hingeB, ears[1], dz > 0.06]].forEach(([h, e, near]) => {
        ctx.save();
        if (!near) {
            // far (or straight-on) temple: only the part beside the head shows; the face hides the rest
            ctx.beginPath();
            ctx.rect(0, 0, W, H);
            FACE_OVAL.forEach((i, k) => { const q = P(i); k ? ctx.lineTo(q.x, q.y) : ctx.moveTo(q.x, q.y); });
            ctx.closePath();
            ctx.clip('evenodd');
        }
        temple([h, e]);
        ctx.restore();
    });
}

function drawAt(ctx, img, p, lm, W, H, mirror) {
    const prep = prepare(img);
    // the trimmed front spans the full face width
    const q = { ...p, h: p.w * img.naturalHeight / prep.sw };
    if (lm) drawTemples(ctx, prep, q, lm, W, H, mirror);
    ctx.save();
    ctx.translate(q.x, q.y);
    ctx.rotate(q.angle);
    ctx.drawImage(prep.canvas, -q.w / 2, -q.h / 2, q.w, q.h);
    ctx.restore();
}

export function createTryOn({ canvas, video, frames, onStatus }) {
    const ctx = canvas.getContext('2d');
    let stream = null, raf = 0, frame = frames[0], img = null, lastSeen = 0, running = false, photo = null;

    const status = (s, msg = '') => onStatus && onStatus(s, msg);

    frames.forEach((f) => { (window.requestIdleCallback || setTimeout)(() => loadImg(f.overlay)); }); // warm overlay cache

    async function setFrame(f) { frame = f; img = await loadImg(f.overlay); if (photo) renderPhoto(); }

    async function start(facingMode = 'user') {
        stop();
        if (!navigator.mediaDevices?.getUserMedia) { status('error', 'Your browser does not support camera access. Try uploading a photo instead.'); return; }
        status('loading', 'Starting camera…');
        const ready = Promise.all([getLandmarker('VIDEO'), loadImg(frame.overlay)]); // download while camera starts
        ready.catch(() => {});
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode, width: { ideal: 960 }, height: { ideal: 540 }, frameRate: { ideal: 30, max: 30 } }, audio: false });
        } catch (e) {
            const msg = e.name === 'NotAllowedError' ? 'Camera access is blocked. Tap the lock icon next to the address bar → Permissions → Camera → Allow, then try again — or upload a photo instead.'
                : e.name === 'NotFoundError' ? 'No camera was found on this device. You can upload a photo instead.'
                : 'The camera could not be started. Close other apps using it, or upload a photo instead.';
            status('error', msg); return;
        }
        video.srcObject = stream; await video.play();
        status('loading', 'Loading face tracking…');
        let lm;
        try { [lm, img] = await ready; }
        catch { status('error', 'Face tracking could not be loaded. Check your connection and try again.'); stop(); return; }
        photo = null; running = true; status('live');
        const mirror = facingMode === 'user';
        let last = '', lastTime = -1, smooth = null;
        const setStatus = (s, m = '') => { if (s !== last) { last = s; status(s, m); } };
        const ema = (prev, next, k) => prev + (next - prev) * k;
        const useRVFC = 'requestVideoFrameCallback' in video;
        const schedule = () => { raf = useRVFC ? video.requestVideoFrameCallback(loop) : requestAnimationFrame(loop); };
        const loop = () => {
            if (!running) return;
            if (video.currentTime === lastTime && !useRVFC) { schedule(); return; } // no new camera frame
            lastTime = video.currentTime;
            const W = video.videoWidth, H = video.videoHeight;
            if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; } // resizing resets the canvas, so only when needed
            ctx.save();
            if (mirror) { ctx.translate(W, 0); ctx.scale(-1, 1); }
            ctx.drawImage(video, 0, 0, W, H);
            ctx.restore();
            const now = performance.now();
            const res = lm.detectForVideo(video, now);
            if (res.faceLandmarks?.length) {
                lastSeen = now;
                const p = placement(res.faceLandmarks[0], W, H, mirror, frame, img.naturalWidth, img.naturalHeight);
                // light smoothing removes jitter without feeling laggy
                smooth = smooth ? { x: ema(smooth.x, p.x, 0.6), y: ema(smooth.y, p.y, 0.6), w: ema(smooth.w, p.w, 0.5), h: ema(smooth.h, p.h, 0.5), angle: ema(smooth.angle, p.angle, 0.6) } : p;
                drawAt(ctx, img, smooth, res.faceLandmarks[0], W, H, mirror);
                setStatus('live');
            } else {
                smooth = null;
                if (now - lastSeen > 1500) setStatus('noface', 'Face not detected — look at the camera in good, even light.');
            }
            schedule();
        };
        loop();
    }

    async function renderPhoto() {
        const lm = await getLandmarker('IMAGE');
        img = await loadImg(frame.overlay);
        const W = canvas.width = photo.naturalWidth, H = canvas.height = photo.naturalHeight;
        ctx.drawImage(photo, 0, 0, W, H);
        const res = lm.detect(photo);
        if (res.faceLandmarks?.length) { drawGlasses(ctx, res.faceLandmarks[0], img, frame, W, H, false); status('photo'); }
        else status('noface', 'We could not find a face in this photo. Try a clear, front-facing photo.');
    }

    async function usePhoto(file) {
        stop();
        if (!file || !/^image\/(jpeg|png|webp)$/.test(file.type) || file.size > 8 * 1024 * 1024) { status('error', 'Please choose a JPG, PNG or WebP photo under 8 MB.'); return; }
        status('loading', 'Analysing photo on your device…');
        const url = URL.createObjectURL(file);
        try { photo = await loadImg(url); await renderPhoto(); }
        catch { status('error', 'Face tracking could not be loaded. Check your connection and try again.'); }
        finally { imgCache.delete(url); URL.revokeObjectURL(url); }
    }

    function snapshot() { return canvas.toDataURL('image/jpeg', 0.92); }

    function stop() {
        running = false; cancelAnimationFrame(raf); if (video.cancelVideoFrameCallback) video.cancelVideoFrameCallback(raf);
        if (stream) { stream.getTracks().forEach((t) => t.stop()); stream = null; }
        video.srcObject = null;
    }

    return { start, stop, setFrame, usePhoto, snapshot };
}
