<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, maximum-scale=5">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <title>@yield('title', 'Kranti Engineers ERP') — Motor Repair & Workshop Inventory</title>

    <!-- Favicon -->
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpeg') }}">

    <!-- Google Fonts & Font Awesome 6 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- DataTables CSS CDN -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">

    <!-- SweetAlert2 CSS CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Select2 CSS CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">

    <!-- ERP Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/erp-custom.css') }}?v=1.3.7">

    @stack('styles')
</head>
<body>
    <div class="erp-container">
        <!-- Sidebar Navigation -->
        @include('layout.sidebar')
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Main Workspace -->
        <div class="erp-main-wrapper">
            <!-- Header Navbar -->
            @include('layout.header')

            <!-- Page Content -->
            <main class="erp-content">
                @yield('content')
            </main>

            <!-- Footer -->
            @include('layout.footer')
        </div>
    </div>

    <!-- DataTables JS CDN -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    <!-- SweetAlert2 JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Select2 JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- Local Barcode, QR Code & Camera Scanner Scripts -->
    <script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
    <script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
    <script src="{{ asset('js/qrcode.min.js') }}"></script>
    <script src="{{ asset('js/erp-select.js') }}?v=1.3.0"></script>

    <!-- Session Alerts via SweetAlert2 -->
    @if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: {!! json_encode(session('success')) !!},
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
        });
    </script>
    @endif

    @if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: {!! json_encode(session('error')) !!},
                confirmButtonColor: '#ff6b35'
            });
        });
    </script>
    @endif

    <!-- Core ERP Helper Scripts -->
    <script>
        // If browser restores this page from Back/Forward cache after logout, force a fresh load
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        // ERP Base URL for API & AJAX requests
        window.APP_URL = "{{ rtrim(url('/'), '/') }}";
        const APP_URL = window.APP_URL;

        // Set up CSRF token for all fetch calls
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // JWT issued at login for authenticated API requests.
        window.ERP_AUTH = {
            token: @json(session('api_token'))
        };

        if (window.ERP_AUTH.token) {
            try { sessionStorage.setItem('erp_jwt_token', window.ERP_AUTH.token); } catch (e) {}
        }

        (function () {
            const nativeFetch = window.fetch.bind(window);

            function isAppRequest(input) {
                try {
                    const raw = (typeof input === 'string' || input instanceof URL)
                        ? String(input)
                        : (input && input.url ? input.url : '');
                    return new URL(raw, window.location.origin).origin === window.location.origin;
                } catch (e) {
                    return false;
                }
            }

            window.fetch = async function (input, init) {
                if (!isAppRequest(input)) {
                    return nativeFetch(input, init);
                }

                const options = Object.assign({}, init);
                const headers = new Headers(options.headers || {});
                const token = (window.ERP_AUTH && window.ERP_AUTH.token) || sessionStorage.getItem('erp_jwt_token');
                if (token) {
                    headers.set('Authorization', 'Bearer ' + token);
                }
                options.headers = headers;

                const response = await nativeFetch(input, options);
                const readJson = response.json.bind(response);
                response.json = async function () {
                    const payload = await readJson();
                    if (payload && typeof payload === 'object' && typeof payload.status === 'boolean' && 'data' in payload) {
                        if (Array.isArray(payload.data)) {
                            payload.data.status = payload.status;
                            payload.data.message = payload.message;
                            return payload.data;
                        }
                        if (payload.data && typeof payload.data === 'object') {
                            return Object.assign({}, payload.data, {
                                status: payload.status,
                                message: payload.message,
                                data: payload.data
                            });
                        }
                        return payload;
                    }
                    return payload;
                };
                return response;
            };

            /**
             * Standard API helper returning { status, message, data } JSON response.
             */
            window.erpApi = async function (url, options = {}) {
                const headers = Object.assign({
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }, options.headers || {});
                if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
                    headers['Content-Type'] = 'application/json';
                    options.body = JSON.stringify(options.body);
                }
                const res = await window.fetch(url, Object.assign({}, options, { headers }));
                const json = await res.json();
                return {
                    ok: res.ok && json?.status !== false,
                    status: json?.status ?? res.ok,
                    message: json?.message || (res.ok ? 'Success' : 'Request failed'),
                    data: json && typeof json === 'object' && 'data' in json ? json.data : json
                };
            };
        })();

        // SweetAlert2 Toast Helper
        function showToast(message, type = 'success') {
            const icon = type === 'success' ? 'success' : (type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'info'));
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: message,
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true
            });
        }

        // SweetAlert2 Confirmation Dialog Helper
        function swalConfirm(title, text = '', confirmBtnText = 'Yes, Proceed!') {
            return Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff6b35',
                cancelButtonColor: '#64748b',
                confirmButtonText: confirmBtnText,
                cancelButtonText: 'Cancel',
                reverseButtons: true
            });
        }

        // Modal Helpers
        function openModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.remove('active');
                if (!document.querySelector('.erp-modal-backdrop.active')) {
                    document.body.style.overflow = '';
                }
            }
        }

        // Close modal when clicking backdrop
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('erp-modal-backdrop')) {
                e.target.classList.remove('active');
                if (!document.querySelector('.erp-modal-backdrop.active')) {
                    document.body.style.overflow = '';
                }
            }
        });

        // Initialize DataTables on all .erp-datatable tables
        $(document).ready(function() {
            if ($.fn.DataTable) {
                // Prevent native alert dialogs for DataTables warnings
                $.fn.dataTable.ext.errMode = 'none';

                $('.erp-datatable').each(function() {
                    const $table = $(this);

                    // A single colspan cell (the "no records" row) has fewer DOM cells
                    // than columns. DataTables then crashes setting _DT_CellIndex.
                    let columnCount = 0;
                    $table.children('thead').children('tr').first().children('th, td').each(function() {
                        columnCount += parseInt(this.getAttribute('colspan'), 10) || 1;
                    });

                    let emptyMessage = null;
                    $table.children('tbody').children('tr').each(function() {
                        const $cells = $(this).children('td, th');
                        const hasSpan = $cells.toArray().some(function(cell) {
                            return (parseInt(cell.getAttribute('colspan'), 10) || 1) > 1;
                        });

                        if (hasSpan && $cells.length === 1) {
                            emptyMessage = $cells.text().trim() || emptyMessage;
                            $(this).remove();
                            return;
                        }

                        if (columnCount && !hasSpan && $cells.length < columnCount) {
                            for (let i = $cells.length; i < columnCount; i++) {
                                $(this).append('<td></td>');
                            }
                        }
                    });

                    // Listen to DataTables errors and log gracefully
                    $table.on('error.dt', function(e, settings, techNote, message) {
                        console.warn('DataTables warning suppressed:', message);
                    });

                    if (!$.fn.DataTable.isDataTable(this)) {
                        $table.DataTable({
                            pageLength: 25,
                            lengthMenu: [10, 25, 50, 100],
                            order: [], // Preserve server-side descending order
                            autoWidth: false,
                            language: {
                                search: "",
                                searchPlaceholder: "Search records...",
                                lengthMenu: "Show _MENU_ records",
                                info: "Showing _START_ to _END_ of _TOTAL_ records",
                                infoEmpty: "No records found",
                                emptyTable: emptyMessage || "No records available",
                                zeroRecords: "No matching records found",
                                paginate: {
                                    first: '<i class="fa-solid fa-angles-left"></i>',
                                    previous: '<i class="fa-solid fa-angle-left"></i>',
                                    next: '<i class="fa-solid fa-angle-right"></i>',
                                    last: '<i class="fa-solid fa-angles-right"></i>'
                                }
                            }
                        });
                    }
                });
            }
        });
        // Global HTML5 Camera Scanner Handler
        let globalCameraScanner = null;
        let globalCameraScannerActive = false;
        let activeScannerTargetInputId = null;
        let activeScannerTargetCallback = null;
        let cameraScanHandled = false;

        function handleSuccessfulScan(decodedText) {
            if (cameraScanHandled) return;
            cameraScanHandled = true;
            closeCameraScanner();

            let targetInput = null;
            if (typeof activeScannerTargetInputId === 'string' && activeScannerTargetInputId) {
                targetInput = document.getElementById(activeScannerTargetInputId);
                if (targetInput) {
                    targetInput.value = decodedText;
                    targetInput.dispatchEvent(new Event('input', { bubbles: true }));
                    targetInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            if (typeof activeScannerTargetCallback === 'function') {
                activeScannerTargetCallback(decodedText);
            } else if (targetInput) {
                const enterInit = { key: 'Enter', code: 'Enter', keyCode: 13, which: 13, bubbles: true, cancelable: true };
                targetInput.dispatchEvent(new KeyboardEvent('keydown', enterInit));
                targetInput.dispatchEvent(new KeyboardEvent('keypress', enterInit));
                targetInput.dispatchEvent(new KeyboardEvent('keyup', enterInit));
            }
        }

        window.openCameraScanner = function(targetInputIdOrCallback, optionalCallback) {
            cameraScanHandled = false;
            if (typeof targetInputIdOrCallback === 'function') {
                activeScannerTargetInputId = null;
                activeScannerTargetCallback = targetInputIdOrCallback;
            } else {
                activeScannerTargetInputId = targetInputIdOrCallback || null;
                activeScannerTargetCallback = (typeof optionalCallback === 'function') ? optionalCallback : null;
            }
            openModal('camera-scanner-modal');
            const statusEl = document.getElementById('camera-scanner-status');
            const selectEl = document.getElementById('camera-source-select');
            const previewWrap = document.getElementById('camera-upload-preview-wrap');
            const previewImg = document.getElementById('camera-upload-preview-img');
            const uploadInput = document.getElementById('camera-upload-photo-input');
            if (previewWrap) previewWrap.style.display = 'none';
            if (previewImg) previewImg.src = '';
            if (uploadInput) uploadInput.value = '';
            if (statusEl) statusEl.textContent = 'Starting camera...';

            if (globalCameraScanner) {
                try { globalCameraScanner.stop().catch(() => {}); } catch(e) {}
            }

            setTimeout(() => {
                try {
                    const formats = [
                        Html5QrcodeSupportedFormats.CODE_128,
                        Html5QrcodeSupportedFormats.QR_CODE,
                        Html5QrcodeSupportedFormats.CODE_39,
                        Html5QrcodeSupportedFormats.EAN_13,
                        Html5QrcodeSupportedFormats.EAN_8,
                        Html5QrcodeSupportedFormats.UPC_A
                    ];

                    globalCameraScanner = new Html5Qrcode("camera-reader-viewport", {
                        formatsToSupport: formats,
                        verbose: false,
                        experimentalFeatures: {
                            useBarCodeDetectorIfSupported: true
                        }
                    });

                    // List available cameras
                    Html5Qrcode.getCameras().then(devices => {
                        if (devices && devices.length && selectEl) {
                            selectEl.innerHTML = '';
                            devices.forEach((dev, idx) => {
                                const opt = document.createElement('option');
                                opt.value = dev.id;
                                opt.textContent = dev.label || `Camera ${idx + 1}`;
                                selectEl.appendChild(opt);
                            });
                            selectEl.style.display = devices.length > 1 ? 'inline-block' : 'none';
                        }
                    }).catch(() => {});

                    const config = {
                        fps: 15,
                        qrbox: (viewfinderWidth, viewfinderHeight) => {
                            return {
                                width: Math.floor(viewfinderWidth * 0.90),
                                height: Math.floor(viewfinderHeight * 0.72)
                            };
                        },
                        aspectRatio: 1.333333
                    };

                    globalCameraScanner.start(
                        { facingMode: "environment" },
                        config,
                        (decodedText) => {
                            if (statusEl) statusEl.textContent = 'Decoded: ' + decodedText;
                            if (navigator.vibrate) navigator.vibrate(100);
                            handleSuccessfulScan(decodedText);
                        },
                        () => {} // Suppress per-frame no-detection noise
                    ).then(() => {
                        globalCameraScannerActive = true;
                        if (statusEl) statusEl.innerHTML = '<span style="color: var(--success);"><i class="fa-solid fa-circle-check"></i> Camera active. Center the QR code or Barcode inside the box.</span>';
                    }).catch(err => {
                        console.warn('Camera scan start error:', err);
                        if (statusEl) statusEl.innerHTML = '<span style="color: var(--danger);"><i class="fa-solid fa-triangle-exclamation"></i> Camera permission needed or camera busy. Try uploading a photo below or enter code manually.</span>';
                    });
                } catch (err) {
                    console.error('Html5Qrcode init error:', err);
                    if (statusEl) statusEl.textContent = 'Could not initialize camera scanner.';
                }
            }, 250);
        };

        window.switchCameraSource = function(cameraId) {
            if (!globalCameraScanner || !cameraId) return;
            const statusEl = document.getElementById('camera-scanner-status');
            if (statusEl) statusEl.textContent = 'Switching camera...';

            globalCameraScanner.stop().then(() => {
                const config = {
                    fps: 15,
                    qrbox: (w, h) => ({ width: Math.floor(w * 0.90), height: Math.floor(h * 0.72) }),
                    aspectRatio: 1.333333
                };
                globalCameraScanner.start(
                    cameraId,
                    config,
                    (decodedText) => {
                        handleSuccessfulScan(decodedText);
                    },
                    () => {}
                ).then(() => {
                    if (statusEl) statusEl.innerHTML = '<span style="color: var(--success);">Camera switched.</span>';
                });
            }).catch(e => console.error(e));
        };

        window.scanUploadedBarcodeImage = function(fileInput) {
            if (!fileInput.files || !fileInput.files.length) return;
            const file = fileInput.files[0];
            const statusEl = document.getElementById('camera-scanner-status');
            const previewWrap = document.getElementById('camera-upload-preview-wrap');
            const previewImg = document.getElementById('camera-upload-preview-img');

            // Show image preview immediately before/during scan
            if (previewWrap && previewImg && file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(ev) {
                    previewImg.src = ev.target.result;
                    previewWrap.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }

            if (statusEl) statusEl.textContent = 'Analyzing image for Barcode / QR...';

            const runImageScan = () => {
                const scanner = new Html5Qrcode("camera-reader-viewport");
                scanner.scanFile(file, true)
                    .then(decodedText => {
                        if (statusEl) statusEl.textContent = 'Detected: ' + decodedText;
                        if (navigator.vibrate) navigator.vibrate(100);
                        handleSuccessfulScan(decodedText);
                    })
                    .catch(err => {
                        console.warn('Image barcode scan error:', err);
                        if (statusEl) statusEl.innerHTML = '<span style="color: var(--danger);"><i class="fa-solid fa-circle-exclamation"></i> Could not read code from image. Try holding the code closer to camera or select a sharper photo.</span>';
                    });
            };

            if (globalCameraScanner && globalCameraScannerActive) {
                globalCameraScanner.stop().then(() => {
                    try { globalCameraScanner.clear(); } catch(e) {}
                    globalCameraScannerActive = false;
                    runImageScan();
                }).catch(() => {
                    globalCameraScannerActive = false;
                    runImageScan();
                });
            } else {
                runImageScan();
            }
        };

        window.captureAndScanBarcodeFrame = function() {
            const viewport = document.getElementById('camera-reader-viewport');
            const video = viewport ? viewport.querySelector('video') : null;
            const statusEl = document.getElementById('camera-scanner-status');
            const previewWrap = document.getElementById('camera-upload-preview-wrap');
            const previewImg = document.getElementById('camera-upload-preview-img');

            if (!video || video.readyState < 2) {
                if (statusEl) statusEl.innerHTML = '<span style="color: var(--danger);">Camera stream is not ready yet.</span>';
                return;
            }

            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            if (previewWrap && previewImg) {
                previewImg.src = canvas.toDataURL('image/jpeg', 0.92);
                previewWrap.style.display = 'block';
            }

            if (statusEl) statusEl.textContent = 'Capturing & scanning frame...';

            canvas.toBlob((blob) => {
                if (!blob) return;
                const file = new File([blob], 'captured-barcode.jpg', { type: 'image/jpeg' });
                const doScan = () => {
                    const scanner = new Html5Qrcode("camera-reader-viewport");
                    scanner.scanFile(file, true)
                        .then(decodedText => {
                            if (statusEl) statusEl.textContent = 'Captured & decoded: ' + decodedText;
                            if (navigator.vibrate) navigator.vibrate(100);
                            handleSuccessfulScan(decodedText);
                        })
                        .catch(() => {
                            if (statusEl) statusEl.innerHTML = '<span style="color: var(--danger);"><i class="fa-solid fa-circle-exclamation"></i> No barcode/QR detected in captured frame. Adjust focus/distance and try again.</span>';
                        });
                };

                if (globalCameraScanner && globalCameraScannerActive) {
                    globalCameraScanner.stop().then(() => {
                        try { globalCameraScanner.clear(); } catch(e) {}
                        globalCameraScannerActive = false;
                        doScan();
                    }).catch(() => {
                        globalCameraScannerActive = false;
                        doScan();
                    });
                } else {
                    doScan();
                }
            }, 'image/jpeg', 0.92);
        };

        window.closeCameraScanner = function() {
            if (globalCameraScanner && globalCameraScannerActive) {
                globalCameraScanner.stop().then(() => {
                    try { globalCameraScanner.clear(); } catch(e) {}
                    globalCameraScannerActive = false;
                    closeModal('camera-scanner-modal');
                }).catch(() => {
                    globalCameraScannerActive = false;
                    closeModal('camera-scanner-modal');
                });
            } else {
                closeModal('camera-scanner-modal');
            }
        };
    </script>

    <!-- Global Camera Scanner Modal -->
    <div class="erp-modal-backdrop" id="camera-scanner-modal" style="z-index: 99999;">
        <div class="erp-modal" style="max-width: 480px;">
            <div class="erp-modal-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 class="erp-modal-title"><i class="fa-solid fa-camera" style="color: var(--primary);"></i> Scan Barcode / QR Code</h3>
                <button type="button" class="erp-modal-close" onclick="closeCameraScanner()">&times;</button>
            </div>
            <div class="erp-modal-body" style="text-align: center; padding: 14px;">
                <!-- Camera selection dropdown (if multiple cameras available) -->
                <div style="margin-bottom: 8px;">
                    <select id="camera-source-select" class="form-control-erp" style="display: none; font-size: 0.78rem; padding: 4px 8px; width: auto; max-width: 280px;" onchange="switchCameraSource(this.value)">
                    </select>
                </div>

                <div id="camera-reader-viewport" style="width: 100%; min-height: 240px; background: #0f172a; border-radius: 8px; overflow: hidden; margin: 0 auto; box-shadow: 0 4px 12px rgba(0,0,0,0.15);"></div>
                
                <div id="camera-scanner-status" style="margin-top: 10px; font-weight: 600; font-size: 0.82rem; min-height: 20px;"></div>

                <div style="background: #f1f5f9; border-radius: 6px; padding: 8px 12px; margin-top: 10px; font-size: 0.75rem; color: #475569; text-align: left; line-height: 1.4;">
                    <strong><i class="fa-solid fa-lightbulb" style="color: #eab308;"></i> Scanning Tips:</strong>
                    <ul style="margin: 4px 0 0 16px; padding: 0;">
                        <li><strong>Align QR Code:</strong> QR codes (the square matrix on the tag) scan much faster and easier than line barcodes.</li>
                        <li><strong>Distance:</strong> Hold the tag about <strong>15–25 cm (6–10 inches)</strong> away from the camera lens so it stays sharp and in focus.</li>
                        <li><strong>Glare:</strong> If scanning from another phone screen, lower the screen brightness slightly to reduce reflection.</li>
                    </ul>
                </div>

                <!-- Upload photo alternative -->
                <div style="margin-top: 12px; padding-top: 10px; border-top: 1px dashed #cbd5e1; display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap;">
                    <span style="font-size: 0.78rem; color: var(--text-muted);">Have a photo?</span>
                    <label class="btn-erp btn-erp-secondary btn-erp-sm" style="cursor: pointer; margin: 0;">
                        <i class="fa-solid fa-image"></i> Upload Photo / Image
                        <input type="file" id="camera-upload-photo-input" accept="image/*" style="display: none;" onchange="scanUploadedBarcodeImage(this)">
                    </label>
                </div>
                <div id="camera-upload-preview-wrap" style="display: none; margin-top: 10px; text-align: center;">
                    <div style="font-size: 0.72rem; color: var(--text-muted); margin-bottom: 4px;">Photo Preview</div>
                    <img id="camera-upload-preview-img" src="" alt="Uploaded preview" style="max-width: 100%; max-height: 150px; border-radius: 6px; border: 1px solid #cbd5e1; object-fit: contain; background: #f8fafc;">
                </div>
            </div>
            <div class="erp-modal-footer" style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn-erp btn-erp-secondary" onclick="closeCameraScanner()">Cancel</button>
                <button type="button" class="btn-erp btn-erp-primary" id="camera-capture-scan-btn" onclick="captureAndScanBarcodeFrame()">
                    <i class="fa-solid fa-camera"></i> Capture
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation Drawer Handler -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
            const sidebar = document.getElementById('erpSidebar') || document.querySelector('.erp-sidebar');

            function toggleSidebar() {
                if (!sidebar) return;
                const isShowing = sidebar.classList.toggle('show');
                if (sidebarOverlay) sidebarOverlay.classList.toggle('active', isShowing);
                document.body.style.overflow = isShowing ? 'hidden' : '';
            }

            function closeSidebar() {
                if (!sidebar) return;
                sidebar.classList.remove('show');
                if (sidebarOverlay) sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }

            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', toggleSidebar);
            }
            if (sidebarCloseBtn) {
                sidebarCloseBtn.addEventListener('click', closeSidebar);
            }
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeSidebar);
            }

            // Auto-close when clicking any nav item on smaller screens
            document.querySelectorAll('.erp-sidebar .nav-item').forEach(item => {
                item.addEventListener('click', function() {
                    if (window.innerWidth <= 1024) {
                        closeSidebar();
                    }
                });
            });

            // Auto-close on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
                    closeSidebar();
                }
            });
        });
    </script>

    @include('partials.rewinding-change-password')
    @include('partials.photo-capture-modal')

    <!-- Global Loading Indicator -->
    <div id="erp-global-loader" class="erp-global-loader" aria-hidden="true">
        <div class="erp-global-loader-box">
            <div class="erp-spinner"></div>
            <span id="erp-global-loader-text">Processing, please wait...</span>
        </div>
    </div>

    <script>
        (function () {
            const loaderEl = document.getElementById('erp-global-loader');
            const loaderTextEl = document.getElementById('erp-global-loader-text');
            let activeFetchCount = 0;

            window.showGlobalLoader = function (text) {
                if (!loaderEl) return;
                if (loaderTextEl) {
                    loaderTextEl.textContent = text || 'Processing, please wait...';
                }
                loaderEl.classList.add('active');
            };

            window.hideGlobalLoader = function () {
                if (!loaderEl) return;
                loaderEl.classList.remove('active');
            };

            // Hide loader if page is restored from bfcache
            window.addEventListener('pageshow', function () {
                activeFetchCount = 0;
                window.hideGlobalLoader();
            });

            // Clear all localStorage and sessionStorage data on logout
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (form && form.tagName === 'FORM' && (form.getAttribute('action') || '').includes('logout')) {
                    try { localStorage.clear(); } catch (err) {}
                    try { sessionStorage.clear(); } catch (err) {}
                    if (window.ERP_AUTH) window.ERP_AUTH.token = null;
                }
            });

            // Show loader on mutating form submissions (POST, PUT, PATCH, DELETE)
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;
                if (form.dataset.noLoader === '1' || e.defaultPrevented) return;
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method === 'GET') return;
                if (form.target === '_blank') return;

                window.showGlobalLoader(form.dataset.loaderText || 'Saving, please wait...');
                // Safety fallback in case navigation is aborted
                setTimeout(() => {
                    if (activeFetchCount === 0) window.hideGlobalLoader();
                }, 15000);
            });

            // Wrap window.fetch to show loader on mutating requests (POST, PUT, PATCH, DELETE)
            const origFetch = window.fetch;
            if (typeof origFetch === 'function') {
                window.fetch = function (input, init) {
                    const method = ((init && init.method) || 'GET').toUpperCase();
                    const skip = init && init.skipLoader;
                    const shouldShow = !skip && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
                    if (shouldShow) {
                        activeFetchCount++;
                        const label = method === 'DELETE' ? 'Deleting, please wait...' : 'Processing, please wait...';
                        window.showGlobalLoader(label);
                    }
                    return origFetch.apply(this, arguments).finally(() => {
                        if (shouldShow) {
                            activeFetchCount = Math.max(0, activeFetchCount - 1);
                            if (activeFetchCount === 0) {
                                window.hideGlobalLoader();
                            }
                        }
                    });
                };
            }

            // Ensure consistent Reset and Cancel buttons across mutating forms
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('form').forEach(function (form) {
                    const method = (form.getAttribute('method') || 'GET').toUpperCase();
                    if (method === 'GET') return;
                    if (form.dataset.noFormActions === '1') return;
                    if (form.closest('.erp-table') || form.closest('table')) return;
                    const styleAttr = (form.getAttribute('style') || '').replace(/\s+/g, '');
                    if (styleAttr.includes('display:inline')) return;
                    if ((form.getAttribute('action') || '').includes('logout')) return;

                    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
                    if (!submitBtn) return;

                    const footerOrRow = submitBtn.parentElement;
                    if (!footerOrRow) return;

                    // Add Reset button if missing
                    if (!form.querySelector('button[type="reset"], input[type="reset"]')) {
                        const resetBtn = document.createElement('button');
                        resetBtn.type = 'reset';
                        resetBtn.className = 'btn-erp btn-erp-secondary';
                        resetBtn.innerHTML = '<i class="fa-solid fa-rotate-left"></i> Reset';
                        footerOrRow.insertBefore(resetBtn, submitBtn);
                    }

                    // Add Cancel button if missing
                    const hasCancel = Array.from(form.querySelectorAll('button, a')).some(el => {
                        const txt = (el.textContent || '').trim().toLowerCase();
                        return txt === 'cancel' || txt === 'close' || txt === 'back' || (el.getAttribute('onclick') || '').includes('closeModal');
                    });

                    if (!hasCancel) {
                        const modal = form.closest('.erp-modal-backdrop, [id$="Modal"]');
                        const cancelBtn = document.createElement('button');
                        cancelBtn.type = 'button';
                        cancelBtn.className = 'btn-erp btn-erp-secondary';
                        cancelBtn.textContent = 'Cancel';
                        cancelBtn.addEventListener('click', function () {
                            if (modal) {
                                if (modal.classList.contains('erp-modal-backdrop') && typeof window.closeModal === 'function' && modal.id) {
                                    window.closeModal(modal.id);
                                } else {
                                    modal.style.display = 'none';
                                }
                            } else {
                                window.history.back();
                            }
                        });
                        footerOrRow.insertBefore(cancelBtn, submitBtn);
                    }
                });
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
