<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Inventory Summary KPIs -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="small text-muted">Total Stok Tersimpan</div><div class="fs-4 fw-bold mt-1"><?= number_format((int) ($invSummary['total_units'] ?? 0)) ?> pcs</div></div>
                <span class="kpi-icon kpi-icon-pink"><i class="bi bi-boxes"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="small text-muted">Stok Tersedia Aman</div><div class="fs-4 fw-bold text-success mt-1"><?= (int) ($invSummary['available_products'] ?? 0) ?> SKU</div></div>
                <span class="kpi-icon kpi-icon-green"><i class="bi bi-check2-circle"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="small text-muted">Stok Menipis (Restock)</div><div class="fs-4 fw-bold text-warning mt-1"><?= (int) ($invSummary['low_stock_products'] ?? 0) ?> SKU</div></div>
                <span class="kpi-icon kpi-icon-amber"><i class="bi bi-exclamation-triangle"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="small text-muted">Produk Habis (0)</div><div class="fs-4 fw-bold text-danger mt-1"><?= (int) ($invSummary['out_of_stock_products'] ?? 0) ?> SKU</div></div>
                <span class="kpi-icon kpi-icon-red"><i class="bi bi-x-octagon"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Stock Table & Adjustment -->
<div class="admin-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('admin/stocks') ?>" class="btn btn-sm rounded-pill <?= $filter === '' ? 'btn-adm-primary' : 'btn-light border' ?>">Semua Produk</a>
            <a href="<?= site_url('admin/stocks?filter=available') ?>" class="btn btn-sm rounded-pill <?= $filter === 'available' ? 'btn-success' : 'btn-light border' ?>">Stok Aman</a>
            <a href="<?= site_url('admin/stocks?filter=low') ?>" class="btn btn-sm rounded-pill <?= $filter === 'low' ? 'btn-warning' : 'btn-light border' ?>">Stok Menipis</a>
            <a href="<?= site_url('admin/stocks?filter=out') ?>" class="btn btn-sm rounded-pill <?= $filter === 'out' ? 'btn-danger' : 'btn-light border' ?>">Produk Habis</a>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/stocks/in') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-box-arrow-in-down me-1"></i>Catat Stok Masuk</a>
            <a href="<?= site_url('admin/stocks/out') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-box-arrow-up me-1"></i>Catat Stok Keluar</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>SKU</th>
                    <th>Indikator Stok</th>
                    <th>Penyesuaian Stok Fisik, Min. Alert &amp; Alasan Perubahan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= product_image_url($p['primary_image'] ?? null) ?>" width="40" height="40" class="rounded-2 object-fit-cover border" alt="">
                            <div>
                                <div class="fw-semibold"><?= esc($p['name']) ?></div>
                                <div class="text-muted" style="font-size:0.72rem;">Terjual: <?= (int) $p['sold_count'] ?> pcs</div>
                            </div>
                        </div>
                    </td>
                    <td><code><?= esc($p['sku']) ?></code></td>
                    <td>
                        <?php if ((int) $p['stock'] <= 0): ?>
                            <span class="badge rounded-pill bg-danger">Habis — Segera Restock!</span>
                        <?php elseif ((int) $p['stock'] <= (int) $p['low_stock_alert']): ?>
                            <span class="badge rounded-pill bg-warning text-dark">Menipis (<?= (int) $p['stock'] ?> / min <?= (int) $p['low_stock_alert'] ?>)</span>
                        <?php else: ?>
                            <span class="badge rounded-pill bg-success-subtle text-success">Tersedia (<?= (int) $p['stock'] ?> pcs)</span>
                        <?php endif; ?>
                    </td>
                    <td style="min-width: 430px;">
                        <form action="<?= site_url('admin/stocks/' . (int) $p['id'] . '/update') ?>" method="post" class="d-flex gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <input type="number" name="stock" value="<?= (int) $p['stock'] ?>" min="0" class="form-control form-control-sm" style="width:82px;" title="Stok Fisik">
                            <input type="number" name="low_stock_alert" value="<?= (int) $p['low_stock_alert'] ?>" min="1" class="form-control form-control-sm" style="width:70px;" title="Min. Alert">
                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan perubahan (mis. Stock Opname)" required>
                            <button type="submit" class="btn btn-sm btn-adm-primary py-1 px-3">Simpan</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Stock Movement Ledger -->
<div class="admin-card p-4">
    <h6 class="fw-bold mb-3">Riwayat Perubahan Stok Terbaru (Audit Ledger)</h6>
    <div class="table-responsive">
        <table class="table table-sm align-middle small">
            <thead>
                <tr><th>Tanggal</th><th>Produk</th><th>Tipe</th><th class="text-center">Qty</th><th class="text-center">Sebelum → Sesudah</th><th>Alasan Perubahan</th><th>Petugas</th></tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $m): ?>
                <tr>
                    <td class="text-muted"><?= date('d M Y, H:i', strtotime($m['created_at'])) ?></td>
                    <td class="fw-semibold"><?= esc($m['product_name']) ?></td>
                    <td>
                        <?php if ($m['movement_type'] === 'in'): ?>
                            <span class="badge rounded-pill bg-success-subtle text-success">STOK MASUK</span>
                        <?php elseif ($m['movement_type'] === 'out'): ?>
                            <span class="badge rounded-pill bg-danger-subtle text-danger">STOK KELUAR</span>
                        <?php else: ?>
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis">PENYESUAIAN</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center fw-bold"><?= (int) $m['quantity'] ?></td>
                    <td class="text-center"><?= (int) $m['stock_before'] ?> &rarr; <strong><?= (int) $m['stock_after'] ?></strong></td>
                    <td><?= esc($m['reason']) ?></td>
                    <td class="text-muted"><?= esc($m['actor_name'] ?: 'Sistem') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
