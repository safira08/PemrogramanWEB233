document.addEventListener('DOMContentLoaded', () => {
    const bannerEl = document.querySelector('#auth-banner');

    const pendingNotice = sessionStorage.getItem('authNotice');
    const pendingType = sessionStorage.getItem('authNoticeType') || 'info';
    if (pendingNotice && bannerEl) {
        showBanner(bannerEl, pendingNotice, pendingType);
        sessionStorage.removeItem('authNotice');
        sessionStorage.removeItem('authNoticeType');
    }

    // Login
    const loginForm = document.querySelector('#login-form');
    if (loginForm) {
        const submitBtn = document.querySelector('#login-submit-btn');

        document.querySelector('#fill-user-btn')?.addEventListener('click', () => {
            loginForm.email.value = 'ahmad@flipplay.test';
            loginForm.password.value = 'password123';
            clearFieldErrors(loginForm);
        });

        document.querySelector('#fill-creator-btn')?.addEventListener('click', () => {
            loginForm.email.value = 'creator@flipplay.test';
            loginForm.password.value = 'password123';
            clearFieldErrors(loginForm);
        });

        loginForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(loginForm);
            hideBanner(bannerEl);

            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses login...';

            const payload = {
                email: loginForm.email.value.trim(),
                password: loginForm.password.value,
            };

            try {
                const response = await fetch(`${API_BASE_URL}/auth/login`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const result = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    showFieldErrors(loginForm, result.errors);
                    showBanner(bannerEl, result.message || 'Periksa kembali input email dan password Anda.', 'danger');
                    return;
                }

                if (!response.ok) {
                    showBanner(bannerEl, result.message || 'Login gagal. Email atau password salah.', 'danger');
                    return;
                }

                saveAuthSession(result.token, result.user);
                window.location.href = 'index.html';
            } catch (_) {
                showBanner(
                    bannerEl,
                    'Tidak dapat terhubung ke backend FlipPlay. Pastikan php artisan serve sedang berjalan.',
                    'danger'
                );
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Masuk';
            }
        });
    }

    // Register
    const registerForm = document.querySelector('#register-form');
    if (registerForm) {
        const submitBtn = document.querySelector('#register-submit-btn');

        registerForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFieldErrors(registerForm);
            hideBanner(bannerEl);

            submitBtn.disabled = true;
            submitBtn.textContent = 'Mendaftarkan akun...';

            const payload = {
                name: registerForm.name.value.trim(),
                email: registerForm.email.value.trim(),
                password: registerForm.password.value,
            };

            try {
                const response = await fetch(`${API_BASE_URL}/auth/register`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const result = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    showFieldErrors(registerForm, result.errors);
                    showBanner(bannerEl, result.message || 'Data pendaftaran belum valid.', 'danger');
                    return;
                }

                if (!response.ok) {
                    showBanner(bannerEl, result.message || 'Registrasi gagal.', 'danger');
                    return;
                }

                const assignedRole = result.user?.role || 'user';
                sessionStorage.setItem(
                    'authNotice',
                    `Registrasi berhasil sebagai "${result.user?.name}" (role: ${assignedRole}). Silakan login.`
                );
                sessionStorage.setItem('authNoticeType', 'success');
                window.location.href = 'login.html';
            } catch (_) {
                showBanner(
                    bannerEl,
                    'Tidak dapat terhubung ke backend FlipPlay. Pastikan php artisan serve sedang berjalan.',
                    'danger'
                );
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Daftar Sekarang';
            }
        });
    }
});

function showBanner(el, message, type = 'info') {
    if (!el) return;
    el.textContent = message;
    el.className = `alert alert-${type}`;
}

function hideBanner(el) {
    if (!el) return;
    el.className = 'alert hidden';
    el.textContent = '';
}
