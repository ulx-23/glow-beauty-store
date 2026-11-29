<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('admin/reports/products?sort=bestseller') ?>" class="btn btn-sm rounded-pill <?= $sort === 'bestseller' ? 'btn-adm-primary' : 'btn-light border' ?>">Produk Terlaris</a>
            <a href="<?= site_url('admin/reports/products?sort=revenue') ?>" class="btn btn-sm rounded-pill <?= $sort === 'revenue' ? 'btn-adm-primary' : 'btn-light border' ?>">Pendapatan Tertinggi</a>
            <a href="<?= site_url('admin/reports/products?sort=slow') ?>" class="btn btn-sm rounded-pill <?= $sort === 'slow' ? 'btn-adm-primary' : 'btn-light border' ?>">Kurang Diminati</a>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/reports/products?sort=' . urlencode($sort) . '&export=excel') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-light border rounded-3"><i class="bi bi-printer me-1"></i>Print / PDF</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead>
                <tr><th>#</th><th>SKU</th><th>Nama Produk</th><th>Kategori &amp; Brand</th><th class="text-center">Unit Terjual</th><th class="text-end">Total Pendapatan Lunas</th><th class="text-center">Stok Sisa</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $idx => $r): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><code><?= esc($r['sku']) ?></code></td>
                    <td class="fw-bold"><?= esc($r['name']) ?></td>
                    <td><?= esc($r['category_name']) ?> &bull; <span style="color:var(--adm-rose-gold);"><?= esc($r['brand_name']) ?></span></td>
                    <td class="text-center"><span class="badge rounded-pill bg-soft-pink text-rose"><?= (int) $r['qty_sold'] ?> pcs</span></td>
                    <td class="text-end fw-bold" style="color:var(--adm-dark-rose);"><?= format_rupiah($r['total_revenue']) ?></td>
                    <td class="text-center"><?= (int) $r['stock'] ?> pcs</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
