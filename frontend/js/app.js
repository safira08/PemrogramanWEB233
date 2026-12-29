let currentCatalog = [];
let userCollectionIds = new Set();
let selectedAura = 'all';

document.addEventListener('DOMContentLoaded', () => {
    renderNavigation();
    bindEventListeners();
    initLandingMotion();

    const { token } = getAuthSession();
    if (token) {
        loadCatalog();
        loadUserCollection();
    }
});

// Penyesuaian UI berdasarkan role
function renderNavigation() {
    const { token, role, userName, userEmail } = getAuthSession();
    const guestLanding = document.querySelector('#guest-landing');
    const authenticatedApp = document.querySelector('#authenticated-app');
    const catalogNavLink = document.querySelector('#catalog-nav-link');
    const catalogNavMobile = document.querySelector('#catalog-nav-link-mobile');
    const guestNav = document.querySelector('#guest-nav');
    const authNav = document.querySelector('#auth-nav');
    const creatorMenuEl = document.querySelector('#creator-studio-menu');
    const creatorMenuMobile = document.querySelector('#creator-studio-menu-mobile');
    const dropdownStudioLink = document.querySelector('#dropdown-studio-link');
    const heroStudioBtn = document.querySelector('#hero-studio-btn');

    if (token) {
        guestLanding.classList.add('hidden');
        authenticatedApp.classList.remove('hidden');
        catalogNavLink?.classList.remove('hidden');
        catalogNavMobile?.classList.remove('hidden');
        guestNav.classList.add('hidden');
        authNav.classList.remove('hidden');

        const displayName = userName || 'Pengguna';
        document.querySelector('#nav-user-name').textContent = displayName;
        const dropdownName = document.querySelector('#dropdown-user-name');
        if (dropdownName) dropdownName.textContent = displayName;

        const avatarEl = document.querySelector('#nav-user-avatar');
        if (avatarEl) avatarEl.textContent = displayName.charAt(0).toUpperCase();

        const emailEl = document.querySelector('#nav-user-email');
        if (emailEl) emailEl.textContent = userEmail || '';

        const roleBadge = document.querySelector('#nav-user-role');
        roleBadge.textContent = role || 'user';
        roleBadge.className = `role-tag ${role === 'creator' ? 'role-creator' : 'role-user'}`;

        const isCreator = role === 'creator';
        creatorMenuEl?.classList.toggle('hidden', !isCreator);
        creatorMenuMobile?.classList.toggle('hidden', !isCreator);
        dropdownStudioLink?.classList.toggle('hidden', !isCreator);
        heroStudioBtn?.classList.toggle('hidden', !isCreator);
    } else {
        guestLanding.classList.remove('hidden');
        authenticatedApp.classList.add('hidden');
        catalogNavLink?.classList.add('hidden');
        catalogNavMobile?.classList.add('hidden');
        guestNav.classList.remove('hidden');
        authNav.classList.add('hidden');
        creatorMenuEl?.classList.add('hidden');
        creatorMenuMobile?.classList.add('hidden');
        dropdownStudioLink?.classList.add('hidden');
        heroStudioBtn?.classList.add('hidden');
    }
}

function bindEventListeners() {
    const filterForm = document.querySelector('#filter-form');
    const searchInput = document.querySelector('#search-input');

    filterForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        loadCatalog();
    });

    // Unified Search real-time (Modul 2)
    searchInput?.addEventListener('input', () => {
        applyVibeFilters();
    });

    document.querySelector('#type-filter')?.addEventListener('change', () => {
        loadCatalog();
    });

    // Aura-Based Discovery (Modul 2)
    document.querySelectorAll('#aura-filters .aura-chip').forEach((button) => {
        button.addEventListener('click', () => {
            selectedAura = button.dataset.aura || 'all';
            document.querySelectorAll('#aura-filters .aura-chip').forEach((btn) => {
                btn.classList.toggle('active', btn === button);
            });
            applyVibeFilters();
        });
    });

    document.querySelector('#reset-filter-btn')?.addEventListener('click', () => {
        searchInput.value = '';
        document.querySelector('#type-filter').value = '';
        selectedAura = 'all';
        document.querySelectorAll('#aura-filters .aura-chip').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.aura === 'all');
        });
        loadCatalog();
    });

    document.querySelector('#check-profile-btn')?.addEventListener('click', async () => {
        const btn = document.querySelector('#check-profile-btn');
        const label = btn.querySelector('span') || btn;
        btn.disabled = true;
        label.textContent = 'Memeriksa...';

        try {
            const result = await apiFetch('/auth/me');
            const user = result.user;
            showToast(`Terautentikasi sebagai ${user.name} (${user.email}) — role: ${user.role}`, 'success');
        } catch (error) {
            if (error.status !== 401) {
                showToast(error.message, 'danger');
            }
        } finally {
            btn.disabled = false;
            label.textContent = 'Cek Profil (/me)';
            document.querySelector('#user-dropdown')?.classList.add('hidden');
        }
    });

    document.querySelector('#refresh-collection-btn')?.addEventListener('click', () => {
        loadUserCollection();
    });

    document.querySelector('#logout-btn')?.addEventListener('click', async () => {
        const btn = document.querySelector('#logout-btn');
        btn.disabled = true;
        btn.textContent = 'Keluar...';
        await logoutAccount();
    });

    // Validasi Contact Form (Modul 1 & 2)
    document.querySelector('#contact-form')?.addEventListener('submit', handleContactSubmit);
}

function matchesAura(media, aura) {
    if (aura === 'all') return true;

    const text = `${media.genre || ''} ${media.description || ''} ${media.type || ''}`.toLowerCase();
    const duration = Number(media.duration) || 0;

    if (aura === 'high-energy') {
        return /action|adventure|supernatural|sci-fi|fantasy|shounen/.test(text);
    }
    if (aura === 'melancholy') {
        return /dark|drama|mystery|tragedy|psychological|romance|slice/.test(text);
    }
    if (aura === 'binge-mode') {
        return duration >= 24 || media.type === 'manga' || media.type === 'light novel';
    }
    return true;
}

function applyVibeFilters() {
    const keyword = (document.querySelector('#search-input')?.value || '').trim().toLowerCase();
    const countEl = document.querySelector('#catalog-count');

    const filtered = currentCatalog.filter((media) => {
        const searchTarget = `${media.title || ''} ${media.genre || ''} ${media.type || ''}`.toLowerCase();
        const matchesKeyword = !keyword || searchTarget.includes(keyword);
        return matchesKeyword && matchesAura(media, selectedAura);
    });

    const auraLabels = {
        all: '',
        'high-energy': ' • Aura: High Energy',
        melancholy: ' • Aura: Melancholy',
        'binge-mode': ' • Aura: Binge Mode',
    };

    countEl.textContent = `Menampilkan ${filtered.length} dari ${currentCatalog.length} konten${auraLabels[selectedAura] || ''}`;
    renderCatalogCards(filtered);
}

// Ambil data dari API
async function loadCatalog() {
    const gridEl = document.querySelector('#media-grid');
    const loadingEl = document.querySelector('#catalog-loading');
    const countEl = document.querySelector('#catalog-count');
    const filterBtn = document.querySelector('#filter-btn');

    const titleQuery = document.querySelector('#search-input').value.trim();
    const typeQuery = document.querySelector('#type-filter').value;

    const params = new URLSearchParams();
    if (titleQuery) params.append('title', titleQuery);
    if (typeQuery) params.append('type', typeQuery);

    const queryString = params.toString() ? `?${params.toString()}` : '';

    hidePageAlert();
    loadingEl.classList.remove('hidden');
    gridEl.innerHTML = '';
    filterBtn.disabled = true;

    try {
        const result = await apiFetch(`/media${queryString}`);
        currentCatalog = Array.isArray(result.data) ? result.data : [];
        applyVibeFilters();
    } catch (error) {
        countEl.textContent = '';
        showPageAlert(`Gagal memuat katalog FlipPlay: ${error.message}`, 'danger');
    } finally {
        loadingEl.classList.add('hidden');
        filterBtn.disabled = false;
    }
}

// Render data ke HTML
function renderCatalogCards(items) {
    const gridEl = document.querySelector('#media-grid');
    const { token } = getAuthSession();

    if (!items.length) {
        gridEl.innerHTML = `
            <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-8 col-span-full text-center text-sm text-zinc-400">
                Tidak ada konten FlipPlay yang sesuai dengan pencarian atau Aura pilihan Anda.
            </div>
        `;
        return;
    }

    gridEl.innerHTML = items.map((media) => {
        const typeClass = `type-${String(media.type || '').toLowerCase().replace(/\s+/g, '-')}`;
        const thumbHtml = media.thumbnail_url
            ? `<img src="${escapeHtml(media.thumbnail_url)}" alt="${escapeHtml(media.title)}" class="w-full h-full object-cover">`
            : `<div class="text-center text-zinc-500 px-4 text-xs">Belum ada cover<br><span class="text-zinc-600">Unggah di Creator Studio</span></div>`;

        const creatorName = media.creator?.name ? `Creator: ${escapeHtml(media.creator.name)}` : 'Katalog FlipPlay';
        const isCollected = userCollectionIds.has(media.id);

        const collectionBtnHtml = token
            ? (isCollected
                ? `<button type="button" class="btn btn-secondary btn-sm" disabled>Tersimpan</button>`
                : `<button type="button" class="btn btn-primary btn-sm" onclick="addToCollection(${media.id}, this)">+ Koleksi</button>`)
            : `<a href="login.html" class="btn btn-secondary btn-sm">Login untuk Koleksi</a>`;

        const openThumbLink = media.thumbnail_url
            ? `<a href="${escapeHtml(media.thumbnail_url)}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Cover</a>`
            : '';

        return `
            <article class="media-card bg-zinc-900 border border-zinc-800 rounded-xl overflow-hidden flex flex-col">
                <div class="relative h-48 bg-zinc-950 flex items-center justify-center overflow-hidden border-b border-zinc-800">
                    ${thumbHtml}
                    <span class="role-tag ${escapeHtml(typeClass)} absolute top-2.5 left-2.5 shadow">${escapeHtml(media.type)}</span>
                </div>
                <div class="p-4 flex flex-col flex-1">
                    <h3 class="text-base font-bold text-white mb-1">${escapeHtml(media.title)}</h3>
                    <div class="text-xs text-zinc-400 mb-2.5">
                        ${escapeHtml(media.genre)} &bull; ${escapeHtml(media.release_year || '-')} &bull; ${escapeHtml(media.duration || '-')} ep/ch
                    </div>
                    <p class="text-xs text-zinc-300 leading-relaxed mb-3 flex-1">${escapeHtml(media.description || 'Belum ada sinopsis untuk konten ini.')}</p>
                    <div class="text-[11px] text-zinc-500 mb-3">${creatorName}</div>
                    <div class="pt-3 border-t border-zinc-800 flex items-center justify-between gap-2 flex-wrap">
                        ${collectionBtnHtml}
                        ${openThumbLink}
                    </div>
                </div>
            </article>
        `;
    }).join('');

    animateDynamicMediaCards();
}

async function loadUserCollection() {
    const { userId } = getAuthSession();
    if (!userId) return;

    const listEl = document.querySelector('#collection-list');
    const loadingEl = document.querySelector('#collection-loading');

    loadingEl.classList.remove('hidden');
    listEl.innerHTML = '';

    try {
        const result = await apiFetch(`/users/${userId}/collections`);
        const collections = Array.isArray(result.collections) ? result.collections : [];

        userCollectionIds = new Set(collections.map((item) => item.id));
        renderCollectionCards(collections);

        if (currentCatalog.length) {
            applyVibeFilters();
        }
    } catch (error) {
        if (error.status !== 401) {
            listEl.innerHTML = `<div class="alert alert-danger col-span-full">${escapeHtml(error.message)}</div>`;
        }
    } finally {
        loadingEl.classList.add('hidden');
    }
}

function renderCollectionCards(items) {
    const listEl = document.querySelector('#collection-list');

    if (!items.length) {
        listEl.innerHTML = `
            <p class="col-span-full text-sm text-zinc-400 text-center py-4">
                Koleksi Anda masih kosong. Klik tombol <strong class="text-zinc-200">+ Koleksi</strong> pada katalog di atas untuk menyimpan media.
            </p>
        `;
        return;
    }

    listEl.innerHTML = items.map((media) => {
        const notes = media.collection_detail?.notes || 'Disimpan di koleksi pribadi';
        const typeClass = `type-${String(media.type || '').toLowerCase().replace(/\s+/g, '-')}`;

        return `
            <article class="bg-zinc-950 border border-zinc-800 rounded-xl p-4 flex flex-col">
                <div class="mb-2">
                    <span class="role-tag ${escapeHtml(typeClass)}">${escapeHtml(media.type)}</span>
                </div>
                <h3 class="text-base font-bold text-white mb-1">${escapeHtml(media.title)}</h3>
                <div class="text-xs text-zinc-400 mb-2">${escapeHtml(media.genre)} &bull; ${escapeHtml(media.release_year || '-')}</div>
                <p class="text-xs text-zinc-400 mb-3 flex-1">Catatan: ${escapeHtml(notes)}</p>
                <div class="pt-3 border-t border-zinc-800">
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeFromCollection(${media.id}, this)">
                        Hapus dari Koleksi
                    </button>
                </div>
            </article>
        `;
    }).join('');
}

async function addToCollection(mediaId, buttonEl) {
    const { userId } = getAuthSession();
    if (!userId) {
        handleExpiredSession('Silakan login terlebih dahulu untuk menyimpan koleksi.');
        return;
    }

    buttonEl.disabled = true;
    buttonEl.textContent = 'Menyimpan...';

    try {
        const result = await apiFetch(`/users/${userId}/collections`, {
            method: 'POST',
            body: JSON.stringify({
                media_id: mediaId,
                notes: 'Ditambahkan dari halaman katalog FlipPlay',
            }),
        });

        showToast(result.message || 'Berhasil ditambahkan ke koleksi.', 'success');
        await loadUserCollection();
    } catch (error) {
        if (error.status === 409) {
            showToast(error.message || 'Media sudah ada di koleksi Anda.', 'warning');
        } else if (error.status !== 401) {
            showToast(error.message || 'Gagal menambahkan ke koleksi.', 'danger');
        }
        buttonEl.disabled = false;
        buttonEl.textContent = '+ Koleksi';
    }
}

async function removeFromCollection(mediaId, buttonEl) {
    const { userId } = getAuthSession();
    if (!confirm('Hapus media ini dari koleksi pribadi Anda?')) {
        return;
    }

    buttonEl.disabled = true;
    buttonEl.textContent = 'Menghapus...';

    try {
        const result = await apiFetch(`/users/${userId}/collections/${mediaId}`, {
            method: 'DELETE',
        });

        showToast(result.message || 'Media dihapus dari koleksi.', 'success');
        await loadUserCollection();
    } catch (error) {
        if (error.status !== 401) {
            showToast(error.message || 'Gagal menghapus dari koleksi.', 'danger');
        }
        buttonEl.disabled = false;
        buttonEl.textContent = 'Hapus dari Koleksi';
    }
}

function handleContactSubmit(event) {
    event.preventDefault();

    const form = event.target;
    const alertEl = document.querySelector('#contact-alert');
    clearFieldErrors(form);
    alertEl.className = 'alert hidden';
    alertEl.textContent = '';

    const name = form.contact_name.value.trim();
    const email = form.contact_email.value.trim();
    const message = form.contact_message.value.trim();
    const errors = {};

    if (!name) {
        errors.contact_name = ['Nama wajib diisi.'];
    }
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.contact_email = ['Masukkan alamat email yang valid.'];
    }
    if (message.length < 10) {
        errors.contact_message = ['Pesan minimal terdiri dari 10 karakter.'];
    }

    if (Object.keys(errors).length > 0) {
        showFieldErrors(form, errors);
        alertEl.textContent = 'Mohon lengkapi form kontak dengan benar sebelum mengirim.';
        alertEl.className = 'alert alert-danger';
        return;
    }

    alertEl.textContent = `Terima kasih, ${name}! Pesan Anda telah diterima oleh tim FlipPlay.`;
    alertEl.className = 'alert alert-success';
    showToast('Pesan kontak berhasil dikirim.', 'success');
    form.reset();
}

function showPageAlert(message, type = 'info') {
    const el = document.querySelector('#page-alert');
    el.textContent = message;
    el.className = `alert alert-${type}`;
}

function hidePageAlert() {
    const el = document.querySelector('#page-alert');
    el.className = 'alert hidden';
    el.textContent = '';
}

// Lenis smooth scroll & GSAP ScrollTrigger motion
function initLandingMotion() {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;

    const hasGsap = typeof window.gsap !== 'undefined';
    const hasScrollTrigger = typeof window.ScrollTrigger !== 'undefined';

    if (hasGsap && hasScrollTrigger) {
        gsap.registerPlugin(ScrollTrigger);
    }

    if (typeof window.Lenis !== 'undefined') {
        const lenis = new Lenis({
            duration: 1.15,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
        });

        if (hasGsap && hasScrollTrigger) {
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add((time) => lenis.raf(time * 1000));
            gsap.ticker.lagSmoothing(0);
        } else {
            const raf = (time) => {
                lenis.raf(time);
                requestAnimationFrame(raf);
            };
            requestAnimationFrame(raf);
        }

        document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
            anchor.addEventListener('click', (event) => {
                const target = document.querySelector(anchor.getAttribute('href'));
                if (!target) return;
                event.preventDefault();
                lenis.scrollTo(target, { offset: -70 });
            });
        });
    }

    if (!hasGsap) return;

    const guestLanding = document.querySelector('#guest-landing');
    if (guestLanding && !guestLanding.classList.contains('hidden')) {
        const heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });

        heroTl
            .from('#hero-eyebrow', { y: 18, opacity: 0, duration: 0.55 })
            .from('#hero-title .hero-char', {
                y: 64,
                opacity: 0,
                rotateX: -35,
                stagger: 0.055,
                duration: 0.75,
                ease: 'power4.out',
            }, '-=0.25')
            .from('#hero-subtitle', { y: 20, opacity: 0, duration: 0.6 }, '-=0.35')
            .from('#hero-actions > *', { y: 18, opacity: 0, stagger: 0.1, duration: 0.5 }, '-=0.35');

        if (hasScrollTrigger) {
            gsap.to('#hero-bg-parallax', {
                yPercent: 18,
                ease: 'none',
                scrollTrigger: {
                    trigger: '#hero-section',
                    start: 'top top',
                    end: 'bottom top',
                    scrub: true,
                },
            });

            gsap.from('.category-card', {
                y: 40,
                opacity: 0,
                scale: 0.96,
                stagger: 0.12,
                duration: 0.7,
                ease: 'power3.out',
                scrollTrigger: {
                    trigger: '#category-section',
                    start: 'top 80%',
                    once: true,
                },
            });
        }

        bindGsapCardHover(document.querySelectorAll('.category-card'));
        initEyeBlinkAnimation();
    }

    if (hasScrollTrigger) {
        gsap.from('#contact-section .contact-reveal > *', {
            y: 34,
            opacity: 0,
            stagger: 0.14,
            duration: 0.7,
            ease: 'power3.out',
            scrollTrigger: {
                trigger: '#contact-section',
                start: 'top 82%',
                once: true,
            },
        });
    }
}

// Animasi kedipan mata anime 60fps pada background hero
function initEyeBlinkAnimation() {
    if (typeof window.gsap === 'undefined') return;

    const leftFill = document.querySelector('#eyelid-left-fill');
    const leftCrease = document.querySelector('#eyelid-left-crease');
    const leftLash = document.querySelector('#eyelid-left-lash');
    const rightFill = document.querySelector('#eyelid-right-fill');
    const rightCrease = document.querySelector('#eyelid-right-crease');
    const rightLash = document.querySelector('#eyelid-right-lash');

    if (!leftFill || !rightFill) return;

    const lerp = (a, b, t) => a + (b - a) * t;
    const state = { p: 0 };

    function renderBlink() {
        const t = state.p;
        const vis = t > 0.02 ? Math.min(1, t * 4.5) : 0;

        // Mata kiri: melengkung turun dari kelopak atas ke garis bawah
        const lCtrlY = lerp(64, 182, t);
        const lEndY = lerp(146, 158, t);
        const lStartY = lerp(96, 108, t);
        leftFill.setAttribute('d', `M 148,48 L 292,48 L 292,${lEndY} Q 218,${lCtrlY} 148,${lStartY} Z`);
        leftLash.setAttribute('d', `M 156,${lStartY} Q 218,${lCtrlY} 280,${lEndY}`);
        leftCrease.setAttribute('d', `M 164,${lStartY - 12} Q 218,${lCtrlY - 16} 272,${lEndY - 10}`);
        leftFill.setAttribute('opacity', String(vis));
        leftLash.setAttribute('opacity', String(vis));
        leftCrease.setAttribute('opacity', String(vis * 0.55));

        // Mata kanan: melengkung turun halus menutup iris merah-biru
        const rCtrlY = lerp(132, 266, t);
        const rStartY = lerp(190, 200, t);
        const rEndY = lerp(196, 202, t);
        rightFill.setAttribute('d', `M 408,116 L 682,116 L 682,${rEndY} Q 542,${rCtrlY} 408,${rStartY} Z`);
        rightLash.setAttribute('d', `M 424,${rStartY} Q 542,${rCtrlY} 662,${rEndY}`);
        rightCrease.setAttribute('d', `M 446,${rStartY - 16} Q 542,${rCtrlY - 22} 640,${rEndY - 14}`);
        rightFill.setAttribute('opacity', String(vis));
        rightLash.setAttribute('opacity', String(vis));
        rightCrease.setAttribute('opacity', String(vis * 0.45));
    }

    let blinkCount = 0;

    function triggerBlink() {
        blinkCount += 1;
        const isDouble = blinkCount % 3 === 0;
        const tl = gsap.timeline({
            onComplete: () => {
                const nextDelay = 2.4 + Math.random() * 2.2;
                gsap.delayedCall(nextDelay, triggerBlink);
            },
        });

        tl.to(state, { p: 1, duration: 0.12, ease: 'power2.in', onUpdate: renderBlink })
          .to(state, { p: 1, duration: 0.06 })
          .to(state, { p: 0, duration: 0.16, ease: 'power2.out', onUpdate: renderBlink });

        if (isDouble) {
            tl.to(state, { p: 0, duration: 0.14 })
              .to(state, { p: 1, duration: 0.11, ease: 'power2.in', onUpdate: renderBlink })
              .to(state, { p: 1, duration: 0.05 })
              .to(state, { p: 0, duration: 0.15, ease: 'power2.out', onUpdate: renderBlink });
        }
    }

    gsap.delayedCall(1.6, triggerBlink);
}

function animateDynamicMediaCards() {
    if (typeof window.gsap === 'undefined') return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const cards = document.querySelectorAll('#media-grid .media-card');
    if (!cards.length) return;

    gsap.from(cards, {
        y: 28,
        opacity: 0,
        scale: 0.97,
        stagger: 0.07,
        duration: 0.55,
        ease: 'power3.out',
        clearProps: 'opacity,transform',
    });

    bindGsapCardHover(cards);
}

function bindGsapCardHover(cards) {
    if (typeof window.gsap === 'undefined') return;

    cards.forEach((card) => {
        const img = card.querySelector('img');

        card.addEventListener('mouseenter', () => {
            gsap.to(card, {
                y: -6,
                scale: 1.02,
                borderColor: '#e11d48',
                boxShadow: '0 18px 36px rgba(0, 0, 0, 0.45)',
                duration: 0.28,
                ease: 'power2.out',
            });
            if (img) {
                gsap.to(img, { scale: 1.06, duration: 0.35, ease: 'power2.out' });
            }
        });

        card.addEventListener('mouseleave', () => {
            gsap.to(card, {
                y: 0,
                scale: 1,
                borderColor: '#27272a',
                boxShadow: '0 0 0 rgba(0, 0, 0, 0)',
                duration: 0.28,
                ease: 'power2.out',
            });
            if (img) {
                gsap.to(img, { scale: 1, duration: 0.35, ease: 'power2.out' });
            }
        });
    });
}
