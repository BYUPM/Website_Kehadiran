(function () {
    'use strict';

    const body = document.body;
    const baseUrl = body.dataset.baseUrl || '/';
    const csrfToken = body.dataset.csrf || '';
    const activeRole = body.dataset.activeRole || '';

    window.APP_CTX = {
        baseUrl: baseUrl.replace(/\\+/g, '/').replace(/\/+$/, '') + '/',
        csrfToken,
        activeRole
    };

    window.apiUrl = function (path) {
        const clean = path.replace(/^\/+/, '');
        const base = window.APP_CTX.baseUrl.replace(/\/+$/, '');
        return (base === '' ? '' : base) + '/' + clean;
    };

    window.parseJsonResponse = async function (res) {
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            const snippet = text.replace(/<[^>]+>/g, ' ').trim().slice(0, 140);
            throw new Error(`Respon server tidak valid (HTTP ${res.status}): ${snippet || 'Kosong'}`);
        }
    };

    window.escapeHtml = function (str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    };

    window.showToast = function (message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const colors = {
            success: 'bg-emerald-600 text-white shadow-emerald-600/25',
            error: 'bg-rose-600 text-white shadow-rose-600/25',
            info: 'bg-slate-900 text-white shadow-slate-900/25'
        };

        const toast = document.createElement('div');
        toast.className = `pointer-events-auto rounded-2xl px-4 py-3 text-xs font-bold shadow-xl flex items-center justify-between gap-3 transition transform ${colors[type] || colors.info}`;
        toast.innerHTML = `<span>${window.escapeHtml(message)}</span>`;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-6px)';
            setTimeout(() => toast.remove(), 220);
        }, 3600);
    };

    window.activateTab = function (tabId) {
        const panels = document.querySelectorAll('[data-tab-panel]');
        let found = false;
        panels.forEach((p) => {
            const match = p.dataset.tabPanel === tabId;
            p.classList.toggle('hidden', !match);
            if (match) found = true;
        });

        if (!found && panels.length > 0) {
            tabId = panels[0].dataset.tabPanel;
            panels[0].classList.remove('hidden');
        }

        // Update desktop sidebar buttons
        document.querySelectorAll('.app-nav-btn').forEach((btn) => {
            const active = btn.dataset.navTarget === tabId;
            btn.classList.toggle('bg-blue-600', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('shadow-md', active);
            btn.classList.toggle('shadow-blue-600/20', active);
            btn.classList.toggle('text-slate-600', !active);
            btn.classList.toggle('hover:bg-slate-100', !active);
        });

        // Update mobile bottom navigation buttons
        document.querySelectorAll('.app-bottom-btn').forEach((btn) => {
            const active = btn.dataset.navTarget === tabId;
            btn.classList.toggle('text-blue-600', active);
            btn.classList.toggle('text-slate-400', !active);
            const iconWrap = btn.querySelector('div');
            if (iconWrap) {
                iconWrap.classList.toggle('bg-blue-50', active);
            }
        });

        sessionStorage.setItem('pkl_tab_' + activeRole, tabId);

        if (tabId === 'audit' && typeof window.refreshAuditLogs === 'function') {
            window.refreshAuditLogs();
        }
        if ((tabId === 'absen' || tabId === 'sesi') && typeof window.autoTriggerGeoOnTab === 'function') {
            window.autoTriggerGeoOnTab(tabId);
        }
    };

    window.switchUserRole = async function (targetRole) {
        if (!targetRole || targetRole === activeRole) return;
        try {
            const res = await fetch(window.apiUrl('api/switch_role.php'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ role: targetRole, csrf_token: csrfToken })
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                window.showToast(json.message || 'Gagal berpindah role.', 'error');
                return;
            }
            window.showToast(json.message || 'Role berhasil diubah.', 'success');
            sessionStorage.removeItem('pkl_tab_' + targetRole);
            setTimeout(() => window.location.reload(), 350);
        } catch (err) {
            window.showToast('Koneksi gagal saat berpindah role.', 'error');
        }
    };

    window.openImageModal = function (src, title = 'Pratinjau Foto Bukti', sub = '', lat = '', lng = '') {
        const modal = document.getElementById('imagePreviewModal');
        if (!modal) return;

        document.getElementById('modalImageSrc').src = src;
        document.getElementById('modalImageTitle').textContent = title;
        document.getElementById('modalImageSub').textContent = sub;

        const meta = document.getElementById('modalImageMeta');
        const mapLink = document.getElementById('modalImageMapLink');

        if (lat && lng && !Number.isNaN(Number(lat)) && !Number.isNaN(Number(lng))) {
            meta.textContent = `GPS: ${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`;
            mapLink.href = `https://www.google.com/maps?q=${encodeURIComponent(lat + ',' + lng)}`;
            mapLink.classList.remove('hidden');
        } else {
            meta.textContent = 'Foto tersimpan aman di server';
            mapLink.classList.add('hidden');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeImageModal = function () {
        const modal = document.getElementById('imagePreviewModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.getElementById('modalImageSrc').src = '';
    };

    window.detectGeoLocation = function (latId, lngId, labelId) {
        const latEl = document.getElementById(latId);
        const lngEl = document.getElementById(lngId);
        const lblEl = document.getElementById(labelId);
        if (!lblEl) return;

        if (!('geolocation' in navigator)) {
            lblEl.textContent = 'Browser tidak mendukung Geolocation.';
            return;
        }

        lblEl.textContent = 'Mendeteksi titik GPS perangkat...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude.toFixed(7);
                const lng = pos.coords.longitude.toFixed(7);
                if (latEl) latEl.value = lat;
                if (lngEl) lngEl.value = lng;
                lblEl.textContent = `Terdeteksi: ${lat}, ${lng} (±${Math.round(pos.coords.accuracy)}m)`;
            },
            (err) => {
                lblEl.textContent = 'Lokasi tidak tersedia (' + err.message + '). Absensi tetap bisa dikirim.';
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
        );
    };

    window.openLoginModal = function (prefillUser = '', prefillPass = '') {
        const modal = document.getElementById('loginModal');
        if (!modal) {
            window.location.href = window.apiUrl('login.php');
            return;
        }
        const errBox = document.getElementById('modalLoginError');
        if (errBox) {
            errBox.textContent = '';
            errBox.classList.add('hidden');
        }
        if (prefillUser) document.getElementById('modalUsername').value = prefillUser;
        if (prefillPass) document.getElementById('modalPassword').value = prefillPass;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeLoginModal = function () {
        const modal = document.getElementById('loginModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    window.fillModalDemo = function (user, pass) {
        const uEl = document.getElementById('modalUsername');
        const pEl = document.getElementById('modalPassword');
        if (uEl) uEl.value = user;
        if (pEl) pEl.value = pass;
    };

    function updateClock() {
        const el = document.getElementById('liveClock');
        if (!el) return;
        const now = new Date();
        el.textContent = now.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        }) + ' WIB';
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateClock();
        setInterval(updateClock, 1000);

        document.querySelectorAll('[data-nav-target]').forEach((btn) => {
            btn.addEventListener('click', () => window.activateTab(btn.dataset.navTarget));
        });

        const savedTab = sessionStorage.getItem('pkl_tab_' + activeRole);
        if (savedTab) {
            window.activateTab(savedTab);
        }

        const guestLoginForm = document.getElementById('guestLoginForm');
        if (guestLoginForm) {
            guestLoginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const errBox = document.getElementById('modalLoginError');
                const btn = document.getElementById('btnGuestLoginSubmit');
                if (errBox) errBox.classList.add('hidden');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Memproses login...';
                }

                try {
                    const fd = new FormData(guestLoginForm);
                    const res = await fetch(window.apiUrl('api/login.php'), {
                        method: 'POST',
                        body: fd
                    });
                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        if (errBox) {
                            errBox.textContent = json.message || 'Login gagal.';
                            errBox.classList.remove('hidden');
                        }
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = 'Masuk Sekarang';
                        }
                        return;
                    }
                    window.showToast(json.message || 'Login berhasil!', 'success');
                    sessionStorage.removeItem('pkl_tab_guest');
                    setTimeout(() => window.location.reload(), 400);
                } catch (err) {
                    if (errBox) {
                        errBox.textContent = 'Gagal menghubungi server.';
                        errBox.classList.remove('hidden');
                    }
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Masuk Sekarang';
                    }
                }
            });
        }
    });
})();
