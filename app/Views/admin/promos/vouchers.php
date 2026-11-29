<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Buat Kode Voucher Diskon Baru</h6>
            <form action="<?= site_url('admin/promos/vouchers/store') ?>" method="post" class="row g-2">
                <?= csrf_field() ?>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold mb-1">Kode Voucher</label>
                    <input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="GLOW25" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label small fw-semibold mb-1">Nama Voucher</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Diskon Payday 25%" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Tipe Diskon</label>
                    <select name="discount_type" class="form-select form-select-sm">
                        <option value="percentage">Persentase (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Nilai Diskon</label>
                    <input type="number" name="discount_value" class="form-control form-control-sm" required min="1">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Min. Pembelian (Rp)</label>
                    <input type="number" name="min_purchase" value="150000" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Maks. Potongan (Rp)</label>
                    <input type="number" name="max_discount" class="form-control form-control-sm" placeholder="Opsional">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Cakupan</label>
                    <select name="scope_type" class="form-select form-select-sm">
                        <option value="all">Semua Produk</option>
                        <option value="category">Kategori</option>
                        <option value="product">Produk</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Kategori</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">- Semua -</option>
                        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Produk</label>
                    <select name="product_id" class="form-select form-select-sm">
                        <option value="">- Semua -</option>
                        <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc(character_limiter($p['name'], 22)) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Kuota Total</label>
                    <input type="number" name="usage_limit" value="100" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Batas / Pelanggan</label>
                    <input type="number" name="per_user_limit" value="1" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Mulai Aktif</label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Berakhir</label>
                    <input type="date" name="end_date" value="<?= date('Y-m-d', strtotime('+60 days')) ?>" class="form-control form-control-sm" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Keterangan Syarat</label>
                    <input type="text" name="description" class="form-control form-control-sm">
                </div>
                <input type="hidden" name="is_active" value="1">
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-sm btn-adm-primary w-100 py-2">Simpan Kode Voucher</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Daftar Seluruh Voucher (<?= count($vouchers) ?>)</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead><tr><th>Kode</th><th>Nilai &amp; Min. Belanja</th><th>Cakupan</th><th>Pemakaian</th><th>Periode</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($vouchers as $v): ?>
                        <tr>
                            <td><span class="badge rounded-pill" style="background:var(--adm-dark-rose);"><?= esc($v['code']) ?></span><div class="text-muted mt-1" style="font-size:0.72rem;"><?= esc($v['name']) ?></div></td>
                            <td>
                                <strong><?= $v['discount_type'] === 'percentage' ? (float) $v['discount_value'] . '%' : format_rupiah($v['discount_value']) ?></strong>
                                <div class="text-muted" style="font-size:0.72rem;">Min. <?= format_rupiah($v['min_purchase']) ?></div>
                            </td>
                            <td><?= esc(ucfirst($v['scope_type'])) ?></td>
                            <td><?= (int) $v['used_count'] ?> / <?= $v['usage_limit'] ?: '&infin;' ?></td>
                            <td class="text-muted" style="font-size:0.73rem;"><?= date('d M', strtotime($v['start_date'])) ?> – <?= date('d M Y', strtotime($v['end_date'])) ?></td>
                            <td><?= (int) $v['is_active'] === 1 ? '<span class="badge bg-success-subtle text-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <form action="<?= site_url('admin/promos/vouchers/' . (int) $v['id'] . '/toggle') ?>" method="post" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-light border py-0 px-2"><i class="bi bi-power"></i></button></form>
                                <form action="<?= site_url('admin/promos/vouchers/' . (int) $v['id'] . '/delete') ?>" method="post" class="d-inline js-confirm-form" data-confirm="Hapus voucher ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bi bi-trash"></i></button></form>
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
