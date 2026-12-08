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

// pupils sit a little above the middle of the lens in most frames
const LENS_ROW = 0.46;

const sub = (a, b) => ({ x: a.x - b.x, y: a.y - b.y, z: a.z - b.z });
const add = (a, b) => ({ x: a.x + b.x, y: a.y + b.y, z: a.z + b.z });
const mul = (a, k) => ({ x: a.x * k, y: a.y * k, z: a.z * k });
const len3 = (a) => Math.hypot(a.x, a.y, a.z) || 1;
const norm = (a) => mul(a, 1 / len3(a));
const cross = (a, b) => ({ x: a.y * b.z - a.z * b.y, y: a.z * b.x - a.x * b.z, z: a.x * b.y - a.y * b.x });

/**
 * Places the frame in 3D from the face landmarks (x, y in pixels, z in the same
 * scale): the head's right/up/back axes give roll, yaw and pitch. The frame
 * front is drawn as two halves (hinge→bridge→hinge), so it narrows on the side
 * that turns away like a real frame, and it shortens when the head tilts down.
 * Temples run from each hinge back to the ear; the far one is hidden by the face.
 */
export function drawGlasses(ctx, lm, img, frame, W, H, mirror) {
    const prep = prepare(img);
    const P = (i) => ({ x: (mirror ? 1 - lm[i].x : lm[i].x) * W, y: lm[i].y * H, z: lm[i].z * W });
    let L = P(127), R = P(356);                 // face contour at eye level ≈ hinge positions
    if (L.x > R.x) [L, R] = [R, L];
    const top = P(10), chin = P(152), bridge3 = P(168);
    const right = norm(sub(R, L));
    let up = sub(top, chin);
    up = norm(sub(up, mul(right, up.x * right.x + up.y * right.y + up.z * right.z))); // orthogonal to right
    let back = norm(cross(right, up));
    if (back.z < 0) back = mul(back, -1);        // MediaPipe: larger z = farther from camera
    const down = mul(up, -1);

    const fw = len3(sub(R, L)) * 1.04 * (frame.scale || 1); // real frame width ≈ head width at the temples
    // lenses are centred on the pupils (iris landmarks), not on the face contour points, which sit lower
    const eyeA = lm[468] ? P(468) : P(33), eyeB = lm[473] ? P(473) : P(263);
    const eyes = mul(add(eyeA, eyeB), 0.5);
    let centre = mul(add(L, R), 0.5);
    centre = add(centre, mul(up, (eyes.x - centre.x) * up.x + (eyes.y - centre.y) * up.y + (eyes.z - centre.z) * up.z));
    centre = add(centre, mul(right, (frame.dx || 0) * fw));
    const ppx = fw / prep.sw;                    // 3D units per overlay pixel
    const imgH = img.naturalHeight;
    // put the overlay's hinge row on the hinge line, then the admin's vertical offset
    const shift = mul(down, (frame.dy || 0) * imgH * ppx);
    const hL = add(sub(centre, mul(right, fw / 2)), shift);
    const hR = add(add(centre, mul(right, fw / 2)), shift);
    // bridge sits where the nose bridge is along the hinge line (this is what makes the turned side narrower)
    const t = Math.min(0.75, Math.max(0.25, ((bridge3.x - L.x) * right.x + (bridge3.y - L.y) * right.y + (bridge3.z - L.z) * right.z) / len3(sub(R, L))));
    const hB = add(hL, mul(sub(hR, hL), t));
    const hy = LENS_ROW * imgH;               // overlay row that sits on the pupils
    const ay = mul(down, ppx);                    // screen step for one overlay row (x, y only are used)

    // temples first, so the front covers their roots
    const ear = (h) => add(add(h, mul(back, fw * 0.6)), mul(down, fw * 0.12));
    const thick = Math.max(2, fw * 0.026);
    const faceTurn = (L.z - R.z) / fw;            // > 0: left side farther away
    ctx.fillStyle = prep.color;
    [[hL, faceTurn < -0.05], [hR, faceTurn > 0.05]].forEach(([h, near]) => {
        const e = ear(h);
        const dx = e.x - h.x, dy = e.y - h.y, d = Math.hypot(dx, dy);
        if (d < thick) return;
        const nx = -dy / d, ny = dx / d;
        ctx.save();
        if (!near) {
            ctx.beginPath();
            ctx.rect(0, 0, W, H);
            FACE_OVAL.forEach((i, k) => { const q = P(i); k ? ctx.lineTo(q.x, q.y) : ctx.moveTo(q.x, q.y); });
            ctx.closePath();
            ctx.clip('evenodd');
        }
        const tip = add(e, mul(down, fw * 0.08));
        ctx.beginPath();
        ctx.moveTo(h.x + nx * thick / 2, h.y + ny * thick / 2);
        ctx.lineTo(e.x + nx * thick * 0.35, e.y + ny * thick * 0.35);
        ctx.quadraticCurveTo(e.x + dx / d * thick * 1.5, e.y + dy / d * thick * 1.5, tip.x, tip.y); // curls down behind the ear
        ctx.lineTo(e.x - nx * thick * 0.35, e.y - ny * thick * 0.35);
        ctx.lineTo(h.x - nx * thick / 2, h.y - ny * thick / 2);
        ctx.closePath();
        ctx.fill();
        ctx.restore();
    });

    // front: left half maps overlay x∈[0, sw/2] onto hinge→bridge, right half onto bridge→hinge
    const half = prep.sw / 2;
    [[hL, hB, 0], [hB, hR, half]].forEach(([a, b, x0]) => {
        const ax = { x: (b.x - a.x) / half, y: (b.y - a.y) / half };
        const o = { x: a.x - ax.x * x0 - ay.x * hy, y: a.y - ax.y * x0 - ay.y * hy };
        ctx.save();
        ctx.setTransform(ax.x, ax.y, ay.x, ay.y, o.x, o.y);
        ctx.beginPath();
        ctx.rect(x0 - 0.5, -1, half + 1, imgH + 2); // tiny overlap hides the seam
        ctx.clip();
        ctx.drawImage(prep.canvas, 0, 0, prep.sw, imgH);
        ctx.restore();
    });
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
                const cur = res.faceLandmarks[0];
                // light smoothing of the landmarks removes jitter without feeling laggy
                smooth = smooth ? cur.map((q, i) => ({ x: ema(smooth[i].x, q.x, 0.55), y: ema(smooth[i].y, q.y, 0.55), z: ema(smooth[i].z, q.z, 0.45) })) : cur.map((q) => ({ x: q.x, y: q.y, z: q.z }));
                drawGlasses(ctx, smooth, img, frame, W, H, mirror);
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
