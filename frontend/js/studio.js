let studioMediaList = [];

// Route guard khusus role creator
(function enforceCreatorRouteGuard() {
    const { token, role } = getAuthSession();

    if (!token) {
        sessionStorage.setItem(
            'authNotice',
            'Silakan login terlebih dahulu menggunakan akun creator untuk mengakses Creator Studio.'
        );
        sessionStorage.setItem('authNoticeType', 'warning');
        window.location.href = 'login.html';
        return;
    }

    if (role !== 'creator') {
        sessionStorage.setItem(
            'authNotice',
            'Akses ditolak: Halaman Creator Studio hanya diperuntukkan bagi pengguna dengan role creator.'
        );
        sessionStorage.setItem('authNoticeType', 'danger');
        window.location.href = 'login.html';
    }
})();

document.addEventListener('DOMContentLoaded', () => {
    const { token, role, userName, userEmail } = getAuthSession();
    if (!token || role !== 'creator') {
        return;
    }

    const displayName = userName || 'Creator';
    document.querySelector('#studio-user-name').textContent = displayName;
    document.querySelector('#studio-user-role').textContent = role;

    const dropdownName = document.querySelector('#studio-dropdown-name');
    if (dropdownName) dropdownName.textContent = displayName;

    const avatarEl = document.querySelector('#studio-user-avatar');
    if (avatarEl) avatarEl.textContent = displayName.charAt(0).toUpperCase();

    const emailEl = document.querySelector('#studio-user-email');
    if (emailEl) emailEl.textContent = userEmail || '';

    bindStudioEvents();
    loadStudioMedia();
});

function bindStudioEvents() {
    const form = document.querySelector('#media-form');
    const fileInput = document.querySelector('#thumbnail');

    form.addEventListener('submit', handleMediaSubmit);

    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];
        const previewBox = document.querySelector('#thumbnail-preview-box');
        const previewImg = document.querySelector('#thumbnail-preview-img');
        const previewText = document.querySelector('#thumbnail-preview-text');

        if (!file) {
            previewBox.classList.add('hidden');
            return;
        }

        if (file.type.startsWith('image/')) {
            previewImg.src = URL.createObjectURL(file);
            previewText.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
            previewBox.classList.remove('hidden');
        } else {
            previewBox.classList.add('hidden');
        }
    });

    document.querySelector('#cancel-edit-btn').addEventListener('click', resetFormToCreateMode);
    document.querySelector('#refresh-studio-btn').addEventListener('click', loadStudioMedia);

    document.querySelector('#logout-btn').addEventListener('click', async () => {
        const btn = document.querySelector('#logout-btn');
        btn.disabled = true;
        btn.textContent = 'Keluar...';
        await logoutAccount();
    });
}

async function loadStudioMedia() {
    const tbody = document.querySelector('#studio-table-body');
    const loadingEl = document.querySelector('#studio-loading');

    hideStudioAlert();
    loadingEl.classList.remove('hidden');
    tbody.innerHTML = '';

    try {
        const result = await apiFetch('/creator-studio/media');
        studioMediaList = Array.isArray(result.data) ? result.data : [];
        renderStudioTable(studioMediaList);
    } catch (error) {
        if (error.status === 403) {
            showStudioAlert(
                'Akses ditolak (403 Forbidden): Akun Anda tidak memiliki hak akses role creator di server.',
                'danger'
            );
        } else if (error.status !== 401) {
            showStudioAlert(`Gagal memuat data Creator Studio: ${error.message}`, 'danger');
        }
    } finally {
        loadingEl.classList.add('hidden');
    }
}

function renderStudioTable(items) {
    const tbody = document.querySelector('#studio-table-body');

    if (!items.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-zinc-400 py-8 text-sm">
                    Belum ada konten di Creator Studio. Tambahkan konten baru melalui form di sebelah kiri.
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = items.map((media) => {
        const typeClass = `type-${String(media.type || '').toLowerCase().replace(/\s+/g, '-')}`;
        const coverCell = media.thumbnail_url
            ? `<div class="flex flex-col gap-1 items-start">
                   <img src="${escapeHtml(media.thumbnail_url)}" alt="${escapeHtml(media.title)}" class="w-11 h-15 object-cover rounded border border-zinc-700">
                   <a href="${escapeHtml(media.thumbnail_url)}" target="_blank" rel="noopener" class="text-xs text-rose-400 hover:underline">Buka URL</a>
               </div>`
            : `<span class="text-zinc-500 text-xs italic">Belum ada</span>`;

        return `
            <tr class="hover:bg-zinc-950/60 transition">
                <td class="py-3 px-2.5 align-middle">${coverCell}</td>
                <td class="py-3 px-2.5 align-middle">
                    <strong class="text-white block">${escapeHtml(media.title)}</strong>
                    <div class="text-xs text-zinc-400">
                        ${escapeHtml(media.genre)} &bull; ${escapeHtml(media.release_year || '-')}
                    </div>
                </td>
                <td class="py-3 px-2.5 align-middle"><span class="role-tag ${escapeHtml(typeClass)}">${escapeHtml(media.type)}</span></td>
                <td class="py-3 px-2.5 align-middle text-zinc-300 text-xs">${escapeHtml(media.collectors_count ?? 0)} user</td>
                <td class="py-3 px-2.5 align-middle">
                    <div class="flex gap-1.5 flex-wrap">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="startEditMedia(${media.id})">
                            Edit
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteStudioMedia(${media.id}, this)">
                            Hapus
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

// Tambah (POST) & Edit (PATCH spoofing) via FormData
async function handleMediaSubmit(event) {
    event.preventDefault();

    const form = event.target;
    const submitBtn = document.querySelector('#media-submit-btn');
    const editingId = document.querySelector('#editing-id').value;
    const isEditMode = Boolean(editingId);

    clearFieldErrors(form);
    hideStudioAlert();

    submitBtn.disabled = true;
    submitBtn.textContent = isEditMode ? 'Memperbarui konten...' : 'Mengunggah & menyimpan...';

    const formData = new FormData(form);

    const fileInput = form.querySelector('#thumbnail');
    if (!fileInput.files || fileInput.files.length === 0) {
        formData.delete('thumbnail');
    }

    let endpoint = '/creator-studio/media';
    if (isEditMode) {
        formData.append('_method', 'PATCH');
        endpoint = `/creator-studio/media/${editingId}`;
    }

    try {
        const result = await apiFetch(endpoint, {
            method: 'POST',
            body: formData,
        });

        showToast(
            result.message || (isEditMode ? 'Konten berhasil diperbarui.' : 'Konten baru berhasil ditambahkan.'),
            'success'
        );

        resetFormToCreateMode();
        await loadStudioMedia();
    } catch (error) {
        if (error.status === 422) {
            showFieldErrors(form, error.body?.errors);
            showStudioAlert(
                error.message || 'Validasi gagal. Periksa pesan error pada masing-masing kolom form.',
                'danger'
            );
        } else if (error.status === 403) {
            showStudioAlert('Akses ditolak (403 Forbidden): Hanya role creator yang boleh mengelola konten.', 'danger');
        } else if (error.status !== 401) {
            showStudioAlert(`Gagal menyimpan konten: ${error.message}`, 'danger');
        }
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = document.querySelector('#editing-id').value
            ? 'Simpan Perubahan'
            : 'Publikasikan Konten';
    }
}

function startEditMedia(mediaId) {
    const media = studioMediaList.find((item) => item.id === mediaId);
    if (!media) return;

    const form = document.querySelector('#media-form');
    clearFieldErrors(form);
    hideStudioAlert();

    document.querySelector('#editing-id').value = String(media.id);
    document.querySelector('#form-heading').textContent = `Edit Konten #${media.id}`;
    document.querySelector('#media-submit-btn').textContent = 'Simpan Perubahan';
    document.querySelector('#cancel-edit-btn').classList.remove('hidden');

    form.title.value = media.title || '';
    form.type.value = media.type || '';
    form.genre.value = media.genre || '';
    form.release_year.value = media.release_year || '';
    form.duration.value = media.duration || '';
    form.description.value = media.description || '';
    form.thumbnail.value = '';

    const previewBox = document.querySelector('#thumbnail-preview-box');
    const previewImg = document.querySelector('#thumbnail-preview-img');
    const previewText = document.querySelector('#thumbnail-preview-text');

    if (media.thumbnail_url) {
        previewImg.src = media.thumbnail_url;
        previewText.textContent = 'Cover saat ini (pilih file baru jika ingin mengganti)';
        previewBox.classList.remove('hidden');
    } else {
        previewBox.classList.add('hidden');
    }

    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetFormToCreateMode() {
    const form = document.querySelector('#media-form');
    form.reset();
    clearFieldErrors(form);

    document.querySelector('#editing-id').value = '';
    document.querySelector('#form-heading').textContent = 'Tambah Konten Baru';
    document.querySelector('#media-submit-btn').textContent = 'Publikasikan Konten';
    document.querySelector('#cancel-edit-btn').classList.add('hidden');
    document.querySelector('#thumbnail-preview-box').classList.add('hidden');
}

async function deleteStudioMedia(mediaId, buttonEl) {
    const media = studioMediaList.find((item) => item.id === mediaId);
    const label = media ? `"${media.title}"` : `#${mediaId}`;

    if (!confirm(`Yakin ingin menghapus konten ${label}? Tindakan ini tidak dapat dibatalkan.`)) {
        return;
    }

    buttonEl.disabled = true;
    buttonEl.textContent = 'Menghapus...';

    try {
        const result = await apiFetch(`/creator-studio/media/${mediaId}`, {
            method: 'DELETE',
        });

        showToast(result.message || 'Konten berhasil dihapus.', 'success');

        if (document.querySelector('#editing-id').value === String(mediaId)) {
            resetFormToCreateMode();
        }

        await loadStudioMedia();
    } catch (error) {
        if (error.status === 403) {
            showStudioAlert('Akses ditolak (403 Forbidden): Anda tidak punya akses untuk menghapus konten.', 'danger');
        } else if (error.status === 404) {
            showToast('Konten tidak ditemukan, kemungkinan sudah terhapus sebelumnya.', 'warning');
            await loadStudioMedia();
        } else if (error.status !== 401) {
            showStudioAlert(`Gagal menghapus konten: ${error.message}`, 'danger');
        }
    } finally {
        buttonEl.disabled = false;
        buttonEl.textContent = 'Hapus';
    }
}

function showStudioAlert(message, type = 'info') {
    const el = document.querySelector('#studio-alert');
    el.textContent = message;
    el.className = `alert alert-${type}`;
}

function hideStudioAlert() {
    const el = document.querySelector('#studio-alert');
    el.className = 'alert hidden';
    el.textContent = '';
}
