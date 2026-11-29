/**
 * GLOW BEAUTY STORE — Luxury Beauty Commerce Admin Console JS
 * Handles: Collapsible Sidebar, Mobile Drawer, Fullscreen, Global Search,
 * Live Notification Polling (Orders / Midtrans / Stock), Confirmation Modal & Toasts.
 */
(function () {
    'use strict';

    const baseUrl = (document.querySelector('meta[name="admin-base-url"]')?.getAttribute('content') || '').replace(/\/+$/, '');

    // 1. Toast Helper
    window.adminToast = function (message, type = 'success') {
        let wrap = document.getElementById('adminToastContainer');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'adminToastContainer';
            wrap.style.cssText = 'position:fixed;bottom:22px;right:22px;z-index:1095;max-width:360px;';
            document.body.appendChild(wrap);
        }
        const colors = {
            success: '#16A36A',
            warning: '#E5A12A',
            danger: '#DC4C64',
            info: '#C65B83',
        };
        const icons = {
            success: 'bi-check-circle-fill',
            warning: 'bi-exclamation-triangle-fill',
            danger: 'bi-x-circle-fill',
            info: 'bi-bell-fill',
        };
        const el = document.createElement('div');
        el.className = 'bg-white border rounded-4 shadow-lg p-3 mb-2 d-flex align-items-start gap-2';
        el.style.borderLeft = '4px solid ' + (colors[type] || colors.info);
        el.innerHTML = `
            <i class="bi ${icons[type] || icons.info} fs-5" style="color:${colors[type] || colors.info}"></i>
            <div class="small flex-grow-1 text-dark fw-medium">${message}</div>
            <button type="button" class="btn-close btn-sm" aria-label="Tutup"></button>
        `;
        wrap.appendChild(el);
        el.querySelector('.btn-close').addEventListener('click', () => el.remove());
        setTimeout(() => { if (el.parentNode) el.remove(); }, 4500);
    };

    // 2. Sidebar Collapse (Desktop) & Drawer (Mobile)
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    const toggleBtn = document.getElementById('btnToggleSidebar');

    if (window.innerWidth >= 992 && localStorage.getItem('glow_adm_collapsed') === '1') {
        document.body.classList.add('sidebar-collapsed');
    }

    toggleBtn?.addEventListener('click', () => {
        if (window.innerWidth >= 992) {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('glow_adm_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
        } else {
            sidebar?.classList.toggle('open');
            backdrop?.classList.toggle('show');
        }
    });

    backdrop?.addEventListener('click', () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('show');
    });

    // When clicking a collapsed group button on desktop, expand sidebar so user sees submenus
    document.querySelectorAll('.adm-group-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (window.innerWidth >= 992 && document.body.classList.contains('sidebar-collapsed')) {
                document.body.classList.remove('sidebar-collapsed');
                localStorage.setItem('glow_adm_collapsed', '0');
            }
        });
    });

    // 3. Fullscreen Toggle & Dark Mode Toggle
    const fsBtn = document.getElementById('btnFullscreen');
    fsBtn?.addEventListener('click', () => {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen?.();
        } else {
            document.exitFullscreen?.();
        }
    });

    function syncAdminThemeButtons() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        document.querySelectorAll('.js-theme-toggle').forEach((btn) => {
            btn.innerHTML = isDark
                ? '<i class="bi bi-sun-fill text-warning"></i>'
                : '<i class="bi bi-moon-stars"></i>';
            const label = isDark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap';
            btn.setAttribute('title', label);
            btn.setAttribute('aria-label', label);
        });
    }

    syncAdminThemeButtons();

    document.addEventListener('click', (e) => {
        const themeBtn = e.target.closest('.js-theme-toggle');
        if (!themeBtn) return;
        e.preventDefault();
        const nextTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', nextTheme);
        try {
            localStorage.setItem('glow_theme', nextTheme);
        } catch (_) {}
        syncAdminThemeButtons();
        window.dispatchEvent(new CustomEvent('glow:themechange', { detail: { theme: nextTheme } }));
    });

    window.addEventListener('storage', (e) => {
        if (e.key === 'glow_theme' && (e.newValue === 'dark' || e.newValue === 'light')) {
            document.documentElement.setAttribute('data-bs-theme', e.newValue);
            syncAdminThemeButtons();
            window.dispatchEvent(new CustomEvent('glow:themechange', { detail: { theme: e.newValue } }));
        }
    });

    // 4. Global Search Live Dropdown
    const searchInput = document.getElementById('admGlobalSearchInput');
    const searchResults = document.getElementById('admGlobalSearchResults');
    let searchTimer = null;

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            const q = searchInput.value.trim();
            if (q.length < 2) {
                searchResults.classList.remove('show');
                searchResults.innerHTML = '';
                return;
            }
            searchResults.innerHTML = '<div class="p-3"><div class="adm-skeleton mb-2" style="height:18px;width:75%"></div><div class="adm-skeleton" style="height:18px;width:55%"></div></div>';
            searchResults.classList.add('show');

            searchTimer = setTimeout(async () => {
                try {
                    const res = await fetch(baseUrl + '/admin/api/search?q=' + encodeURIComponent(q), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json();
                    if (!data.results || data.results.length === 0) {
                        searchResults.innerHTML = '<div class="p-3 text-center text-muted small">Tidak ditemukan produk, invoice, atau pelanggan.</div>';
                        return;
                    }
                    searchResults.innerHTML = data.results.map((it) => `
                        <a href="${it.url}" class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 border-bottom text-decoration-none">
                            <div class="min-w-0">
                                <span class="badge rounded-pill bg-light text-secondary border me-1" style="font-size:0.65rem;">${it.type}</span>
                                <span class="small fw-semibold text-dark">${it.title}</span>
                                <div class="text-muted text-truncate" style="font-size:0.75rem;">${it.subtitle || ''}</div>
                            </div>
                            <i class="bi bi-arrow-up-right text-muted small"></i>
                        </a>
                    `).join('');
                } catch (_) {
                    searchResults.classList.remove('show');
                }
            }, 240);
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.adm-global-search')) {
                searchResults.classList.remove('show');
            }
        });
    }

    // 5. Confirmation Modal for Destructive Forms (.js-confirm-form)
    const confirmModalEl = document.getElementById('admConfirmModal');
    let pendingForm = null;

    if (confirmModalEl && window.bootstrap) {
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const msgEl = document.getElementById('admConfirmMessage');
        const okBtn = document.getElementById('admConfirmOkBtn');

        document.addEventListener('submit', (e) => {
            const form = e.target.closest('.js-confirm-form');
            if (!form || form.dataset.confirmed === '1') return;
            e.preventDefault();
            pendingForm = form;
            if (msgEl) {
                msgEl.textContent = form.dataset.confirm || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            }
            confirmModal.show();
        });

        okBtn?.addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                confirmModal.hide();
                pendingForm.submit();
            }
        });
    }

    // 6. Real-time AJAX Notification Polling (Every 25 seconds, reading genuine DB state)
    let knownLatestOrderId = parseInt(document.body.dataset.latestOrderId || '0', 10);
    let knownPaidCount = parseInt(document.body.dataset.paidCount || '0', 10);

    async function pollNotifications() {
        if (!baseUrl) return;
        try {
            const res = await fetch(baseUrl + '/admin/api/notifications', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.status) return;

            // Update header & sidebar badges
            document.querySelectorAll('.js-adm-notif-total').forEach((el) => {
                el.textContent = data.badge_total;
                el.classList.toggle('d-none', data.badge_total <= 0);
            });
            document.querySelectorAll('.js-adm-pending-orders').forEach((el) => {
                el.textContent = data.pending_orders;
                el.classList.toggle('d-none', data.pending_orders <= 0);
            });
            document.querySelectorAll('.js-adm-low-stock').forEach((el) => {
                el.textContent = data.low_stock;
                el.classList.toggle('d-none', data.low_stock <= 0);
            });

            // Render notification list inside dropdown
            const listEl = document.getElementById('admNotificationList');
            if (listEl && Array.isArray(data.items)) {
                if (data.items.length === 0) {
                    listEl.innerHTML = '<div class="p-4 text-center text-muted small">Belum ada notifikasi baru.</div>';
                } else {
                    listEl.innerHTML = data.items.map((n) => `
                        <a href="${n.url}" class="d-flex align-items-start gap-2.5 gap-2 px-3 py-2.5 py-2 border-bottom text-decoration-none">
                            <span class="kpi-icon ${n.tone || 'kpi-icon-pink'}" style="width:34px;height:34px;font-size:0.95rem;">
                                <i class="bi ${n.icon}"></i>
                            </span>
                            <div class="min-w-0 flex-grow-1">
                                <div class="small fw-semibold text-dark">${n.title}</div>
                                <div class="text-muted" style="font-size:0.76rem;">${n.subtitle}</div>
                                <div class="text-muted" style="font-size:0.68rem;">${n.time}</div>
                            </div>
                        </a>
                    `).join('');
                }
            }

            // Alert if a brand-new order or Midtrans settlement arrived since page load
            if (knownLatestOrderId > 0 && data.latest_order && data.latest_order.id > knownLatestOrderId) {
                knownLatestOrderId = data.latest_order.id;
                window.adminToast(
                    `Pesanan Baru <strong>${data.latest_order.invoice}</strong> dari ${data.latest_order.customer} (${data.latest_order.total} • ${data.latest_order.method})`,
                    'info'
                );
            } else if (data.latest_order && knownLatestOrderId === 0) {
                knownLatestOrderId = data.latest_order.id;
            }

            if (knownPaidCount > 0 && data.paid_count > knownPaidCount) {
                knownPaidCount = data.paid_count;
                window.adminToast('Pembayaran transaksi berhasil diverifikasi lunas!', 'success');
            } else if (knownPaidCount === 0) {
                knownPaidCount = data.paid_count || 0;
            }
        } catch (_) {}
    }

    setInterval(pollNotifications, 25000);
})();
