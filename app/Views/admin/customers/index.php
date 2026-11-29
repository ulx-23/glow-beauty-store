<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form action="<?= site_url('admin/customers') ?>" method="get" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" value="<?= esc($q) ?>" class="form-control form-control-sm" style="width:240px;" placeholder="Cari nama, email, atau nomor telepon...">
            <select name="status" class="form-select form-select-sm" style="width:185px;">
                <option value="">Semua Status Akun</option>
                <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Aktif &amp; Terverifikasi</option>
                <option value="unverified" <?= ($statusFilter ?? '') === 'unverified' ? 'selected' : '' ?>>Belum Verifikasi Email</option>
                <option value="inactive" <?= ($statusFilter ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <button type="submit" class="btn btn-sm btn-dark rounded-3 px-3">Filter</button>
        </form>

        <a href="<?= site_url('admin/customers/export') ?>" class="btn btn-sm btn-adm-outline">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Data Pelanggan
        </a>
    </div>

    <?php if (empty($customers)): ?>
        <div class="adm-empty-state"><i class="bi bi-people"></i><div class="small">Tidak ditemukan pelanggan yang cocok.</div></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Nomor Telepon</th>
                        <th class="text-center">Jumlah Pesanan</th>
                        <th class="text-end">Total Belanja</th>
                        <th>Pesanan Terakhir</th>
                        <th>Bergabung</th>
                        <th>Status Akun</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2.5 gap-2">
                                <?php if (! empty($c['avatar'])): ?>
                                    <img src="<?= product_image_url($c['avatar']) ?>" class="adm-avatar" alt="">
                                <?php else: ?>
                                    <span class="adm-avatar"><?= strtoupper(substr($c['name'], 0, 1)) ?></span>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-bold"><?= esc($c['name']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= esc($c['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= esc($c['phone'] ?: '-') ?></td>
                        <td class="text-center"><span class="badge rounded-pill bg-light text-dark border"><?= (int) $c['total_orders'] ?></span></td>
                        <td class="text-end fw-bold" style="color:var(--adm-dark-rose);"><?= format_rupiah($c['total_spent']) ?></td>
                        <td class="text-muted"><?= ! empty($c['last_order_at']) ? date('d M Y', strtotime($c['last_order_at'])) : '-' ?></td>
                        <td class="text-muted"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                        <td>
                            <?php if (empty($c['email_verified_at'])): ?>
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Belum Verifikasi Email</span>
                            <?php elseif ((int) $c['is_active'] === 1): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success"><i class="bi bi-patch-check-fill me-1"></i>Aktif</span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-danger-subtle text-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/customers/' . (int) $c['id']) ?>" class="btn btn-sm btn-adm-outline py-1 px-2.5 px-2">Detail</a>
                            <form action="<?= site_url('admin/customers/' . (int) $c['id'] . '/toggle') ?>" method="post" class="d-inline js-confirm-form" data-confirm="Ubah status aktif akun pelanggan ini?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-light border rounded-3 py-1 px-2" title="Aktif/Nonaktifkan"><i class="bi bi-power"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $pager->links('default', 'glow_pager') ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
