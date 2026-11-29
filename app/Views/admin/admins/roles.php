<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0">Matriks Role-Based Access Control (RBAC)</h6>
            <div class="small text-muted">Atur hak akses modul untuk Super Admin, Admin, Staff Produk, Staff Pesanan, dan Staff Keuangan</div>
        </div>
    </div>

    <form action="<?= site_url('admin/roles/update') ?>" method="post">
        <?= csrf_field() ?>
        <div class="table-responsive mb-3">
            <table class="table table-bordered align-middle small">
                <thead>
                    <tr>
                        <th>Modul Sistem</th>
                        <?php foreach ($roles as $r): ?>
                            <th class="text-center"><?= esc($r['name']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($modules as $mKey => $mLabel): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($mLabel) ?></td>
                        <?php foreach ($roles as $r):
                            $checked = in_array($mKey, $r['perm_list'], true);
                            $locked  = ($r['slug'] === 'superadmin' || $mKey === 'dashboard');
                        ?>
                        <td class="text-center">
                            <input type="checkbox"
                                   class="form-check-input"
                                   name="perms[<?= esc($r['slug']) ?>][]"
                                   value="<?= esc($mKey) ?>"
                                   <?= $checked ? 'checked' : '' ?>
                                   <?= $locked || ($adminUser['role_slug'] ?? '') !== 'superadmin' ? 'disabled' : '' ?>>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (($adminUser['role_slug'] ?? '') === 'superadmin'): ?>
            <button type="submit" class="btn btn-sm btn-adm-primary px-4 py-2"><i class="bi bi-shield-check me-1"></i>Simpan Matriks Hak Akses</button>
        <?php else: ?>
            <div class="small text-muted">Hanya Super Admin yang dapat mengubah matriks izin.</div>
        <?php endif; ?>
    </form>
</div>
<?= $this->endSection() ?>
