<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Tambah Akun Admin / Staff</h6>
            <?php if (($adminUser['role_slug'] ?? '') !== 'superadmin'): ?>
                <div class="alert alert-warning small rounded-3 mb-0">Hanya <strong>Super Admin</strong> yang dapat membuat atau mengubah role akun staff/admin.</div>
            <?php else: ?>
                <form action="<?= site_url('admin/admins/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Kerja</label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Telepon</label>
                        <input type="text" name="phone" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Role Akses</label>
                        <select name="role_id" class="form-select form-select-sm">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int) $r['id'] ?>"><?= esc($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Awal</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-sm btn-adm-primary w-100 py-2">Buat Akun Staff / Admin</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Daftar Administrator &amp; Staff Operasional</h6>
                <a href="<?= site_url('admin/roles') ?>" class="btn btn-sm btn-adm-outline py-1 px-3"><i class="bi bi-shield-check me-1"></i>Atur Matriks Hak Akses</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead>
                        <tr><th>Nama &amp; Email</th><th>Role Saat Ini</th><th>Login Terakhir</th><th>Status</th><th class="text-end">Kontrol</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $ad): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= esc($ad['name']) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= esc($ad['email']) ?></div>
                            </td>
                            <td>
                                <?php if (($adminUser['role_slug'] ?? '') === 'superadmin' && (int) $adminUser['id'] !== (int) $ad['id']): ?>
                                    <form action="<?= site_url('admin/admins/' . (int) $ad['id'] . '/role') ?>" method="post" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <select name="role_id" class="form-select form-select-sm" style="width:155px;" onchange="this.form.submit()">
                                            <?php foreach ($roles as $r): ?>
                                                <option value="<?= (int) $r['id'] ?>" <?= (int) $ad['role_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-soft-pink text-rose"><?= esc($ad['role_name']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= $ad['last_login_at'] ? date('d M Y, H:i', strtotime($ad['last_login_at'])) : '-' ?></td>
                            <td><?= (int) $ad['is_active'] === 1 ? '<span class="badge bg-success-subtle text-success">Aktif</span>' : '<span class="badge bg-danger">Nonaktif</span>' ?></td>
                            <td class="text-end">
                                <?php if (($adminUser['role_slug'] ?? '') === 'superadmin' && (int) $adminUser['id'] !== (int) $ad['id']): ?>
                                    <form action="<?= site_url('admin/admins/' . (int) $ad['id'] . '/toggle') ?>" method="post" class="d-inline js-confirm-form" data-confirm="Ubah status aktif akun staff ini?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-light border rounded-3 py-1 px-2"><i class="bi bi-power"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
