<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h6 class="fw-bold mb-0">Laporan Pelanggan Berdasarkan Transaksi &amp; Loyalitas</h6>
            <div class="small text-muted">Menampilkan pelanggan aktif, frekuensi transaksi valid, dan nilai belanja lunas</div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/reports/customers?export=excel') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-light border rounded-3"><i class="bi bi-printer me-1"></i>Print / PDF</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead>
                <tr><th>#</th><th>Nama Pelanggan</th><th>Email &amp; Telepon</th><th class="text-center">Jumlah Transaksi</th><th class="text-end">Total Belanja Lunas</th><th>Transaksi Terakhir</th><th>Bergabung</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $idx => $r): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td class="fw-bold"><?= esc($r['name']) ?></td>
                    <td><?= esc($r['email']) ?><div class="text-muted" style="font-size:0.72rem;"><?= esc($r['phone'] ?: '-') ?></div></td>
                    <td class="text-center"><span class="badge rounded-pill bg-soft-pink text-rose"><?= (int) $r['tx_count'] ?>x</span></td>
                    <td class="text-end fw-bold" style="color:var(--adm-dark-rose);"><?= format_rupiah($r['total_spent']) ?></td>
                    <td class="text-muted"><?= $r['last_tx'] ? date('d M Y', strtotime($r['last_tx'])) : '-' ?></td>
                    <td class="text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
