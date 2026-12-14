(function () {
    'use strict';

    class WebRtcCameraController {
        constructor(opts) {
            this.video = document.getElementById(opts.videoId);
            this.preview = document.getElementById(opts.previewId);
            this.placeholder = document.getElementById(opts.placeholderId);
            this.btnStart = document.getElementById(opts.btnStartId);
            this.btnSwitch = document.getElementById(opts.btnSwitchId);
            this.btnCapture = document.getElementById(opts.btnCaptureId);
            this.btnRetake = document.getElementById(opts.btnRetakeId);

            this.facingMode = opts.facingMode || 'user';
            this.stream = null;
            this.capturedBlob = null;

            if (this.video && this.btnStart) {
                this.bindEvents();
            }
        }

        bindEvents() {
            this.btnStart.addEventListener('click', () => this.startCamera());
            if (this.btnSwitch) {
                this.btnSwitch.addEventListener('click', () => {
                    this.facingMode = this.facingMode === 'user' ? 'environment' : 'user';
                    this.startCamera();
                });
            }
            if (this.btnCapture) {
                this.btnCapture.addEventListener('click', () => this.capturePhoto());
            }
            if (this.btnRetake) {
                this.btnRetake.addEventListener('click', () => this.retake());
            }
        }

        async startCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                window.showToast('Browser tidak mendukung kamera WebRTC. Gunakan Chrome/Edge/Safari modern.', 'error');
                return;
            }

            this.stopCamera();
            this.capturedBlob = null;

            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: this.facingMode },
                        width: { ideal: 1280 },
                        height: { ideal: 960 }
                    },
                    audio: false
                });

                this.video.srcObject = this.stream;
                this.video.classList.remove('hidden');
                if (this.preview) this.preview.classList.add('hidden');
                if (this.placeholder) this.placeholder.classList.add('hidden');

                this.btnStart.classList.add('hidden');
                if (this.btnSwitch) this.btnSwitch.classList.remove('hidden');
                if (this.btnCapture) this.btnCapture.classList.remove('hidden');
                if (this.btnRetake) this.btnRetake.classList.add('hidden');
            } catch (err) {
                window.showToast('Izin kamera ditolak atau perangkat kamera tidak ditemukan: ' + err.message, 'error');
            }
        }

        capturePhoto() {
            if (!this.video || !this.stream) {
                window.showToast('Aktifkan kamera terlebih dahulu.', 'error');
                return;
            }

            const width = this.video.videoWidth || 720;
            const height = this.video.videoHeight || 540;
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;

            const ctx = canvas.getContext('2d');
            if (this.facingMode === 'user') {
                ctx.translate(width, 0);
                ctx.scale(-1, 1);
            }
            ctx.drawImage(this.video, 0, 0, width, height);

            canvas.toBlob((blob) => {
                if (!blob) {
                    window.showToast('Gagal menangkap gambar dari kamera.', 'error');
                    return;
                }
                this.capturedBlob = blob;
                if (this.preview) {
                    this.preview.src = URL.createObjectURL(blob);
                    this.preview.classList.remove('hidden');
                }
                this.video.classList.add('hidden');
                if (this.btnCapture) this.btnCapture.classList.add('hidden');
                if (this.btnSwitch) this.btnSwitch.classList.add('hidden');
                if (this.btnRetake) this.btnRetake.classList.remove('hidden');

                this.stopCamera();
                window.showToast('Foto selfie berhasil diambil!', 'info');
            }, 'image/jpeg', 0.88);
        }

        retake() {
            this.capturedBlob = null;
            this.startCamera();
        }

        stopCamera() {
            if (this.stream) {
                this.stream.getTracks().forEach((t) => t.stop());
                this.stream = null;
            }
        }

        getCapturedBlob() {
            return this.capturedBlob;
        }
    }

    window.WebRtcCameraController = WebRtcCameraController;
})();
