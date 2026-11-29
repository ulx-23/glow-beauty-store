<?php $uri = uri_string(); ?>
<div class="glow-card p-3 mb-4">
    <div class="d-flex align-items-center gap-3 p-2 mb-2 border-bottom pb-3">
        <?php if (! empty($authUser['avatar'])): ?>
            <img src="<?= product_image_url($authUser['avatar']) ?>" alt="Avatar" width="52" height="52" class="rounded-circle object-fit-cover border">
        <?php else: ?>
            <div class="rounded-circle bg-soft-pink text-rose d-flex align-items-center justify-content-center fw-bold fs-5 flex-shrink-0" style="width: 52px; height: 52px;">
                <?= strtoupper(substr($authUser['name'] ?? 'G', 0, 1)) ?>
            </div>
        <?php endif; ?>
        <div class="min-w-0">
            <div class="fw-bold text-truncate"><?= esc($authUser['name'] ?? '') ?></div>
            <div class="small text-muted text-truncate"><?= esc($authUser['email'] ?? '') ?></div>
        </div>
    </div>

    <div class="nav flex-column nav-pills gap-1">
        <a href="<?= site_url('account/profile') ?>" class="nav-link rounded-3 <?= $uri === 'account' || $uri === 'account/profile' ? 'active bg-rose text-white' : 'text-dark' ?>" style="<?= ($uri === 'account' || $uri === 'account/profile') ? 'background: var(--glow-dark-rose);' : '' ?>">
            <i class="bi bi-person-heart me-2"></i>Profil &amp; Keamanan
        </a>
        <a href="<?= site_url('account/orders') ?>" class="nav-link rounded-3 <?= str_starts_with($uri, 'account/orders') ? 'active text-white' : 'text-dark' ?>" style="<?= str_starts_with($uri, 'account/orders') ? 'background: var(--glow-dark-rose);' : '' ?>">
            <i class="bi bi-bag-check me-2"></i>Riwayat Pesanan
        </a>
        <a href="<?= site_url('account/addresses') ?>" class="nav-link rounded-3 <?= str_starts_with($uri, 'account/addresses') ? 'active text-white' : 'text-dark' ?>" style="<?= str_starts_with($uri, 'account/addresses') ? 'background: var(--glow-dark-rose);' : '' ?>">
            <i class="bi bi-geo-alt me-2"></i>Buku Alamat
        </a>
        <a href="<?= site_url('account/notifications') ?>" class="nav-link rounded-3 <?= str_starts_with($uri, 'account/notifications') ? 'active text-white' : 'text-dark' ?>" style="<?= str_starts_with($uri, 'account/notifications') ? 'background: var(--glow-dark-rose);' : '' ?>">
            <i class="bi bi-bell me-2"></i>Notifikasi
            <?php if (! empty($unreadNotif)): ?>
                <span class="badge rounded-pill bg-danger float-end"><?= (int) $unreadNotif ?></span>
            <?php endif; ?>
        </a>
    </div>
</div>
