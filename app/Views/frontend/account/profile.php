<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <?= view('partials/account_sidebar') ?>
            </div>

            <div class="col-lg-9">
                <!-- Quick Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="glow-card p-3 text-center">
                            <div class="fs-4 fw-bold text-rose"><?= (int) $stats['total_orders'] ?></div>
                            <div class="small text-muted">Total Pesanan</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="glow-card p-3 text-center">
                            <div class="fs-4 fw-bold text-warning"><?= (int) $stats['active_orders'] ?></div>
                            <div class="small text-muted">Sedang Berjalan</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="glow-card p-3 text-center">
                            <div class="fs-4 fw-bold text-success"><?= (int) $stats['completed_orders'] ?></div>
                            <div class="small text-muted">Pesanan Selesai</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="glow-card p-3 text-center">
                            <div class="fs-4 fw-bold text-gold"><?= (int) $stats['addresses_count'] ?></div>
                            <div class="small text-muted">Alamat Tersimpan</div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile Card -->
                <div class="glow-card p-4 mb-4">
                    <h5 class="font-serif-luxury fw-bold mb-3">Informasi Profil Saya</h5>
                    <form action="<?= site_url('account/profile') ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" name="name" value="<?= esc($user['name']) ?>" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Alamat Email</label>
                                <input type="email" value="<?= esc($user['email']) ?>" class="form-control bg-light" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nomor WhatsApp</label>
                                <input type="text" name="phone" value="<?= esc($user['phone']) ?>" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Foto Profil (JPG/PNG/WEBP maks. 2MB)</label>
                                <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-glow btn-sm px-4">Simpan Perubahan Profil</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Change Password Card -->
                <div class="glow-card p-4">
                    <h5 class="font-serif-luxury fw-bold mb-3">Ganti Password</h5>
                    <form action="<?= site_url('account/password') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Password Saat Ini</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Password Baru</label>
                                <input type="password" name="new_password" class="form-control" minlength="8" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                                <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-glow-outline btn-sm px-4">Perbarui Password</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
