/**
 * GLOW BEAUTY STORE — Storefront Fetch API, CSRF & UI Helpers
 */
(function () {
    'use strict';

    const getCsrfHeader = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    };

    const getBaseUrl = () => {
        const meta = document.querySelector('meta[name="base-url"]');
        return meta ? meta.getAttribute('content').replace(/\/+$/, '') : '';
    };

    function toast(message, type = 'success') {
        const isSuccess = type === true || type === 'success';
        let container = document.getElementById('glowToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'glowToastContainer';
            container.className = 'glow-toast-container';
            document.body.appendChild(container);
        }

        const toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center border-0 show mb-2 shadow-lg rounded-4 ' +
            (isSuccess ? 'text-bg-dark' : 'text-bg-danger');
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML = `
            <div class="d-flex px-3 py-2 align-items-center">
                <i class="bi ${isSuccess ? 'bi-check-circle-fill text-warning' : 'bi-exclamation-circle-fill'} me-2 fs-5"></i>
                <div class="toast-body fw-medium">${message}</div>
                <button type="button" class="btn-close btn-close-white me-1 m-auto" aria-label="Close"></button>
            </div>
        `;
        container.appendChild(toastEl);

        toastEl.querySelector('.btn-close').addEventListener('click', () => toastEl.remove());
        setTimeout(() => { if (toastEl.parentNode) toastEl.remove(); }, 3800);
    }

    async function postForm(url, dataObj) {
        const formData = new URLSearchParams();
        Object.keys(dataObj || {}).forEach((k) => {
            if (dataObj[k] !== null && dataObj[k] !== undefined) {
                formData.append(k, dataObj[k]);
            }
        });

        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getCsrfHeader(),
            },
            body: formData.toString(),
        });

        return res.json();
    }

    window.GLOW = {
        baseUrl: getBaseUrl(),
        toast,
        postForm,
    };
    window.showGlowToast = toast;
    window.glowPostForm = postForm;

    const navbar = document.querySelector('.glow-navbar');
    if (navbar) {
        window.addEventListener('scroll', () => {
            navbar.classList.toggle('scrolled', window.scrollY > 16);
        });
    }

    // Dark Mode / Light Mode Toggle & Cross-Tab Sync
    function syncThemeButtons() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        document.querySelectorAll('.js-theme-toggle').forEach((btn) => {
            btn.innerHTML = isDark
                ? '<i class="bi bi-sun-fill text-warning fs-5"></i>'
                : '<i class="bi bi-moon-stars fs-5"></i>';
            const label = isDark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap';
            btn.setAttribute('title', label);
            btn.setAttribute('aria-label', label);
        });
    }

    syncThemeButtons();

    document.addEventListener('click', (e) => {
        const themeBtn = e.target.closest('.js-theme-toggle');
        if (!themeBtn) return;
        e.preventDefault();
        const nextTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', nextTheme);
        try {
            localStorage.setItem('glow_theme', nextTheme);
        } catch (_) {}
        syncThemeButtons();
        window.dispatchEvent(new CustomEvent('glow:themechange', { detail: { theme: nextTheme } }));
    });

    window.addEventListener('storage', (e) => {
        if (e.key === 'glow_theme' && (e.newValue === 'dark' || e.newValue === 'light')) {
            document.documentElement.setAttribute('data-bs-theme', e.newValue);
            syncThemeButtons();
            window.dispatchEvent(new CustomEvent('glow:themechange', { detail: { theme: e.newValue } }));
        }
    });

    // Quick Add to Cart buttons
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-add-to-cart');
        if (!btn || btn.disabled) return;
        e.preventDefault();

        const productId = btn.dataset.productId;
        const variantId = btn.dataset.variantId || '';
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        try {
            const json = await postForm(getBaseUrl() + '/cart/add', {
                product_id: productId,
                variant_id: variantId,
                quantity: 1,
            });
            if (json.status) {
                toast(json.message || 'Produk ditambahkan ke keranjang.', 'success');
                document.querySelectorAll('.js-cart-count').forEach((badge) => {
                    badge.textContent = json.cart_count;
                    badge.classList.remove('d-none');
                });
            } else {
                toast(json.message || 'Gagal menambahkan produk.', 'error');
            }
        } catch (_) {
            toast('Terjadi gangguan jaringan. Silakan coba lagi.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    });

    // Live Search Autocomplete
    const searchInput = document.getElementById('navbarSearchInput');
    const searchDropdown = document.getElementById('navbarSearchDropdown');
    let searchTimer = null;

    if (searchInput && searchDropdown) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            const q = searchInput.value.trim();
            if (q.length < 2) {
                searchDropdown.classList.remove('show');
                searchDropdown.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(async () => {
                try {
                    const res = await fetch(getBaseUrl() + '/api/products/search?q=' + encodeURIComponent(q), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json();
                    if (!data.items || data.items.length === 0) {
                        searchDropdown.innerHTML = '<div class="p-3 text-muted small text-center">Produk tidak ditemukan</div>';
                        searchDropdown.classList.add('show');
                        return;
                    }
                    searchDropdown.innerHTML = data.items.map((it) => `
                        <a href="${it.url}" class="d-flex align-items-center gap-3 p-2 px-3 border-bottom text-decoration-none">
                            <img src="${it.image}" alt="${it.name}" width="44" height="44" class="rounded-3 object-fit-cover flex-shrink-0">
                            <div class="min-w-0 flex-grow-1">
                                <div class="small text-gold fw-bold text-uppercase">${it.brand || ''}</div>
                                <div class="small fw-semibold text-dark text-truncate">${it.name}</div>
                            </div>
                            <div class="small fw-bold text-dark-rose text-nowrap">${it.price_fmt}</div>
                        </a>
                    `).join('');
                    searchDropdown.classList.add('show');
                } catch (_) {
                    searchDropdown.classList.remove('show');
                }
            }, 250);
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.glow-search-wrap')) {
                searchDropdown.classList.remove('show');
            }
        });
    }

    // Copy Promo Code Buttons
    document.addEventListener('click', (e) => {
        const copyBtn = e.target.closest('.js-copy-code');
        if (!copyBtn) return;
        const code = copyBtn.dataset.code || '';
        if (!code) return;
        navigator.clipboard.writeText(code).then(() => {
            toast('Kode promo "' + code + '" berhasil disalin!', 'success');
        }).catch(() => {
            toast('Kode promo: ' + code, 'success');
        });
    });
})();
