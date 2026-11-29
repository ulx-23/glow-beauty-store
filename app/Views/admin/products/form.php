<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php $isEdit = ! empty($product); ?>

<div class="mb-3">
    <a href="<?= site_url('admin/products') ?>" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Data Produk</a>
</div>

<form action="<?= $isEdit ? site_url('admin/products/' . (int) $product['id'] . '/update') : site_url('admin/products/store') ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="admin-card p-4 mb-4">
                <h6 class="fw-bold mb-3">Informasi Utama Produk</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Produk Kosmetik <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="<?= old('name', $product['name'] ?? '') ?>" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">SKU Unik <span class="text-danger">*</span></label>
                        <input type="text" name="sku" value="<?= old('sku', $product['sku'] ?? 'GBS-' . rand(100, 999)) ?>" class="form-control text-uppercase" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Barcode / EAN</label>
                        <input type="text" name="barcode" value="<?= old('barcode', $product['barcode'] ?? '') ?>" class="form-control" placeholder="8997026...">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                        <input type="text" name="short_description" value="<?= old('short_description', $product['short_description'] ?? '') ?>" class="form-control" maxlength="300">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskripsi Lengkap <span class="text-danger">*</span></label>
                        <textarea name="description" rows="4" class="form-control" required><?= old('description', $product['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Komposisi / Ingredients</label>
                        <textarea name="ingredients" rows="3" class="form-control"><?= old('ingredients', $product['ingredients'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Cara Pemakaian</label>
                        <textarea name="how_to_use" rows="3" class="form-control"><?= old('how_to_use', $product['how_to_use'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Variants Manager -->
            <div class="admin-card p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Varian Produk (Shade / Ukuran / Paket)</h6>
                    <button type="button" class="btn btn-sm btn-adm-outline py-1 px-3" id="btnAddVariantRow"><i class="bi bi-plus-lg me-1"></i>Tambah Varian</button>
                </div>

                <div id="variantRowsContainer" class="d-grid gap-2">
                    <?php foreach ($variants as $v): if ((int) $v['is_active'] !== 1) continue; ?>
                    <div class="row g-2 align-items-center border rounded-3 p-2 bg-light js-var-row">
                        <input type="hidden" name="variant_id[]" value="<?= (int) $v['id'] ?>">
                        <div class="col-md-2"><input type="text" name="variant_type[]" value="<?= esc($v['variant_type']) ?>" class="form-control form-control-sm" placeholder="Tipe"></div>
                        <div class="col-md-3"><input type="text" name="variant_name[]" value="<?= esc($v['variant_name']) ?>" class="form-control form-control-sm" placeholder="Nama Varian"></div>
                        <div class="col-md-2"><input type="text" name="variant_sku[]" value="<?= esc($v['sku']) ?>" class="form-control form-control-sm" placeholder="SKU"></div>
                        <div class="col-md-2"><input type="number" name="variant_price[]" value="<?= esc($v['price']) ?>" class="form-control form-control-sm" placeholder="Harga"></div>
                        <div class="col-md-2"><input type="number" name="variant_discount[]" value="<?= esc($v['discount_price']) ?>" class="form-control form-control-sm" placeholder="Diskon"></div>
                        <div class="col-md-1 d-flex gap-1">
                            <input type="number" name="variant_stock[]" value="<?= (int) $v['stock'] ?>" class="form-control form-control-sm px-1" placeholder="Stok">
                            <input type="hidden" name="variant_color[]" value="<?= esc($v['color_hex'] ?? '') ?>">
                            <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="this.closest('.js-var-row').remove()"><i class="bi bi-x"></i></button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Multi Image Upload + Live Preview -->
            <div class="admin-card p-4">
                <h6 class="fw-bold mb-2">Galeri Foto Produk (Multi-Upload &amp; Live Preview)</h6>
                <input type="file" name="images[]" id="productImagesInput" multiple accept=".jpg,.jpeg,.png,.webp" class="form-control mb-2">
                <div class="small text-muted mb-3">Format: JPG, PNG, WEBP (Maks. 4MB per foto).</div>

                <!-- Client-Side Preview Before Upload -->
                <div id="newImagePreviewBox" class="d-flex flex-wrap gap-2 mb-3"></div>

                <?php if (! empty($images)): ?>
                <div class="small fw-semibold text-muted mb-2">Foto Tersimpan:</div>
                <div class="d-flex flex-wrap gap-3">
                    <?php foreach ($images as $im): ?>
                    <div class="border rounded-3 p-2 text-center bg-light" style="width: 132px;">
                        <img src="<?= product_image_url($im['image_path']) ?>" width="112" height="112" class="rounded-2 object-fit-cover mb-2" alt="">
                        <?php if ((int) $im['is_primary'] === 1): ?>
                            <span class="badge bg-success d-block mb-1">Foto Utama</span>
                        <?php else: ?>
                            <button type="submit" formnovalidate formaction="<?= site_url('admin/products/images/' . (int) $im['id'] . '/primary') ?>" class="btn btn-outline-dark btn-sm w-100 py-0 mb-1" style="font-size:0.72rem;">Jadikan Utama</button>
                        <?php endif; ?>
                        <button type="submit" formnovalidate formaction="<?= site_url('admin/products/images/' . (int) $im['id'] . '/delete') ?>" class="btn btn-sm btn-outline-danger w-100 py-0" style="font-size:0.72rem;" onclick="return confirm('Hapus foto ini?')">Hapus</button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-card p-4">
                <h6 class="fw-bold mb-3">Harga, Stok &amp; Klasifikasi</h6>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= (int) old('category_id', $product['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Brand Kosmetik <span class="text-danger">*</span></label>
                    <select name="brand_id" class="form-select" required>
                        <?php foreach ($brands as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= (int) old('brand_id', $product['brand_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Kulit</label>
                    <select name="skin_type" class="form-select">
                        <?php foreach ($skinTypes as $st): ?>
                            <option value="<?= esc($st) ?>" <?= old('skin_type', $product['skin_type'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nomor Registrasi BPOM</label>
                    <input type="text" name="bpom_number" value="<?= old('bpom_number', $product['bpom_number'] ?? '') ?>" class="form-control" placeholder="NA1825xxxxxxx">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Harga Normal (Rp)</label>
                        <input type="number" name="normal_price" value="<?= old('normal_price', isset($product['normal_price']) ? (int) $product['normal_price'] : '') ?>" class="form-control" required min="1000">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Harga Diskon (Rp)</label>
                        <input type="number" name="discount_price" value="<?= old('discount_price', ! empty($product['discount_price']) ? (int) $product['discount_price'] : '') ?>" class="form-control" placeholder="Opsional">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Stok</label>
                        <input type="number" name="stock" value="<?= old('stock', $product['stock'] ?? 25) ?>" class="form-control" required min="0">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Min. Alert</label>
                        <input type="number" name="low_stock_alert" value="<?= old('low_stock_alert', $product['low_stock_alert'] ?? 10) ?>" class="form-control" min="1">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Berat (gr)</label>
                        <input type="number" name="weight_gram" value="<?= old('weight_gram', $product['weight_gram'] ?? 150) ?>" class="form-control" required min="10">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Produk</label>
                    <select name="status" class="form-select">
                        <?php $stVal = old('status', $product['status'] ?? 'active'); ?>
                        <option value="active" <?= $stVal === 'active' ? 'selected' : '' ?>>Aktif (Tampil di Toko)</option>
                        <option value="draft" <?= $stVal === 'draft' ? 'selected' : '' ?>>Nonaktif / Draft</option>
                        <option value="out_of_stock" <?= $stVal === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                    </select>
                </div>

                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="chkFeat" <?= ! empty($product['is_featured']) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="chkFeat">Produk Unggulan</label>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_new" value="1" id="chkNew" <?= ($product['is_new'] ?? 1) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="chkNew">Produk Terbaru</label>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="is_recommended" value="1" id="chkRec" <?= ! empty($product['is_recommended']) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="chkRec">Produk Rekomendasi Editor</label>
                </div>

                <button type="submit" class="btn btn-adm-primary w-100 py-2.5 py-2">
                    <i class="bi bi-check2-circle me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Produk Baru' ?>
                </button>
            </div>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('btnAddVariantRow')?.addEventListener('click', () => {
    const container = document.getElementById('variantRowsContainer');
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center border rounded-3 p-2 bg-light js-var-row';
    row.innerHTML = `
        <input type="hidden" name="variant_id[]" value="0">
        <div class="col-md-2"><input type="text" name="variant_type[]" value="Ukuran" class="form-control form-control-sm" placeholder="Tipe"></div>
        <div class="col-md-3"><input type="text" name="variant_name[]" class="form-control form-control-sm" placeholder="Nama Varian"></div>
        <div class="col-md-2"><input type="text" name="variant_sku[]" class="form-control form-control-sm" placeholder="SKU"></div>
        <div class="col-md-2"><input type="number" name="variant_price[]" class="form-control form-control-sm" placeholder="Harga"></div>
        <div class="col-md-2"><input type="number" name="variant_discount[]" class="form-control form-control-sm" placeholder="Diskon"></div>
        <div class="col-md-1 d-flex gap-1">
            <input type="number" name="variant_stock[]" value="20" class="form-control form-control-sm px-1" placeholder="Stok">
            <input type="hidden" name="variant_color[]" value="">
            <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="this.closest('.js-var-row').remove()"><i class="bi bi-x"></i></button>
        </div>
    `;
    container.appendChild(row);
});

document.getElementById('productImagesInput')?.addEventListener('change', function () {
    const box = document.getElementById('newImagePreviewBox');
    box.innerHTML = '';
    Array.from(this.files || []).forEach((file) => {
        const reader = new FileReader();
        reader.onload = (ev) => {
            const div = document.createElement('div');
            div.className = 'border rounded-3 p-1 bg-white';
            div.innerHTML = `<img src="${ev.target.result}" width="84" height="84" class="rounded-2 object-fit-cover" alt="Preview">`;
            box.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
});
</script>
<?= $this->endSection() ?>
