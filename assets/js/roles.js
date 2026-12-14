(function () {
    'use strict';

    let studentCamera = null;
    let guruCamera = null;
    let guestCamera = null;
    let auditSubTab = 'auth';
    let auditTimer = null;

    window.autoTriggerGeoOnTab = function (tabId) {
        if (tabId === 'absen' && document.getElementById('attGeoText')) {
            window.detectGeoLocation('attLat', 'attLng', 'attGeoText');
        }
        if (tabId === 'sesi' && document.getElementById('guruGeoText')) {
            window.detectGeoLocation('guruLat', 'guruLng', 'guruGeoText');
        }
    };

    function bindImageInputPreview(inputId, previewId) {
        const input = document.getElementById(inputId);
        const img = document.getElementById(previewId);
        if (!input || !img) return;
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) {
                img.classList.add('hidden');
                return;
            }
            img.src = URL.createObjectURL(file);
            img.classList.remove('hidden');
        });
    }

    function initMuridHandlers() {
        if (document.getElementById('studentVideo')) {
            studentCamera = new window.WebRtcCameraController({
                videoId: 'studentVideo',
                previewId: 'studentPhotoPreview',
                placeholderId: 'studentCamPlaceholder',
                btnStartId: 'btnStartStudentCam',
                btnSwitchId: 'btnSwitchStudentCam',
                btnCaptureId: 'btnCaptureStudentCam',
                btnRetakeId: 'btnRetakeStudentCam',
                facingMode: 'user'
            });
        }

        const fallbackFileInput = document.getElementById('studentFallbackFile');
        if (fallbackFileInput) {
            fallbackFileInput.addEventListener('change', () => {
                const file = fallbackFileInput.files && fallbackFileInput.files[0];
                const preview = document.getElementById('studentPhotoPreview');
                const video = document.getElementById('studentVideo');
                const placeholder = document.getElementById('studentCamPlaceholder');
                if (!file || !preview) return;
                if (studentCamera) studentCamera.stopCamera();
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
                if (video) video.classList.add('hidden');
                if (placeholder) placeholder.classList.add('hidden');
            });
        }

        const attForm = document.getElementById('muridAttendanceForm');
        if (attForm) {
            attForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const blob = studentCamera ? studentCamera.getCapturedBlob() : null;
                const fallbackFile = fallbackFileInput && fallbackFileInput.files ? fallbackFileInput.files[0] : null;
                if (!blob && !fallbackFile) {
                    window.showToast('Ambil foto selfie lewat kamera atau pilih file foto terlebih dahulu!', 'error');
                    return;
                }

                const btn = document.getElementById('btnSubmitAttendance');
                const origLabel = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Mengunggah foto & lokasi...';

                const fd = new FormData(attForm);
                if (blob) {
                    fd.append('photo', blob, 'selfie_absen.jpg');
                } else if (fallbackFile) {
                    fd.append('photo', fallbackFile, fallbackFile.name);
                }

                try {
                    const res = await fetch(window.apiUrl('api/attendance.php'), {
                        method: 'POST',
                        body: fd
                    });
                    const json = await window.parseJsonResponse(res);
                    if (!res.ok || !json.success) {
                        window.showToast(json.message || 'Absensi gagal dikirim.', 'error');
                        btn.disabled = false;
                        btn.textContent = origLabel;
                        return;
                    }
                    window.showToast(json.message, 'success');
                    setTimeout(() => window.location.reload(), 700);
                } catch (err) {
                    window.showToast(err.message || 'Terjadi kesalahan saat mengirim absensi.', 'error');
                    btn.disabled = false;
                    btn.textContent = origLabel;
                }
            });
        }

        bindImageInputPreview('leaveAttachmentInput', 'leavePreviewImg');

        const leaveForm = document.getElementById('leaveRequestForm');
        if (leaveForm) {
            leaveForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(leaveForm);
                try {
                    const res = await fetch(window.apiUrl('api/leave.php'), {
                        method: 'POST',
                        body: fd
                    });
                    const json = await window.parseJsonResponse(res);
                    if (!res.ok || !json.success) {
                        window.showToast(json.message || 'Gagal mengajukan izin.', 'error');
                        return;
                    }
                    window.showToast(json.message, 'success');
                    setTimeout(() => window.location.reload(), 700);
                } catch (err) {
                    window.showToast(err.message || 'Gagal menghubungi server.', 'error');
                }
            });
        }
    }

    function initGuruHandlers() {
        if (document.getElementById('guruVideo')) {
            guruCamera = new window.WebRtcCameraController({
                videoId: 'guruVideo',
                previewId: 'guruPhotoPreview',
                placeholderId: 'guruCamPlaceholder',
                btnStartId: 'btnStartGuruCam',
                btnSwitchId: 'btnSwitchGuruCam',
                btnCaptureId: 'btnCaptureGuruCam',
                btnRetakeId: 'btnRetakeGuruCam',
                facingMode: 'user'
            });
        }

        bindImageInputPreview('classDocInput', 'classDocPreview');

        const sessForm = document.getElementById('teacherSessionForm');
        if (sessForm) {
            sessForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const blob = guruCamera ? guruCamera.getCapturedBlob() : null;
                const docFile = document.getElementById('classDocInput')?.files?.[0] || null;

                if (!blob && !docFile) {
                    window.showToast('Ambil selfie mengajar lewat kamera atau unggah foto kondisi kelas.', 'error');
                    return;
                }

                const fd = new FormData(sessForm);
                if (blob) {
                    fd.append('teacher_selfie', blob, 'guru_selfie.jpg');
                }

                try {
                    const res = await fetch(window.apiUrl('api/teacher_session.php'), {
                        method: 'POST',
                        body: fd
                    });
                    const json = await window.parseJsonResponse(res);
                    if (!res.ok || !json.success) {
                        window.showToast(json.message || 'Gagal membuka sesi.', 'error');
                        return;
                    }
                    window.showToast(json.message, 'success');
                    setTimeout(() => window.location.reload(), 700);
                } catch (err) {
                    window.showToast(err.message || 'Kesalahan koneksi server.', 'error');
                }
            });
        }
    }

    window.closeTeacherSession = async function (sessionId) {
        if (!confirm('Tutup sesi absensi kelas ini?')) return;
        const fd = new FormData();
        fd.append('csrf_token', window.APP_CTX.csrfToken);
        fd.append('action', 'close');
        fd.append('session_id', String(sessionId));

        const res = await fetch(window.apiUrl('api/teacher_session.php'), { method: 'POST', body: fd });
        const json = await res.json();
        if (json.success) {
            window.showToast(json.message, 'success');
            setTimeout(() => window.location.reload(), 500);
        } else {
            window.showToast(json.message || 'Gagal menutup sesi.', 'error');
        }
    };

    window.reviewLeave = async function (leaveId, decision) {
        const label = decision === 'approved' ? 'menyetujui' : 'menolak';
        const note = prompt('Masukkan catatan verifikasi (opsional) untuk ' + label + ' izin ini:', '');
        if (note === null) return;

        const res = await fetch(window.apiUrl('api/leave_review.php'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.APP_CTX.csrfToken
            },
            body: JSON.stringify({
                leave_id: leaveId,
                decision,
                review_note: note,
                csrf_token: window.APP_CTX.csrfToken
            })
        });
        const json = await res.json();
        if (json.success) {
            window.showToast(json.message, 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            window.showToast(json.message || 'Gagal memproses verifikasi.', 'error');
        }
    };

    window.switchAuditSubTab = function (tab) {
        auditSubTab = tab;
        const pAuth = document.getElementById('auditPanelAuth');
        const pAct = document.getElementById('auditPanelActivity');
        const bAuth = document.getElementById('btnAuditTabAuth');
        const bAct = document.getElementById('btnAuditTabActivity');
        if (!pAuth || !pAct) return;

        const isAuth = tab === 'auth';
        pAuth.classList.toggle('hidden', !isAuth);
        pAct.classList.toggle('hidden', isAuth);

        bAuth.classList.toggle('bg-white', isAuth);
        bAuth.classList.toggle('text-indigo-600', isAuth);
        bAuth.classList.toggle('shadow-sm', isAuth);
        bAuth.classList.toggle('text-slate-600', !isAuth);

        bAct.classList.toggle('bg-white', !isAuth);
        bAct.classList.toggle('text-indigo-600', !isAuth);
        bAct.classList.toggle('shadow-sm', !isAuth);
        bAct.classList.toggle('text-slate-600', isAuth);

        window.refreshAuditLogs();
    };

    window.refreshAuditLogs = async function () {
        if (window.APP_CTX.activeRole !== 'admin') return;
        const esc = window.escapeHtml;

        if (auditSubTab === 'auth') {
            const evt = document.getElementById('filterAuthEvent')?.value || '';
            const q = document.getElementById('searchAuthLog')?.value || '';
            const tbody = document.getElementById('auditAuthTableBody');
            if (!tbody) return;

            try {
                const url = window.apiUrl(`api/audit_logs.php?scope=admin_auth&event_type=${encodeURIComponent(evt)}&q=${encodeURIComponent(q)}`);
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) return;

                if (json.rows.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-400">Tidak ada log sesi ditemukan.</td></tr>';
                    return;
                }

                tbody.innerHTML = json.rows.map((r) => {
                    const badgeMap = {
                        login_success: 'bg-emerald-100 text-emerald-700',
                        login_failed: 'bg-rose-100 text-rose-700',
                        logout: 'bg-slate-200 text-slate-700',
                        role_switch: 'bg-indigo-100 text-indigo-700'
                    };
                    const roleText = r.event_type === 'role_switch'
                        ? `<span class="font-bold text-indigo-700">${esc(r.role_before)} &rarr; ${esc(r.role_after)}</span>`
                        : `<span class="uppercase font-semibold text-slate-700">${esc(r.role_after || r.role_before || '-')}</span>`;

                    return `
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 pr-3 whitespace-nowrap font-mono text-[11px] text-slate-600">${esc(r.created_at)}</td>
                            <td class="py-2.5 pr-3">
                                <div class="font-bold text-slate-900">${esc(r.full_name || 'Tidak Terdaftar')}</div>
                                <div class="text-[10px] text-slate-400">@${esc(r.username_attempted)}</div>
                            </td>
                            <td class="py-2.5 pr-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${badgeMap[r.event_type] || 'bg-slate-100'}">${esc(r.event_type)}</span>
                            </td>
                            <td class="py-2.5 pr-3 whitespace-nowrap">${roleText}</td>
                            <td class="py-2.5 pr-3 font-mono text-[11px] text-slate-600">${esc(r.ip_address)}</td>
                            <td class="py-2.5">
                                <div class="font-semibold text-slate-800">${esc(r.device_summary)}</div>
                                <div class="text-[10px] text-slate-400 max-w-xs truncate" title="${esc(r.user_agent)}">${esc(r.user_agent)}</div>
                            </td>
                        </tr>
                    `;
                }).join('');
            } catch (e) { /* silent poll retry */ }
        } else {
            const act = document.getElementById('filterActivityAction')?.value || '';
            const q = document.getElementById('searchActivityLog')?.value || '';
            const tbody = document.getElementById('auditActivityTableBody');
            if (!tbody) return;

            try {
                const url = window.apiUrl(`api/audit_logs.php?scope=admin_activity&action_type=${encodeURIComponent(act)}&q=${encodeURIComponent(q)}`);
                const res = await fetch(url);
                const json = await res.json();
                if (!json.success) return;

                if (json.rows.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada log aktivitas ditemukan.</td></tr>';
                    return;
                }

                tbody.innerHTML = json.rows.map((r) => {
                    const actColors = {
                        CREATE: 'bg-emerald-100 text-emerald-700',
                        UPDATE: 'bg-blue-100 text-blue-700',
                        DELETE: 'bg-rose-100 text-rose-700',
                        UPLOAD_FOTO: 'bg-amber-100 text-amber-700'
                    };
                    return `
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 pr-3 whitespace-nowrap font-mono text-[11px] text-slate-600">${esc(r.created_at)}</td>
                            <td class="py-2.5 pr-3">
                                <div class="font-bold text-slate-900">${esc(r.full_name || 'Sistem')}</div>
                                <span class="text-[10px] uppercase font-bold text-indigo-600">${esc(r.active_role)}</span>
                            </td>
                            <td class="py-2.5 pr-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${actColors[r.action_type] || 'bg-slate-100'}">${esc(r.action_type)}</span>
                            </td>
                            <td class="py-2.5 pr-3 font-semibold text-slate-700">${esc(r.module)}</td>
                            <td class="py-2.5 pr-3 text-slate-700">${esc(r.description)}</td>
                            <td class="py-2.5 font-mono text-[11px] text-slate-500">${esc(r.ip_address)}</td>
                        </tr>
                    `;
                }).join('');
            } catch (e) { /* silent poll retry */ }
        }
    };

    function initAdminHandlers() {
        const userForm = document.getElementById('adminCreateUserForm');
        if (userForm) {
            userForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(userForm);
                const res = await fetch(window.apiUrl('api/admin_users.php'), { method: 'POST', body: fd });
                const json = await res.json();
                if (json.success) {
                    window.showToast(json.message, 'success');
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    window.showToast(json.message || 'Gagal menambah pengguna.', 'error');
                }
            });
        }

        const editRoleForm = document.getElementById('adminEditRoleForm');
        if (editRoleForm) {
            editRoleForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(editRoleForm);
                const res = await fetch(window.apiUrl('api/admin_users.php'), { method: 'POST', body: fd });
                const json = await res.json();
                if (json.success) {
                    window.showToast(json.message, 'success');
                    setTimeout(() => window.location.reload(), 550);
                } else {
                    window.showToast(json.message || 'Gagal memperbarui role.', 'error');
                }
            });
        }

        const classForm = document.getElementById('adminCreateClassForm');
        if (classForm) {
            classForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const fd = new FormData(classForm);
                const res = await fetch(window.apiUrl('api/admin_classes.php'), { method: 'POST', body: fd });
                const json = await res.json();
                if (json.success) {
                    window.showToast(json.message, 'success');
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    window.showToast(json.message || 'Gagal menambah kelas.', 'error');
                }
            });
        }

        if (window.APP_CTX.activeRole === 'admin') {
            auditTimer = setInterval(() => {
                const auditPanel = document.querySelector('[data-tab-panel="audit"]');
                if (auditPanel && !auditPanel.classList.contains('hidden')) {
                    window.refreshAuditLogs();
                }
            }, 5000);
        }
    }

    window.openEditRoleModal = function (userId, fullName, rolesCsv, isActive) {
        const modal = document.getElementById('editRoleModal');
        if (!modal) return;
        document.getElementById('editRoleUserId').value = String(userId);
        document.getElementById('editRoleUserName').textContent = fullName;
        document.getElementById('editRoleIsActive').value = String(isActive ? 1 : 0);

        const owned = rolesCsv.split(',').map((s) => s.trim());
        document.querySelectorAll('.edit-role-cb').forEach((cb) => {
            cb.checked = owned.includes(cb.value);
        });

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.closeEditRoleModal = function () {
        const modal = document.getElementById('editRoleModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    window.deleteAdminUser = async function (userId) {
        if (!confirm('Yakin ingin menghapus pengguna ini? Aksi akan tercatat di Super Audit Log.')) return;
        const res = await fetch(window.apiUrl('api/admin_users.php'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.APP_CTX.csrfToken },
            body: JSON.stringify({ action: 'delete', user_id: userId, csrf_token: window.APP_CTX.csrfToken })
        });
        const json = await res.json();
        if (json.success) {
            window.showToast(json.message, 'success');
            setTimeout(() => window.location.reload(), 500);
        } else {
            window.showToast(json.message || 'Gagal menghapus pengguna.', 'error');
        }
    };

    window.deleteAdminClass = async function (classId) {
        if (!confirm('Yakin ingin menghapus kelas ini?')) return;
        const res = await fetch(window.apiUrl('api/admin_classes.php'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.APP_CTX.csrfToken },
            body: JSON.stringify({ action: 'delete', class_id: classId, csrf_token: window.APP_CTX.csrfToken })
        });
        const json = await res.json();
        if (json.success) {
            window.showToast(json.message, 'success');
            setTimeout(() => window.location.reload(), 500);
        } else {
            window.showToast(json.message || 'Gagal menghapus kelas.', 'error');
        }
    };

    function initGuestHandlers() {
        if (document.getElementById('guestVideo')) {
            guestCamera = new window.WebRtcCameraController({
                videoId: 'guestVideo',
                previewId: 'guestPhotoPreview',
                placeholderId: 'guestCamPlaceholder',
                btnStartId: 'btnStartGuestCam',
                btnSwitchId: 'btnSwitchGuestCam',
                btnCaptureId: 'btnCaptureGuestCam',
                btnRetakeId: 'btnRetakeGuestCam',
                facingMode: 'user'
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initGuestHandlers();
        initMuridHandlers();
        initGuruHandlers();
        initAdminHandlers();
    });

    window.addEventListener('beforeunload', () => {
        if (guestCamera) guestCamera.stopCamera();
        if (studentCamera) studentCamera.stopCamera();
        if (guruCamera) guruCamera.stopCamera();
        if (auditTimer) clearInterval(auditTimer);
    });
})();
