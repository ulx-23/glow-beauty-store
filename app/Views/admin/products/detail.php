<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= site_url('admin/products') ?>" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Data Produk</a>
    <div class="d-flex gap-2">
        <a href="<?= site_url('product/' . esc($product['slug'])) ?>" target="_blank" class="btn btn-sm btn-adm-outline"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat di Storefront</a>
        <a href="<?= site_url('admin/products/' . (int) $product['id'] . '/edit') ?>" class="btn btn-sm btn-adm-primary"><i class="bi bi-pencil me-1"></i>Edit Produk</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4 mb-4">
            <img src="<?= product_image_url($product['primary_image'] ?? null) ?>" class="w-100 rounded-4 object-fit-cover border mb-3" style="aspect-ratio:1/1;" alt="">
            <?php if (count($images) > 1): ?>
                <div class="d-flex gap-2 flex-wrap">
                    <?php foreach ($images as $im): ?>
                        <img src="<?= product_image_url($im['image_path']) ?>" width="58" height="58" class="rounded-3 object-fit-cover border" alt="">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4 mb-4">
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge rounded-pill bg-soft-pink text-rose"><?= esc($product['brand_name']) ?></span>
                <span class="badge rounded-pill bg-light text-dark border"><?= esc($product['category_name']) ?></span>
                <span class="badge rounded-pill <?= $product['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= esc($product['status']) ?></span>
            </div>
            <h4 class="fw-bold mb-2"><?= esc($product['name']) ?></h4>
            <div class="small text-muted mb-3">
                SKU: <code><?= esc($product['sku']) ?></code>
                <?php if (! empty($product['barcode'])): ?> &bull; Barcode: <code><?= esc($product['barcode']) ?></code><?php endif; ?>
                <?php if (! empty($product['bpom_number'])): ?> &bull; BPOM: <strong><?= esc($product['bpom_number']) ?></strong><?php endif; ?>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-3"><div class="p-3 rounded-3 bg-light"><div class="small text-muted">Harga Normal</div><div class="fw-bold"><?= format_rupiah($product['normal_price']) ?></div></div></div>
                <div class="col-sm-3"><div class="p-3 rounded-3 bg-light"><div class="small text-muted">Harga Diskon</div><div class="fw-bold text-rose"><?= $product['discount_price'] ? format_rupiah($product['discount_price']) : '-' ?></div></div></div>
                <div class="col-sm-3"><div class="p-3 rounded-3 bg-light"><div class="small text-muted">Stok Tersedia</div><div class="fw-bold"><?= (int) $product['stock'] ?> pcs</div></div></div>
                <div class="col-sm-3"><div class="p-3 rounded-3 bg-light"><div class="small text-muted">Unit Terjual</div><div class="fw-bold"><?= (int) $product['sold_count'] ?> pcs</div></div></div>
            </div>

            <p class="small mb-0"><?= nl2br(esc($product['description'])) ?></p>
        </div>

        <div class="admin-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Daftar Varian (<?= count($variants) ?>)</h6>
            <?php if (empty($variants)): ?>
                <div class="small text-muted">Produk ini tidak memiliki varian khusus.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm small">
                        <thead><tr><th>Tipe</th><th>Nama Varian</th><th>SKU</th><th class="text-end">Harga</th><th class="text-center">Stok</th></tr></thead>
                        <tbody>
                            <?php foreach ($variants as $v): if ((int) $v['is_active'] !== 1) continue; ?>
                            <tr>
                                <td><?= esc($v['variant_type']) ?></td>
                                <td class="fw-semibold"><?= esc($v['variant_name']) ?></td>
                                <td><code><?= esc($v['sku']) ?></code></td>
                                <td class="text-end"><?= $v['price'] ? format_rupiah($v['price']) : format_rupiah($product['normal_price']) ?></td>
                                <td class="text-center"><?= (int) $v['stock'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Riwayat Pergerakan Stok Produk Ini</h6>
            <?php if (empty($movements)): ?>
                <div class="small text-muted">Belum ada catatan pergerakan stok.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm small">
                        <thead><tr><th>Waktu</th><th>Tipe</th><th>Qty</th><th>Sebelum → Sesudah</th><th>Alasan</th></tr></thead>
                        <tbody>
                            <?php foreach ($movements as $m): ?>
                            <tr>
                                <td><?= date('d M Y H:i', strtotime($m['created_at'])) ?></td>
                                <td><span class="badge rounded-pill <?= $m['movement_type'] === 'in' ? 'bg-success-subtle text-success' : ($m['movement_type'] === 'out' ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info-emphasis') ?>"><?= strtoupper($m['movement_type']) ?></span></td>
                                <td class="fw-bold"><?= (int) $m['quantity'] ?></td>
                                <td><?= (int) $m['stock_before'] ?> → <strong><?= (int) $m['stock_after'] ?></strong></td>
                                <td><?= esc($m['reason']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
