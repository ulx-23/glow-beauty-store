<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="glow-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="glow-eyebrow mb-2">Glow Beauty Member</span>
                        <h1 class="font-serif-luxury h3 fw-bold mb-1">Buat Akun Pelanggan</h1>
                        <p class="small text-muted">Daftar dengan email aktif — kami akan mengirimkan link verifikasi untuk mengaktifkan akun Anda.</p>
                    </div>

                    <form action="<?= site_url('register') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" name="name" value="<?= old('name') ?>" class="form-control" placeholder="Contoh: Alya Rahmawati" required minlength="3">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Alamat Email Aktif</label>
                                <input type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="nama@gmail.com" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nomor WhatsApp</label>
                                <input type="text" name="phone" value="<?= old('phone') ?>" class="form-control" placeholder="0812xxxxxxxx" required minlength="9">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required minlength="8">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Konfirmasi Password</label>
                                <input type="password" name="password_confirm" class="form-control" placeholder="Ulangi password" required minlength="8">
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-glow w-100 py-2.5">
                                    <i class="bi bi-envelope-check me-2"></i>Daftar &amp; Kirim Email Verifikasi
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="text-center small mt-4 pt-3 border-top">
                        Sudah punya akun? <a href="<?= site_url('login') ?>" class="fw-bold">Login di sini</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
