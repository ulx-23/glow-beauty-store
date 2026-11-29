<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <form action="<?= site_url('admin/logs') ?>" method="get" class="row g-2 align-items-end mb-4">
        <div class="col-md-4">
            <label class="form-label small text-muted mb-1">Cari Aksi / Deskripsi / Pengguna</label>
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" placeholder="Contoh: login, order, stock...">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Role</label>
            <select name="role" class="form-select form-select-sm">
                <option value="">Semua Role</option>
                <?php foreach (['superadmin','admin','staff_produk','staff_pesanan','staff_keuangan','customer','webhook'] as $rl): ?>
                    <option value="<?= $rl ?>" <?= $filters['role'] === $rl ? 'selected' : '' ?>><?= esc($rl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" value="<?= esc($filters['date_from']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Sampai</label>
            <input type="date" name="date_to" value="<?= esc($filters['date_to']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-sm btn-dark rounded-3">Filter Log</button>
        </div>
    </form>

    <?php if (empty($logs)): ?>
        <div class="adm-empty-state"><i class="bi bi-clock-history"></i><div class="small">Belum ada catatan log aktivitas pada filter ini.</div></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Kode Aksi</th><th>Rincian Aktivitas</th><th>IP Address</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $lg): ?>
                    <tr>
                        <td class="text-muted text-nowrap"><?= date('d M Y, H:i:s', strtotime($lg['created_at'])) ?></td>
                        <td><?= esc($lg['user_name'] ?: 'Sistem / Publik') ?></td>
                        <td><span class="badge rounded-pill bg-light text-dark border"><?= esc($lg['role'] ?: '-') ?></span></td>
                        <td><code><?= esc($lg['action']) ?></code></td>
                        <td><?= esc($lg['description']) ?></td>
                        <td class="text-muted"><code><?= esc($lg['ip_address']) ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $pager->links('default', 'glow_pager') ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
