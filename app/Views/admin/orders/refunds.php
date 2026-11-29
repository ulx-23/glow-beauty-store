<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Catat Pengembalian / Refund</h6>
            <form action="<?= site_url('admin/refunds/store') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Pesanan (Sudah Lunas)</label>
                    <select name="order_id" class="form-select form-select-sm" required>
                        <option value="">— Pilih Invoice —</option>
                        <?php foreach ($eligibleOrders as $eo): ?>
                            <option value="<?= (int) $eo['id'] ?>"><?= esc($eo['invoice_number']) ?> — <?= esc($eo['recipient_name']) ?> (<?= format_rupiah($eo['grand_total']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tipe Refund</label>
                        <select name="refund_type" class="form-select form-select-sm">
                            <option value="full">Refund Penuh</option>
                            <option value="partial">Refund Sebagian</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Nominal Refund (Rp)</label>
                        <input type="number" name="amount" min="1000" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alasan Pengembalian</label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Kemasan rusak saat pengiriman / retur" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Admin</label>
                    <textarea name="admin_notes" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="restock_items" value="1" id="chkRestock" checked>
                    <label class="form-check-label small" for="chkRestock">Kembalikan stok produk otomatis saat selesai</label>
                </div>
                <button type="submit" class="btn btn-sm btn-adm-primary w-100 py-2">Simpan Pengajuan Refund</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Daftar Pengembalian &amp; Refund</h6>
            <?php if (empty($refunds)): ?>
                <div class="adm-empty-state"><i class="bi bi-arrow-counterclockwise"></i><div class="small">Belum ada pengajuan pengembalian atau refund.</div></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead>
                            <tr><th>Kode Refund</th><th>Invoice &amp; Pelanggan</th><th class="text-end">Nominal</th><th>Alasan</th><th>Status &amp; Tindakan</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($refunds as $rf): ?>
                            <tr>
                                <td><code><?= esc($rf['refund_code']) ?></code><div class="text-muted" style="font-size:0.7rem;"><?= strtoupper($rf['refund_type']) ?></div></td>
                                <td>
                                    <a href="<?= site_url('admin/orders/' . (int) $rf['order_id']) ?>" class="fw-bold text-decoration-none" style="color:var(--adm-dark-rose);"><?= esc($rf['invoice_number']) ?></a>
                                    <div class="text-muted" style="font-size:0.73rem;"><?= esc($rf['customer_name']) ?></div>
                                </td>
                                <td class="text-end fw-bold"><?= format_rupiah($rf['amount']) ?></td>
                                <td><?= esc($rf['reason']) ?></td>
                                <td style="min-width: 220px;">
                                    <form action="<?= site_url('admin/refunds/' . (int) $rf['id'] . '/process') ?>" method="post" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="requested" <?= $rf['status'] === 'requested' ? 'selected' : '' ?>>Requested</option>
                                            <option value="approved" <?= $rf['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                            <option value="completed" <?= $rf['status'] === 'completed' ? 'selected' : '' ?>>Completed (Lunas Refund)</option>
                                            <option value="rejected" <?= $rf['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-adm-primary px-2">Update</button>
                                    </form>
                                </td>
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
