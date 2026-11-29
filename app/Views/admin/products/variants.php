<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3" id="varFormTitle">Tambah / Edit Varian Produk</h6>
            <form action="<?= site_url('admin/variants/save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="vId" value="0">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Produk Induk</label>
                    <select name="product_id" id="vProd" class="form-select form-select-sm" required>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?> (<?= esc($p['sku']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Tipe Varian</label>
                        <input type="text" name="variant_type" id="vType" value="Shade" class="form-control form-control-sm" placeholder="Shade / Ukuran" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Nama Varian</label>
                        <input type="text" name="variant_name" id="vName" class="form-control form-control-sm" placeholder="01 Dusty Rose / 50 ml" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">SKU Varian</label>
                        <input type="text" name="sku" id="vSku" class="form-control form-control-sm text-uppercase" placeholder="Otomatis jika kosong">
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Warna Hex (Opsional)</label>
                        <input type="text" name="color_hex" id="vHex" class="form-control form-control-sm" placeholder="#C9728C">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Harga Normal</label>
                        <input type="number" name="price" id="vPrice" class="form-control form-control-sm" placeholder="Rp">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Harga Diskon</label>
                        <input type="number" name="discount_price" id="vDisc" class="form-control form-control-sm" placeholder="Rp">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Stok</label>
                        <input type="number" name="stock" id="vStock" value="25" min="0" class="form-control form-control-sm" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-sm btn-adm-primary w-100 py-2">Simpan Varian</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <form action="<?= site_url('admin/variants') ?>" method="get" class="d-flex flex-wrap gap-2 mb-3">
                <select name="product_id" class="form-select form-select-sm" style="width:220px;">
                    <option value="">Semua Produk</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $filters['product_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" style="width:200px;" placeholder="Cari varian / SKU...">
                <button type="submit" class="btn btn-sm btn-dark rounded-3 px-3">Filter</button>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead>
                        <tr><th>Produk</th><th>Varian</th><th>SKU</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($variants as $v): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($v['product_name']) ?></td>
                            <td>
                                <?php if (! empty($v['color_hex'])): ?>
                                    <span class="d-inline-block rounded-circle border me-1 align-middle" style="width:13px;height:13px;background:<?= esc($v['color_hex']) ?>;"></span>
                                <?php endif; ?>
                                <span class="text-muted"><?= esc($v['variant_type']) ?>:</span> <strong><?= esc($v['variant_name']) ?></strong>
                            </td>
                            <td><code><?= esc($v['sku']) ?></code></td>
                            <td class="text-end"><?= $v['discount_price'] ? format_rupiah($v['discount_price']) : ($v['price'] ? format_rupiah($v['price']) : '<span class="text-muted">Ikut Induk</span>') ?></td>
                            <td class="text-center"><span class="badge rounded-pill <?= (int) $v['stock'] <= 5 ? 'bg-warning text-dark' : 'bg-success-subtle text-success' ?>"><?= (int) $v['stock'] ?></span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-adm-outline py-0 px-2 js-edit-var"
                                        data-id="<?= (int) $v['id'] ?>"
                                        data-prod="<?= (int) $v['product_id'] ?>"
                                        data-type="<?= esc($v['variant_type']) ?>"
                                        data-name="<?= esc($v['variant_name']) ?>"
                                        data-sku="<?= esc($v['sku']) ?>"
                                        data-hex="<?= esc($v['color_hex'] ?? '') ?>"
                                        data-price="<?= esc($v['price'] ?? '') ?>"
                                        data-disc="<?= esc($v['discount_price'] ?? '') ?>"
                                        data-stock="<?= (int) $v['stock'] ?>"><i class="bi bi-pencil"></i></button>
                                <form action="<?= site_url('admin/variants/' . (int) $v['id'] . '/delete') ?>" method="post" class="d-inline js-confirm-form" data-confirm="Hapus varian ini?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= $pager->links('default', 'glow_pager') ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-edit-var').forEach((b) => {
    b.addEventListener('click', () => {
        document.getElementById('vId').value = b.dataset.id;
        document.getElementById('vProd').value = b.dataset.prod;
        document.getElementById('vType').value = b.dataset.type;
        document.getElementById('vName').value = b.dataset.name;
        document.getElementById('vSku').value = b.dataset.sku;
        document.getElementById('vHex').value = b.dataset.hex;
        document.getElementById('vPrice').value = b.dataset.price;
        document.getElementById('vDisc').value = b.dataset.disc;
        document.getElementById('vStock').value = b.dataset.stock;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});
</script>
<?= $this->endSection() ?>
