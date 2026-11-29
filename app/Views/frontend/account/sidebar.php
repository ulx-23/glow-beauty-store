<div class="glow-panel p-3">
    <div class="d-flex align-items-center gap-3 p-2 mb-3 border-bottom pb-3">
        <?php if (! empty($authUser['avatar'])): ?>
            <img src="<?= base_url(esc($authUser['avatar'])) ?>" alt="Avatar" class="rounded-circle object-fit-cover border" style="width:52px;height:52px;">
        <?php else: ?>
            <div class="rounded-circle bg-soft-pink text-dark-rose d-flex align-items-center justify-content-center fw-bold" style="width:52px;height:52px;font-size:1.25rem;">
                <?= esc(strtoupper(mb_substr($authUser['name'] ?? 'U', 0, 1))) ?>
            </div>
        <?php endif; ?>
        <div class="min-w-0">
            <div class="fw-bold small text-truncate"><?= esc($authUser['name'] ?? '') ?></div>
            <div class="text-muted text-truncate" style="font-size:0.76rem;"><?= esc($authUser['email'] ?? '') ?></div>
        </div>
    </div>
    <nav class="nav flex-column gap-1">
        <a class="nav-link rounded-3 small fw-medium <?= uri_string() === 'account/profile' ? 'bg-soft-pink text-dark-rose fw-bold' : 'text-ink' ?>" href="<?= site_url('account/profile') ?>">
            <i class="bi bi-person me-2"></i>Profil &amp; Keamanan
        </a>
        <a class="nav-link rounded-3 small fw-medium <?= str_starts_with(uri_string(), 'account/orders') ? 'bg-soft-pink text-dark-rose fw-bold' : 'text-ink' ?>" href="<?= site_url('account/orders') ?>">
            <i class="bi bi-box-seam me-2"></i>Riwayat Pesanan
        </a>
        <a class="nav-link rounded-3 small fw-medium <?= uri_string() === 'account/addresses' ? 'bg-soft-pink text-dark-rose fw-bold' : 'text-ink' ?>" href="<?= site_url('account/addresses') ?>">
            <i class="bi bi-geo-alt me-2"></i>Buku Alamat
        </a>
        <a class="nav-link rounded-3 small fw-medium <?= uri_string() === 'account/notifications' ? 'bg-soft-pink text-dark-rose fw-bold' : 'text-ink' ?>" href="<?= site_url('account/notifications') ?>">
            <i class="bi bi-bell me-2"></i>Notifikasi
            <?php if (($unreadNotif ?? 0) > 0): ?><span class="badge bg-dark-rose rounded-pill ms-1"><?= (int) $unreadNotif ?></span><?php endif; ?>
        </a>
    </nav>
</div>
