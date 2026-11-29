<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="glow-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="glow-brand-mark mb-2">G</span>
                        <h1 class="font-serif-luxury h3 fw-bold mb-1">Selamat Datang Kembali</h1>
                        <p class="small text-muted">Masuk untuk melanjutkan pengalaman belanja kecantikanmu</p>
                    </div>

                    <?php if ($unverifiedEmail = session()->getFlashdata('unverified_email')): ?>
                        <div class="p-3 rounded-4 bg-cream border mb-4 text-center">
                            <div class="small fw-semibold text-rose mb-2">
                                <i class="bi bi-envelope-exclamation me-1"></i>Belum menerima link aktivasi untuk <strong><?= esc($unverifiedEmail) ?></strong>?
                            </div>
                            <form action="<?= site_url('resend-verification') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="email" value="<?= esc($unverifiedEmail) ?>">
                                <button type="submit" class="btn btn-sm btn-glow-outline py-1.5 px-3">
                                    <i class="bi bi-send me-1"></i>Kirim Ulang Email Verifikasi
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <form action="<?= site_url('login') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat Email</label>
                            <input type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="nama@email.com" required autofocus>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label class="form-label small fw-semibold">Password</label>
                                <a href="<?= site_url('forgot-password') ?>" class="small">Lupa password?</a>
                            </div>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        </div>

                        <button type="submit" class="btn btn-glow w-100 py-2.5 mt-2">Masuk Sekarang</button>
                    </form>

                    <div class="text-center small mt-4 pt-3 border-top">
                        Belum memiliki akun? <a href="<?= site_url('register') ?>" class="fw-bold">Daftar Gratis</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
