<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="glow-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-key-fill fs-1 text-rose"></i>
                        <h1 class="font-serif-luxury h4 fw-bold mt-2">Lupa Password?</h1>
                        <p class="small text-muted">Masukkan email akun Anda untuk menerima tautan pengaturan ulang password.</p>
                    </div>
                    <form action="<?= site_url('forgot-password') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat Email Terdaftar</label>
                            <input type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="nama@email.com" required>
                        </div>
                        <button type="submit" class="btn btn-glow w-100 py-2.5">Kirim Tautan Reset</button>
                    </form>
                    <div class="text-center small mt-4">
                        <a href="<?= site_url('login') ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke halaman Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
