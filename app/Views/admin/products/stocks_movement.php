<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php $isIn = ($movementType === 'in'); ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">
                <i class="bi <?= $isIn ? 'bi-box-arrow-in-down text-success' : 'bi-box-arrow-up text-danger' ?> me-1"></i>
                <?= $isIn ? 'Catat Penerimaan Stok Masuk' : 'Catat Pengeluaran Stok Manual' ?>
            </h6>
            <form action="<?= site_url('admin/stocks/movement') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="movement_type" value="<?= $isIn ? 'in' : 'out' ?>">

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Produk</label>
                    <select name="product_id" class="form-select form-select-sm" required>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= esc($p['name']) ?> (Sisa: <?= (int) $p['stock'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jumlah Unit (pcs)</label>
                    <input type="number" name="quantity" value="10" min="1" class="form-control form-control-sm" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alasan Perubahan <span class="text-danger">*</span></label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="<?= $isIn ? 'Restock Supplier / Batch Baru BPOM' : 'Produk Rusak / Sample Tester / Retur Supplier' ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Tambahan</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Nomor PO / keterangan batch..."></textarea>
                </div>

                <button type="submit" class="btn btn-sm <?= $isIn ? 'btn-adm-primary' : 'btn-danger rounded-3' ?> w-100 py-2">
                    Simpan <?= $isIn ? 'Stok Masuk' : 'Stok Keluar' ?>
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h6 class="fw-bold mb-0">Riwayat <?= $isIn ? 'Stok Masuk' : 'Stok Keluar' ?></h6>
                <form action="<?= current_url() ?>" method="get" class="d-flex flex-wrap gap-2">
                    <input type="text" name="q" value="<?= esc(service('request')->getGet('q') ?? '') ?>" class="form-control form-control-sm" style="width:165px;" placeholder="Produk / alasan...">
                    <input type="date" name="date_from" value="<?= esc(service('request')->getGet('date_from') ?? '') ?>" class="form-control form-control-sm" style="width:135px;">
                    <input type="date" name="date_to" value="<?= esc(service('request')->getGet('date_to') ?? '') ?>" class="form-control form-control-sm" style="width:135px;">
                    <button type="submit" class="btn btn-sm btn-dark rounded-3 px-3">Filter</button>
                </form>
            </div>

            <?php if (empty($movements)): ?>
                <div class="adm-empty-state"><i class="bi bi-journal-text"></i><div class="small">Belum ada riwayat pada periode ini.</div></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead>
                            <tr><th>Tanggal</th><th>Produk</th><th class="text-center">Qty</th><th class="text-center">Stok</th><th>Alasan &amp; Catatan</th><th>Petugas</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movements as $m): ?>
                            <tr>
                                <td class="text-muted"><?= date('d M Y, H:i', strtotime($m['created_at'])) ?></td>
                                <td><div class="fw-semibold"><?= esc($m['product_name']) ?></div><div class="text-muted" style="font-size:0.72rem;"><?= esc($m['product_sku']) ?></div></td>
                                <td class="text-center fw-bold <?= $isIn ? 'text-success' : 'text-danger' ?>"><?= $isIn ? '+' : '-' ?><?= (int) $m['quantity'] ?></td>
                                <td class="text-center"><?= (int) $m['stock_before'] ?> &rarr; <strong><?= (int) $m['stock_after'] ?></strong></td>
                                <td>
                                    <div><?= esc($m['reason']) ?></div>
                                    <?php if (! empty($m['notes'])): ?><div class="text-muted" style="font-size:0.73rem;"><?= esc($m['notes']) ?></div><?php endif; ?>
                                </td>
                                <td class="text-muted"><?= esc($m['actor_name'] ?: 'Sistem') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?= $pager->links('default', 'glow_pager') ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
