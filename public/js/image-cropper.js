export function calculateCropRect(imageWidth, imageHeight, frameWidth, frameHeight, zoom = 1, panX = 0, panY = 0) {
    if ([imageWidth, imageHeight, frameWidth, frameHeight].some(value => !Number.isFinite(value) || value <= 0)) {
        throw new TypeError('Ukuran gambar dan area crop harus lebih besar dari nol.');
    }

    const scale = Math.max(frameWidth / imageWidth, frameHeight / imageHeight) * Math.max(1, zoom);
    const renderedWidth = imageWidth * scale;
    const renderedHeight = imageHeight * scale;
    const maxPanX = Math.max(0, (renderedWidth - frameWidth) / 2);
    const maxPanY = Math.max(0, (renderedHeight - frameHeight) / 2);
    const offsetX = Math.min(maxPanX, Math.max(-maxPanX, panX));
    const offsetY = Math.min(maxPanY, Math.max(-maxPanY, panY));
    const width = frameWidth / scale;
    const height = frameHeight / scale;
    const x = Math.min(imageWidth - width, Math.max(0, (renderedWidth - frameWidth) / 2 - offsetX) / scale);
    const y = Math.min(imageHeight - height, Math.max(0, (renderedHeight - frameHeight) / 2 - offsetY) / scale);
    const round = value => Math.round(value * 1e6) / 1e6;

    return { x: round(x), y: round(y), width: round(width), height: round(height) };
}

const css = `
.image-crop-dialog{width:min(760px,calc(100vw - 28px));max-width:none;max-height:calc(100dvh - 28px);padding:0;border:1px solid #dfe4ee;border-radius:16px;color:#17223a;background:#fff;box-shadow:0 24px 80px #11182740}
.image-crop-dialog::backdrop{background:#10172bcc}
.image-crop-shell{display:flex;max-height:calc(100dvh - 30px);flex-direction:column}
.image-crop-head,.image-crop-foot{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 20px}
.image-crop-head{border-bottom:1px solid #e9edf4}
.image-crop-head h2{margin:0;font-size:18px;font-weight:700;color:#14123f}
.image-crop-head p{margin:4px 0 0;font-size:12px;line-height:1.4;color:#60708a}
.image-crop-close{display:grid;width:36px;height:36px;place-items:center;border:1px solid #dfe4ee;border-radius:9px;background:#fff;color:#334155;font-size:21px;cursor:pointer}
.image-crop-body{display:grid;gap:16px;overflow:auto;padding:18px 20px}
.image-crop-stage{position:relative;width:100%;max-height:55dvh;overflow:hidden;border-radius:10px;background:#171a27;touch-action:none;cursor:grab}
.image-crop-stage:active{cursor:grabbing}
.image-crop-canvas{display:block;width:100%;height:100%;user-select:none}
.image-crop-canvas:focus-visible{outline:3px solid #a5b4fc;outline-offset:-3px}
.image-crop-tools{display:flex;align-items:center;gap:14px}
.image-crop-tools label{flex:1;font-size:12px;font-weight:600;color:#334155}
.image-crop-tools input{display:block;width:100%;margin-top:8px;accent-color:#24215f}
.image-crop-zoom{min-width:46px;text-align:right;font-size:12px;font-variant-numeric:tabular-nums;color:#53627b}
.image-crop-tip{margin:0;font-size:12px;color:#64748b}
.image-crop-foot{border-top:1px solid #e9edf4}
.image-crop-actions{display:flex;justify-content:flex-end;gap:8px}
.image-crop-button{min-height:38px;padding:8px 13px;border:1px solid #d9dfeb;border-radius:9px;background:#fff;color:#24215f;font-family:inherit;font-size:12px;font-weight:600;cursor:pointer}
.image-crop-button:hover{background:#f7f8fc}
.image-crop-button:focus-visible,.image-crop-close:focus-visible,.image-crop-tools input:focus-visible{outline:3px solid #827cf766;outline-offset:2px}
.image-crop-button:disabled{opacity:.55;cursor:wait}
.image-crop-button-primary{border-color:#24215f;background:#24215f;color:#fff}
.image-crop-button-primary:hover{background:#171545}
.image-crop-status{margin:5px 0 0;font-size:11px;color:#53627b}
@media(max-width:560px){.image-crop-head,.image-crop-foot{padding:14px}.image-crop-body{padding:14px}.image-crop-foot{align-items:stretch;flex-direction:column-reverse}.image-crop-actions{width:100%}.image-crop-button{flex:1}}
`;

function createCropDialog() {
    const style = document.createElement('style');
    style.textContent = css;
    document.head.append(style);

    const dialog = document.createElement('dialog');
    dialog.className = 'image-crop-dialog';
    dialog.setAttribute('aria-labelledby', 'image-crop-title');
    dialog.innerHTML = `
        <div class="image-crop-shell">
            <header class="image-crop-head">
                <div><h2 id="image-crop-title">Sesuaikan gambar</h2><p data-crop-step></p></div>
                <button type="button" class="image-crop-close" data-crop-cancel aria-label="Batalkan crop"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg></button>
            </header>
            <div class="image-crop-body">
                <div class="image-crop-stage"><canvas class="image-crop-canvas" tabindex="0" aria-label="Pratinjau crop. Gunakan tombol panah untuk menggeser gambar."></canvas></div>
                <div class="image-crop-tools">
                    <label>Perbesaran
                        <input data-crop-zoom type="range" min="100" max="300" step="1" value="100" aria-label="Atur perbesaran gambar">
                    </label>
                    <output class="image-crop-zoom" data-crop-zoom-label>100%</output>
                </div>
                <p class="image-crop-tip">Seret gambar untuk mengatur bagian yang terlihat. Rasio crop menyesuaikan area gambar ini.</p>
            </div>
            <footer class="image-crop-foot">
                <button type="button" class="image-crop-button" data-crop-skip>Lewati crop</button>
                <div class="image-crop-actions">
                    <button type="button" class="image-crop-button" data-crop-cancel>Batalkan pilihan</button>
                    <button type="button" class="image-crop-button image-crop-button-primary" data-crop-apply>Gunakan crop</button>
                </div>
            </footer>
        </div>`;
    document.body.append(dialog);
    return dialog;
}

function readImage(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => resolve({ image, url });
        image.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Gambar tidak dapat dibuka. Pilih file gambar lain.'));
        };
        image.src = url;
    });
}

function cropImage(image, canvas, zoom, panX, panY) {
    const frameWidth = canvas.clientWidth;
    const frameHeight = canvas.clientHeight;
    const rect = calculateCropRect(image.naturalWidth, image.naturalHeight, frameWidth, frameHeight, zoom, panX, panY);
    const output = document.createElement('canvas');
    const downscale = Math.min(1, 2560 / Math.max(rect.width, rect.height));
    output.width = Math.max(1, Math.round(rect.width * downscale));
    output.height = Math.max(1, Math.round(rect.height * downscale));
    output.getContext('2d', { alpha: true }).drawImage(image, rect.x, rect.y, rect.width, rect.height, 0, 0, output.width, output.height);

    return new Promise((resolve, reject) => {
        output.toBlob(blob => blob ? resolve(blob) : reject(new Error('Hasil crop tidak dapat dibuat.')), 'image/webp', 0.9);
    });
}

function setupInput(input, dialog) {
    const canvas = dialog.querySelector('.image-crop-canvas');
    const context = canvas.getContext('2d');
    const stage = dialog.querySelector('.image-crop-stage');
    const ratio = (input.dataset.cropRatio || '3:2').split(':').map(Number);
    stage.style.aspectRatio = `${ratio[0]} / ${ratio[1]}`;
    const zoomControl = dialog.querySelector('[data-crop-zoom]');
    const zoomLabel = dialog.querySelector('[data-crop-zoom-label]');
    const stepLabel = dialog.querySelector('[data-crop-step]');
    const applyButton = dialog.querySelector('[data-crop-apply]');
    const skipButton = dialog.querySelector('[data-crop-skip]');
    const cancelButtons = dialog.querySelectorAll('[data-crop-cancel]');
    let files = [];
    let results = [];
    let index = 0;
    let currentImage = null;
    let currentUrl = null;
    let zoom = 1;
    let panX = 0;
    let panY = 0;
    let dragStart = null;

    const canvasSize = () => {
        const bounds = stage.getBoundingClientRect();
        if (!bounds.width) return;
        const height = Math.min(bounds.width * ratio[1] / ratio[0], window.innerHeight * 0.55);
        stage.style.height = `${height}px`;
        canvas.width = Math.round(bounds.width * window.devicePixelRatio);
        canvas.height = Math.round(height * window.devicePixelRatio);
        context.setTransform(window.devicePixelRatio, 0, 0, window.devicePixelRatio, 0, 0);
        draw();
    };

    const draw = () => {
        if (!currentImage || !canvas.clientWidth || !canvas.clientHeight) return;
        const scale = Math.max(canvas.clientWidth / currentImage.naturalWidth, canvas.clientHeight / currentImage.naturalHeight) * zoom;
        const width = currentImage.naturalWidth * scale;
        const height = currentImage.naturalHeight * scale;
        const maxX = Math.max(0, (width - canvas.clientWidth) / 2);
        const maxY = Math.max(0, (height - canvas.clientHeight) / 2);
        panX = Math.min(maxX, Math.max(-maxX, panX));
        panY = Math.min(maxY, Math.max(-maxY, panY));
        context.clearRect(0, 0, canvas.clientWidth, canvas.clientHeight);
        context.drawImage(currentImage, (canvas.clientWidth - width) / 2 + panX, (canvas.clientHeight - height) / 2 + panY, width, height);
    };

    const finish = () => {
        const transfer = new DataTransfer();
        results.forEach(file => transfer.items.add(file));
        input.files = transfer.files;
        const status = input.closest('[data-crop-container]')?.querySelector('[data-crop-status]');
        if (status) status.textContent = `${results.filter(file => file.type.startsWith('image/')).length} gambar siap diunggah sebagai WebP${results.some(file => file.type.startsWith('video/')) ? '; video tetap memakai file asli' : ''}.`;
        dialog.close();
    };

    const cancel = () => {
        if (currentUrl) URL.revokeObjectURL(currentUrl);
        currentUrl = null;
        currentImage = null;
        files = [];
        results = [];
        index = 0;
        input.value = '';
        const status = input.closest('[data-crop-container]')?.querySelector('[data-crop-status]');
        if (status) status.textContent = 'Pilihan gambar dibatalkan.';
        dialog.close();
    };

    const showNext = async () => {
        if (currentUrl) URL.revokeObjectURL(currentUrl);
        currentUrl = null;
        currentImage = null;
        while (index < files.length && !files[index].type.startsWith('image/')) {
            results.push(files[index]);
            index++;
        }
        if (index >= files.length) {
            finish();
            return;
        }

        try {
            const loaded = await readImage(files[index]);
            currentImage = loaded.image;
            currentUrl = loaded.url;
        } catch (error) {
            window.alert(error.message);
            index++;
            return showNext();
        }

        const label = input.dataset.cropLabel || 'gambar';
        stepLabel.textContent = `${label} · Rasio ${ratio[0]}:${ratio[1]} · ${index + 1} dari ${files.length} · ${files[index].name}`;
        zoom = 1;
        panX = 0;
        panY = 0;
        zoomControl.value = '100';
        zoomLabel.value = '100%';
        if (!dialog.open) dialog.showModal();
        requestAnimationFrame(canvasSize);
    };

    input.addEventListener('change', () => {
        const selected = Array.from(input.files || []);
        if (!selected.some(file => file.type.startsWith('image/'))) return;
        files = selected;
        results = [];
        index = 0;
        showNext();
    });

    zoomControl.addEventListener('input', () => {
        zoom = Number(zoomControl.value) / 100;
        zoomLabel.value = `${zoomControl.value}%`;
        draw();
    });

    canvas.addEventListener('pointerdown', event => {
        dragStart = { x: event.clientX, y: event.clientY, panX, panY };
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (!dragStart) return;
        panX = dragStart.panX + event.clientX - dragStart.x;
        panY = dragStart.panY + event.clientY - dragStart.y;
        draw();
    });
    canvas.addEventListener('pointerup', () => { dragStart = null; });
    canvas.addEventListener('pointercancel', () => { dragStart = null; });
    canvas.addEventListener('keydown', event => {
        const step = event.shiftKey ? 24 : 8;
        if (event.key === 'ArrowLeft') panX -= step;
        else if (event.key === 'ArrowRight') panX += step;
        else if (event.key === 'ArrowUp') panY -= step;
        else if (event.key === 'ArrowDown') panY += step;
        else return;
        event.preventDefault();
        draw();
    });
    applyButton.addEventListener('click', async () => {
        applyButton.disabled = true;
        applyButton.textContent = 'Memproses…';
        try {
            const blob = await cropImage(currentImage, canvas, zoom, panX, panY);
            const filename = files[index].name.replace(/\.[^.]+$/, '') + '.webp';
            results.push(new File([blob], filename, { type: 'image/webp', lastModified: Date.now() }));
            index++;
            await showNext();
        } catch (error) {
            window.alert(error.message);
        } finally {
            applyButton.disabled = false;
            applyButton.textContent = 'Gunakan crop';
        }
    });
    skipButton.addEventListener('click', async () => {
        results.push(files[index]);
        index++;
        await showNext();
    });
    cancelButtons.forEach(button => button.addEventListener('click', cancel));
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        cancel();
    });
    new ResizeObserver(canvasSize).observe(stage);
}

if (typeof document !== 'undefined') {
    const inputs = document.querySelectorAll('input[type="file"][data-image-crop]');
    if (inputs.length) {
        const dialog = createCropDialog();
        inputs.forEach(input => setupInput(input, dialog));
    }
}
