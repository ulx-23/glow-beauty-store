<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Top Actions & Multi-Filter Card -->
<div class="admin-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0">Katalog Data Produk</h6>
            <div class="text-muted" style="font-size:0.75rem;">Kelola produk kosmetik, harga, varian, ekspor &amp; impor Excel</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= site_url('admin/products/export') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
            <button type="button" class="btn btn-sm btn-adm-outline" data-bs-toggle="modal" data-bs-target="#importProductModal"><i class="bi bi-upload me-1"></i>Import Excel/CSV</button>
            <a href="<?= site_url('admin/products/create') ?>" class="btn btn-sm btn-adm-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Produk</a>
        </div>
    </div>

    <form action="<?= site_url('admin/products') ?>" method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Pencarian</label>
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" placeholder="Nama produk, SKU, barcode...">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Kategori</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $filters['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Brand</label>
            <select name="brand_id" class="form-select form-select-sm">
                <option value="">Semua Brand</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= (int) $b['id'] ?>" <?= $filters['brand_id'] === (string) $b['id'] ? 'selected' : '' ?>><?= esc($b['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Kondisi Stok</label>
            <select name="stock_filter" class="form-select form-select-sm">
                <option value="">Semua Stok</option>
                <option value="available" <?= $filters['stock_filter'] === 'available' ? 'selected' : '' ?>>Stok Aman</option>
                <option value="low" <?= $filters['stock_filter'] === 'low' ? 'selected' : '' ?>>Stok Menipis</option>
                <option value="out" <?= $filters['stock_filter'] === 'out' ? 'selected' : '' ?>>Stok Habis (0)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>Nonaktif / Draft</option>
                <option value="out_of_stock" <?= $filters['status'] === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-sm btn-dark rounded-3">Filter</button>
        </div>
    </form>
</div>

<!-- Bulk Action + Products Table -->
<div class="admin-card p-4">
    <form action="<?= site_url('admin/products/bulk') ?>" method="post" id="bulkProductsForm" class="js-confirm-form" data-confirm="Terapkan aksi massal pada seluruh produk yang dicentang?">
        <?= csrf_field() ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <select name="bulk_action" class="form-select form-select-sm" style="width: 205px;" required>
                    <option value="">— Pilih Aksi Massal —</option>
                    <option value="active">Aktifkan Produk Terpilih</option>
                    <option value="draft">Nonaktifkan (Draft)</option>
                    <option value="out_of_stock">Tandai Stok Habis</option>
                    <option value="delete">Hapus Produk Terpilih</option>
                </select>
                <button type="submit" class="btn btn-sm btn-adm-outline py-1 px-3">Terapkan</button>
            </div>
            <div class="small text-muted">Menampilkan <?= count($products) ?> produk pada halaman ini</div>
        </div>

        <?php if (empty($products)): ?>
            <div class="adm-empty-state"><i class="bi bi-box-seam"></i><div class="small">Tidak ada produk yang cocok dengan filter pencarian.</div></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead>
                        <tr>
                            <th style="width:34px;"><input type="checkbox" class="form-check-input" id="chkAllProducts"></th>
                            <th>Produk</th>
                            <th>SKU / Barcode</th>
                            <th>Kategori &amp; Brand</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Stok</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td><input type="checkbox" name="product_ids[]" value="<?= (int) $p['id'] ?>" class="form-check-input js-prod-chk"></td>
                            <td>
                                <div class="d-flex align-items-center gap-2.5 gap-2">
                                    <img src="<?= product_image_url($p['primary_image'] ?? null) ?>" width="46" height="46" class="rounded-3 object-fit-cover border flex-shrink-0" alt="">
                                    <div>
                                        <a href="<?= site_url('admin/products/' . (int) $p['id']) ?>" class="fw-bold text-dark text-decoration-none"><?= esc($p['name']) ?></a>
                                        <div class="d-flex gap-1 mt-0.5">
                                            <?php if (! empty($p['is_featured'])): ?><span class="badge bg-soft-pink text-rose" style="font-size:0.65rem;">Unggulan</span><?php endif; ?>
                                            <?php if (! empty($p['is_new'])): ?><span class="badge bg-info-subtle text-info-emphasis" style="font-size:0.65rem;">Terbaru</span><?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold"><code><?= esc($p['sku']) ?></code></div>
                                <?php if (! empty($p['barcode'])): ?><div class="text-muted" style="font-size:0.72rem;"><i class="bi bi-upc-scan me-1"></i><?= esc($p['barcode']) ?></div><?php endif; ?>
                            </td>
                            <td>
                                <div><?= esc($p['category_name']) ?></div>
                                <div class="fw-semibold" style="color:var(--adm-rose-gold);font-size:0.76rem;"><?= esc($p['brand_name']) ?></div>
                            </td>
                            <td class="text-end">
                                <?php if (! empty($p['discount_price']) && (float) $p['discount_price'] < (float) $p['normal_price']): ?>
                                    <div class="fw-bold" style="color:var(--adm-dark-rose);"><?= format_rupiah($p['discount_price']) ?></div>
                                    <div class="text-muted text-decoration-line-through" style="font-size:0.73rem;"><?= format_rupiah($p['normal_price']) ?></div>
                                <?php else: ?>
                                    <div class="fw-bold"><?= format_rupiah($p['normal_price']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ((int) $p['stock'] <= 0): ?>
                                    <span class="badge rounded-pill bg-danger">Habis (0)</span>
                                <?php elseif ((int) $p['stock'] <= (int) $p['low_stock_alert']): ?>
                                    <span class="badge rounded-pill bg-warning text-dark"><?= (int) $p['stock'] ?> pcs</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success"><?= (int) $p['stock'] ?> pcs</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= $p['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= esc($p['status']) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= site_url('admin/products/' . (int) $p['id']) ?>" class="btn btn-sm btn-light border rounded-3 py-1 px-2" title="Detail Produk"><i class="bi bi-eye"></i></a>
                                <a href="<?= site_url('admin/products/' . (int) $p['id'] . '/edit') ?>" class="btn btn-sm btn-adm-outline py-1 px-2" title="Edit"><i class="bi bi-pencil"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-3 py-1 px-2 js-single-del" data-id="<?= (int) $p['id'] ?>" title="Hapus"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </form>

    <form id="singleDeleteProductForm" method="post" class="d-none js-confirm-form" data-confirm="Hapus produk ini dari katalog?">
        <?= csrf_field() ?>
    </form>

    <?= $pager->links('default', 'glow_pager') ?>
</div>

<!-- Import Excel / CSV Modal -->
<div class="modal fade" id="importProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= site_url('admin/products/import') ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow-lg">
            <?= csrf_field() ?>
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold">Import Produk via Excel / CSV</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Unggah file <code>.csv</code> atau <code>.xls</code> dengan validasi otomatis SKU, harga, stok, kategori, dan brand.
                </p>
                <div class="mb-3">
                    <a href="<?= site_url('admin/products/import-template') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-download me-1"></i>Unduh Template Import (.csv)</a>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Pilih File Import</label>
                    <input type="file" name="import_file" accept=".csv,.xls" class="form-control form-control-sm" required>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-sm btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-adm-primary px-4">Mulai Import</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('chkAllProducts')?.addEventListener('change', function () {
    document.querySelectorAll('.js-prod-chk').forEach((c) => { c.checked = this.checked; });
});
document.querySelectorAll('.js-single-del').forEach((btn) => {
    btn.addEventListener('click', () => {
        const f = document.getElementById('singleDeleteProductForm');
        f.action = '<?= site_url('admin/products') ?>/' + btn.dataset.id + '/delete';
        f.requestSubmit();
    });
});
</script>
<?= $this->endSection() ?>
