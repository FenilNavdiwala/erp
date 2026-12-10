<div class="erp-modal-backdrop" id="erp-photo-camera-modal">
    <div class="erp-modal" style="max-width: 540px;">
        <div class="erp-modal-header">
            <h3 class="erp-modal-title"><i class="fa-solid fa-camera" style="color: var(--primary);"></i> Capture Photo</h3>
            <button type="button" class="erp-modal-close" onclick="erpClosePhotoCamera()">&times;</button>
        </div>
        <div class="erp-modal-body" style="text-align: center;">
            <video id="erp-camera-video" autoplay playsinline muted style="width: 100%; max-height: 340px; border-radius: 8px; background: #0f172a; object-fit: cover;"></video>
            <canvas id="erp-camera-canvas" style="display: none;"></canvas>
            <div id="erp-camera-error" style="display: none; color: #dc2626; font-size: 0.85rem; margin-top: 8px; font-weight: 600;"></div>
            <div id="erp-camera-count" style="font-size: 0.8rem; color: #475569; margin-top: 8px;"></div>
        </div>
        <div class="erp-modal-footer" style="justify-content: space-between;">
            <button type="button" class="btn-erp btn-erp-secondary" onclick="erpSwitchPhotoCamera()">
                <i class="fa-solid fa-rotate"></i> Switch Camera
            </button>
            <div style="display: flex; gap: 8px;">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="erpClosePhotoCamera()">Done</button>
                <button type="button" class="btn-erp btn-erp-primary" id="erp-camera-snap-btn" onclick="erpSnapPhoto()">
                    <i class="fa-solid fa-camera"></i> Capture
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.erp-up-wrap { display: flex; flex-direction: column; gap: 8px; }
.erp-up-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.erp-up-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; cursor: pointer; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; transition: background 0.15s; }
.erp-up-btn:hover { background: #f1f5f9; }
.erp-up-btn-cam { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; }
.erp-up-btn-cam:hover { background: #dbeafe; }
.erp-up-grid { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
.erp-up-thumb { position: relative; width: 96px; height: 82px; border-radius: 6px; overflow: hidden; border: 1px solid #cbd5e1; background: #f8fafc; }
.erp-up-thumb.is-new { border: 2px solid #2563eb; }
.erp-up-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
.erp-up-del { position: absolute; top: 4px; right: 4px; width: 20px; height: 20px; border-radius: 50%; background: rgba(220, 38, 38, 0.92); color: #fff; border: none; font-size: 12px; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0; }
.erp-up-badge { position: absolute; bottom: 3px; left: 3px; background: rgba(37, 99, 235, 0.88); color: #fff; font-size: 9px; font-weight: 700; padding: 1px 5px; border-radius: 4px; }
</style>

<script>
window._erpPhotoState = window._erpPhotoState || {
    buffers: {},
    stream: null,
    activeKey: null,
    activeMultiple: true,
    facingMode: 'environment',
    capturedCount: 0,
};

window.erpHandlePhotoInput = function (input) {
    const key = input.dataset.uploaderKey;
    const multiple = input.dataset.multiple !== '0';
    if (!key || !input.files || !input.files.length) return;

    const dt = multiple && window._erpPhotoState.buffers[key]
        ? window._erpPhotoState.buffers[key]
        : new DataTransfer();

    Array.from(input.files).forEach((file) => {
        if (file && file.type && file.type.startsWith('image/')) {
            if (!multiple) {
                while (dt.items.length > 0) dt.items.remove(0);
            }
            dt.items.add(file);
        }
    });

    window._erpPhotoState.buffers[key] = dt;
    input.files = dt.files;
    window.erpRenderPhotoPreviews(key);
};

window.erpAddCapturedFile = function (key, file, multiple) {
    const input = document.querySelector(`input[data-uploader-key="${key}"]`);
    if (!input) return;

    const dt = multiple && window._erpPhotoState.buffers[key]
        ? window._erpPhotoState.buffers[key]
        : new DataTransfer();

    if (!multiple) {
        while (dt.items.length > 0) dt.items.remove(0);
    }
    dt.items.add(file);
    window._erpPhotoState.buffers[key] = dt;
    input.files = dt.files;
    window.erpRenderPhotoPreviews(key);
};

window.erpRemoveNewPhoto = function (key, idx) {
    const dt = window._erpPhotoState.buffers[key];
    const input = document.querySelector(`input[data-uploader-key="${key}"]`);
    if (!dt || !input) return;

    const nextDt = new DataTransfer();
    Array.from(dt.files).forEach((file, i) => {
        if (i !== idx) nextDt.items.add(file);
    });
    window._erpPhotoState.buffers[key] = nextDt;
    input.files = nextDt.files;
    window.erpRenderPhotoPreviews(key);
};

window.erpRenderPhotoPreviews = function (key) {
    const grid = document.querySelector(`[data-uploader-grid="${key}"]`);
    const dt = window._erpPhotoState.buffers[key];
    if (!grid) return;

    grid.querySelectorAll('.erp-up-thumb.is-new').forEach((el) => el.remove());
    if (!dt) return;

    Array.from(dt.files).forEach((file, idx) => {
        const thumb = document.createElement('div');
        thumb.className = 'erp-up-thumb is-new';

        const img = document.createElement('img');
        img.alt = file.name;
        const reader = new FileReader();
        reader.onload = (e) => { img.src = e.target.result; };
        reader.readAsDataURL(file);

        const badge = document.createElement('span');
        badge.className = 'erp-up-badge';
        badge.textContent = 'New';

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'erp-up-del';
        delBtn.title = 'Remove photo';
        delBtn.innerHTML = '&times;';
        delBtn.onclick = () => window.erpRemoveNewPhoto(key, idx);

        thumb.appendChild(img);
        thumb.appendChild(badge);
        thumb.appendChild(delBtn);
        grid.appendChild(thumb);
    });
};

window.erpOpenPhotoCamera = async function (key, multiple) {
    window._erpPhotoState.activeKey = key;
    window._erpPhotoState.activeMultiple = !!multiple;
    window._erpPhotoState.capturedCount = 0;

    const errEl = document.getElementById('erp-camera-error');
    const cntEl = document.getElementById('erp-camera-count');
    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }
    if (cntEl) cntEl.textContent = '';

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        const fallback = document.querySelector(`input[data-camera-fallback="${key}"]`);
        if (fallback) fallback.click();
        return;
    }

    openModal('erp-photo-camera-modal');
    await window.erpStartCameraStream();
};

window.erpStartCameraStream = async function () {
    const video = document.getElementById('erp-camera-video');
    const errEl = document.getElementById('erp-camera-error');
    if (window._erpPhotoState.stream) {
        window._erpPhotoState.stream.getTracks().forEach((t) => t.stop());
        window._erpPhotoState.stream = null;
    }

    try {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: window._erpPhotoState.facingMode },
            audio: false,
        });
        window._erpPhotoState.stream = stream;
        if (video) video.srcObject = stream;
    } catch (e) {
        if (errEl) {
            errEl.textContent = 'Camera unavailable or permission denied. Falling back to device camera/file picker...';
            errEl.style.display = 'block';
        }
        const key = window._erpPhotoState.activeKey;
        setTimeout(() => {
            window.erpClosePhotoCamera();
            const fallback = document.querySelector(`input[data-camera-fallback="${key}"]`);
            if (fallback) fallback.click();
        }, 700);
    }
};

window.erpSwitchPhotoCamera = async function () {
    window._erpPhotoState.facingMode = window._erpPhotoState.facingMode === 'environment' ? 'user' : 'environment';
    await window.erpStartCameraStream();
};

window.erpSnapPhoto = function () {
    const video = document.getElementById('erp-camera-video');
    const canvas = document.getElementById('erp-camera-canvas');
    const key = window._erpPhotoState.activeKey;
    const multiple = window._erpPhotoState.activeMultiple;
    if (!video || !canvas || !key || !video.videoWidth) return;

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

    canvas.toBlob((blob) => {
        if (!blob) return;
        const file = new File([blob], `camera_${Date.now()}.jpg`, { type: 'image/jpeg' });
        window.erpAddCapturedFile(key, file, multiple);
        window._erpPhotoState.capturedCount++;
        const cntEl = document.getElementById('erp-camera-count');
        if (cntEl) cntEl.textContent = `${window._erpPhotoState.capturedCount} photo(s) captured.`;
        if (!multiple) {
            window.erpClosePhotoCamera();
        }
    }, 'image/jpeg', 0.9);
};

window.erpClosePhotoCamera = function () {
    if (window._erpPhotoState.stream) {
        window._erpPhotoState.stream.getTracks().forEach((t) => t.stop());
        window._erpPhotoState.stream = null;
    }
    const video = document.getElementById('erp-camera-video');
    if (video) video.srcObject = null;
    closeModal('erp-photo-camera-modal');
};

window.erpHandleCameraFallback = function (input, key, multiple) {
    if (!input.files || !input.files.length) return;
    Array.from(input.files).forEach((file) => {
        if (file && file.type && file.type.startsWith('image/')) {
            window.erpAddCapturedFile(key, file, multiple);
        }
    });
    input.value = '';
};
</script>
