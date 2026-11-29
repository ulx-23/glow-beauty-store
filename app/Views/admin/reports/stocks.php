<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h6 class="fw-bold mb-0">Laporan Inventori &amp; Pergerakan Stok</h6>
            <div class="small text-muted">Ringkasan stok tersedia, stok menipis, habis, serta akumulasi stok masuk &amp; keluar</div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/reports/stocks?export=excel') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-light border rounded-3"><i class="bi bi-printer me-1"></i>Print / PDF</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead>
                <tr><th>SKU</th><th>Nama Produk</th><th>Kategori</th><th class="text-center">Total Masuk</th><th class="text-center">Total Keluar</th><th class="text-center">Stok Saat Ini</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><code><?= esc($r['sku']) ?></code></td>
                    <td class="fw-semibold"><?= esc($r['name']) ?></td>
                    <td><?= esc($r['category_name']) ?></td>
                    <td class="text-center text-success fw-semibold">+<?= (int) $r['total_in'] ?></td>
                    <td class="text-center text-danger fw-semibold">-<?= (int) $r['total_out'] ?></td>
                    <td class="text-center fw-bold"><?= (int) $r['stock'] ?></td>
                    <td>
                        <?php if ((int) $r['stock'] <= 0): ?>
                            <span class="badge rounded-pill bg-danger">Habis</span>
                        <?php elseif ((int) $r['stock'] <= (int) $r['low_stock_alert']): ?>
                            <span class="badge rounded-pill bg-warning text-dark">Menipis</span>
                        <?php else: ?>
                            <span class="badge rounded-pill bg-success-subtle text-success">Tersedia</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
