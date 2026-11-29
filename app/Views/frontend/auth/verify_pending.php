<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="glow-card p-4 p-md-5 text-center">
                    <div class="rounded-circle bg-soft-pink text-rose d-inline-flex align-items-center justify-content-center mb-3" style="width: 76px; height: 76px;">
                        <i class="bi bi-envelope-check-fill fs-1"></i>
                    </div>

                    <span class="glow-eyebrow mb-2">Satu Langkah Lagi</span>
                    <h1 class="font-serif-luxury h3 fw-bold mb-2">Verifikasi Email Anda</h1>
                    <p class="text-muted small mb-4">
                        Kami telah mengirimkan tautan aktivasi akun ke
                        <?php if (! empty($email)): ?>
                            <strong class="text-dark"><?= esc($email) ?></strong>.
                        <?php else: ?>
                            alamat email Anda.
                        <?php endif; ?>
                        Silakan buka kotak masuk (atau folder <strong>Spam / Promosi</strong>) dan klik tombol <strong>"Verifikasi &amp; Aktifkan Akun Saya"</strong> agar akun Anda aktif.
                    </p>

                    <div class="p-3.5 p-3 rounded-4 bg-cream border text-start mb-4">
                        <div class="small fw-bold mb-2"><i class="bi bi-arrow-repeat text-rose me-1"></i>Belum menerima email verifikasi?</div>
                        <form action="<?= site_url('resend-verification') ?>" method="post" class="row g-2">
                            <?= csrf_field() ?>
                            <div class="col-sm-8">
                                <input type="email" name="email" value="<?= esc($email) ?>" class="form-control form-control-sm" placeholder="Masukkan email pendaftaran Anda" required>
                            </div>
                            <div class="col-sm-4 d-grid">
                                <button type="submit" class="btn btn-sm btn-glow">Kirim Ulang</button>
                            </div>
                        </form>
                    </div>

                    <div class="small">
                        Sudah klik link verifikasi? <a href="<?= site_url('login') ?>" class="fw-bold">Masuk ke Akun Sekarang &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
