<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="glow-card p-4 p-md-5">
                    <h1 class="font-serif-luxury h4 fw-bold mb-2 text-center">Atur Password Baru</h1>
                    <p class="small text-muted text-center mb-4">Akun: <strong><?= esc($email) ?></strong></p>
                    <form action="<?= site_url('reset-password') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="token" value="<?= esc($token) ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password Baru</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirm" class="form-control" required minlength="8">
                        </div>
                        <button type="submit" class="btn btn-glow w-100 py-2.5">Simpan Password Baru</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
