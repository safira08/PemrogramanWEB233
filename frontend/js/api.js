function getAuthSession() {
    return {
        token: localStorage.getItem('token'),
        role: localStorage.getItem('userRole'),
        userId: localStorage.getItem('userId'),
        userName: localStorage.getItem('userName'),
        userEmail: localStorage.getItem('userEmail'),
    };
}
//save  dan lampirkan token
function saveAuthSession(token, user) {
    localStorage.setItem('token', token);
    localStorage.setItem('userRole', user.role || 'user');
    localStorage.setItem('userId', String(user.id));
    localStorage.setItem('userName', user.name || '');
    localStorage.setItem('userEmail', user.email || '');
}

function clearAuthSession() {
    localStorage.removeItem('token');
    localStorage.removeItem('userRole');
    localStorage.removeItem('userId');
    localStorage.removeItem('userName');
    localStorage.removeItem('userEmail');
}

function handleExpiredSession(message = 'Sesi kamu telah berakhir atau token tidak valid. Silakan login kembali.') {
    clearAuthSession();
    sessionStorage.setItem('authNotice', message);
    sessionStorage.setItem('authNoticeType', 'warning');

    if (!window.location.pathname.endsWith('login.html')) {
        window.location.href = 'login.html';
    }
}

// Fetch terpusat
async function apiFetch(endpoint, options = {}) {
    const token = localStorage.getItem('token');

    const headers = {
        Accept: 'application/json',
        ...(options.headers || {}),
    };

    if (!(options.body instanceof FormData) && options.body) {
        headers['Content-Type'] = 'application/json';
    }

    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    let response;
    try {
        response = await fetch(`${API_BASE_URL}${endpoint}`, {
            ...options,
            headers,
        });
    } catch (_) {
        const error = new Error(
            'Gagal terhubung ke server FlipPlay API. Pastikan backend Laravel (php artisan serve) sedang berjalan dan CORS aktif.'
        );
        error.status = 0;
        throw error;
    }

    if (response.status === 401 && !options.skipAuthRedirect) {
        handleExpiredSession('Sesi kamu telah berakhir atau token tidak valid. Silakan login kembali.');
        const error = new Error('Sesi berakhir, silakan login ulang.');
        error.status = 401;
        throw error;
    }

    if (!response.ok) {
        const errorBody = await response.json().catch(() => null);
        const error = new Error(errorBody?.message || `Terjadi kesalahan pada server (HTTP ${response.status}).`);
        error.status = response.status;
        error.body = errorBody;
        throw error;
    }

    if (response.status === 204) {
        return null;
    }

    return response.json();
}
//logout
async function logoutAccount() {
    try {
        await apiFetch('/auth/logout', {
            method: 'POST',
            skipAuthRedirect: true,
        });
    } catch (_) {
    } finally {
        clearAuthSession();
        sessionStorage.setItem('authNotice', 'Anda telah berhasil logout dari FlipPlay.');
        sessionStorage.setItem('authNoticeType', 'success');
        window.location.href = 'login.html';
    }
}

function escapeHtml(value) {
    if (value === null || value === undefined) {
        return '';
    }

    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function showFieldErrors(form, errors) {
    if (!form || !errors) {
        return;
    }

    Object.entries(errors).forEach(([field, messages]) => {
        const errorEl = form.querySelector(`#error-${field}`);
        const inputEl = form.querySelector(`[name="${field}"]`);

        if (errorEl) {
            errorEl.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        }
        if (inputEl) {
            inputEl.classList.add('input-invalid');
        }
    });
}

function clearFieldErrors(form) {
    if (!form) {
        return;
    }

    form.querySelectorAll('[id^="error-"]').forEach((el) => {
        el.textContent = '';
    });

    form.querySelectorAll('.input-invalid').forEach((el) => {
        el.classList.remove('input-invalid');
    });
}

function showToast(message, type = 'info') {
    let container = document.querySelector('#toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('toast-hide');
        setTimeout(() => toast.remove(), 250);
    }, 3500);
}

// Toggle navbar mobile & dropdown akun
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.querySelector('#nav-toggle-btn');
    const navMenu = document.querySelector('#nav-menu');
    if (toggleBtn && navMenu) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = navMenu.classList.toggle('hidden');
            navMenu.classList.toggle('flex', !isHidden);
            toggleBtn.setAttribute('aria-expanded', String(!isHidden));
        });
    }

    const userMenuBtn = document.querySelector('#user-menu-btn');
    const userDropdown = document.querySelector('#user-dropdown');
    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = userDropdown.classList.toggle('hidden');
            userMenuBtn.setAttribute('aria-expanded', String(!isHidden));
        });

        document.addEventListener('click', (event) => {
            if (!userDropdown.contains(event.target) && !userMenuBtn.contains(event.target)) {
                userDropdown.classList.add('hidden');
                userMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                userDropdown.classList.add('hidden');
                userMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }
});
