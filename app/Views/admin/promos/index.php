<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4 mb-4">
    <!-- Category Batch Discount -->
    <div class="col-lg-5">
        <div class="admin-card p-4 mb-4">
            <h6 class="fw-bold mb-2">Diskon Massal Berdasarkan Kategori</h6>
            <p class="small text-muted mb-3">Terapkan potongan harga persentase ke seluruh produk dalam satu kategori sekaligus (isi 0 untuk mereset diskon).</p>
            <form action="<?= site_url('admin/promos/category-discount') ?>" method="post" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-7">
                    <label class="form-label small fw-semibold mb-1">Kategori</label>
                    <select name="category_id" class="form-select form-select-sm" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-5">
                    <label class="form-label small fw-semibold mb-1">Diskon (%)</label>
                    <input type="number" name="discount_percent" value="15" min="0" max="90" class="form-control form-control-sm" required>
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-sm btn-adm-primary w-100">Terapkan Diskon Kategori</button>
                </div>
            </form>
        </div>

        <!-- Flash Sale / Scheduled Promo Coupon -->
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Buat Flash Sale / Promo Tanggal Tertentu</h6>
            <form action="<?= site_url('admin/promos/coupons/store') ?>" method="post" class="row g-2">
                <?= csrf_field() ?>
                <div class="col-5">
                    <label class="form-label small fw-semibold mb-1">Kode Promo</label>
                    <input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="FLASH1212" required>
                </div>
                <div class="col-7">
                    <label class="form-label small fw-semibold mb-1">Nama Kampanye</label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Twin Date Beauty Sale" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Tipe</label>
                    <select name="discount_type" class="form-select form-select-sm">
                        <option value="percentage">Persentase (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Nilai</label>
                    <input type="number" name="discount_value" class="form-control form-control-sm" required min="1">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Min. Belanja</label>
                    <input type="number" name="min_purchase" value="150000" class="form-control form-control-sm">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Kuota</label>
                    <input type="number" name="quota" value="200" class="form-control form-control-sm">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Mulai</label>
                    <input type="date" name="valid_from" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold mb-1">Berakhir</label>
                    <input type="date" name="valid_until" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" class="form-control form-control-sm" required>
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-sm btn-adm-primary w-100">Aktifkan Kampanye Promo</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Active Campaigns + Product Discount/Featured Quick Manager -->
    <div class="col-lg-7">
        <div class="admin-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Kampanye Flash Sale &amp; Kupon Aktif</h6>
                <a href="<?= site_url('admin/vouchers') ?>" class="btn btn-sm btn-adm-outline py-1 px-3">Kelola Voucher &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle small">
                    <thead><tr><th>Kode</th><th>Kampanye</th><th>Potongan</th><th>Periode</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($coupons as $cp): ?>
                        <tr>
                            <td><span class="badge rounded-pill" style="background:var(--adm-rose-gold);color:#fff;"><?= esc($cp['code']) ?></span></td>
                            <td class="fw-semibold"><?= esc($cp['title']) ?></td>
                            <td><?= $cp['discount_type'] === 'percentage' ? (float) $cp['discount_value'] . '%' : format_rupiah($cp['discount_value']) ?></td>
                            <td class="text-muted"><?= date('d M', strtotime($cp['valid_from'])) ?> – <?= date('d M Y', strtotime($cp['valid_until'])) ?></td>
                            <td class="text-end">
                                <form action="<?= site_url('admin/promos/coupons/' . (int) $cp['id'] . '/delete') ?>" method="post" class="d-inline js-confirm-form" data-confirm="Hapus kampanye kupon ini?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Pengaturan Diskon Produk, Unggulan &amp; Rekomendasi</h6>
            <div class="table-responsive" style="max-height: 410px; overflow-y: auto;">
                <table class="table table-sm align-middle small">
                    <thead><tr><th>Produk</th><th class="text-end">Harga Normal</th><th>Harga Diskon &amp; Kurasi</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($p['name']) ?></td>
                            <td class="text-end"><?= format_rupiah($p['normal_price']) ?></td>
                            <td style="min-width: 280px;">
                                <form action="<?= site_url('admin/promos/product-flags/' . (int) $p['id']) ?>" method="post" class="d-flex align-items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="number" name="discount_price" value="<?= ! empty($p['discount_price']) ? (int) $p['discount_price'] : '' ?>" class="form-control form-control-sm" style="width:110px;" placeholder="Harga Diskon">
                                    <div class="form-check mb-0" title="Produk Unggulan">
                                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" <?= ! empty($p['is_featured']) ? 'checked' : '' ?>>
                                        <label class="small">Unggulan</label>
                                    </div>
                                    <div class="form-check mb-0" title="Rekomendasi">
                                        <input class="form-check-input" type="checkbox" name="is_recommended" value="1" <?= ! empty($p['is_recommended']) ? 'checked' : '' ?>>
                                        <label class="small">Rekom</label>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-adm-primary py-0.5 py-1 px-2">Simpan</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
