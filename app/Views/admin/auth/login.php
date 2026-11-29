<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle ?? 'Admin Console Login') ?></title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('glow_theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-bs-theme', theme);
            } catch (e) {}
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin-theme.css?v=2.1') ?>" rel="stylesheet">
</head>
<body class="admin-body d-flex align-items-center min-vh-100 position-relative">
<button type="button" class="adm-icon-action position-fixed top-0 end-0 m-3 js-theme-toggle" title="Ganti Mode Gelap / Terang" aria-label="Ganti Mode Gelap / Terang">
    <i class="bi bi-moon-stars"></i>
</button>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="admin-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="adm-logo-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.3rem;">G</span>
                    <div class="adm-brand-subtitle mb-1">ADMIN CONSOLE</div>
                    <h5 class="fw-bold mb-1">GLOW BEAUTY STORE</h5>
                    <p class="small text-muted mb-0">Masuk untuk mengelola operasional toko</p>
                </div>

                <?php if ($err = session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger py-2 small rounded-3 border-0"><?= esc($err) ?></div>
                <?php endif; ?>
                <?php if ($suc = session()->getFlashdata('success')): ?>
                    <div class="alert alert-success py-2 small rounded-3 border-0"><?= esc($suc) ?></div>
                <?php endif; ?>

                <form action="<?= site_url('admin/login') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Administrator / Staff</label>
                        <input type="email" name="email" value="<?= old('email') ?>" class="form-control rounded-3" placeholder="superadmin@glowbeautystore.id" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control rounded-3" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" class="btn btn-adm-primary w-100 py-2.5 py-2">Masuk ke Admin Console</button>
                </form>

                <div class="text-center mt-4 pt-3 border-top small">
                    <a href="<?= site_url('/') ?>" class="text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Halaman Toko</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    function syncIcons() {
        var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        document.querySelectorAll('.js-theme-toggle').forEach(function (btn) {
            btn.innerHTML = isDark ? '<i class="bi bi-sun-fill text-warning"></i>' : '<i class="bi bi-moon-stars"></i>';
            btn.setAttribute('title', isDark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap');
        });
    }
    syncIcons();
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-theme-toggle');
        if (!btn) return;
        var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        try { localStorage.setItem('glow_theme', next); } catch (_) {}
        syncIcons();
    });
})();
</script>
</body>
</html>
