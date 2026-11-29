<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-1.5 gap-1">
            <?php
            $payTabs = [
                'all'       => 'Semua Pembayaran',
                'pending'   => 'Pending / Belum Bayar',
                'paid'      => 'Berhasil / Lunas',
                'failed'    => 'Gagal / Ditolak',
                'expired'   => 'Kedaluwarsa',
                'cancelled' => 'Dibatalkan',
                'refund'    => 'Refund',
            ];
            foreach ($payTabs as $ptk => $ptl): ?>
                <a href="<?= site_url('admin/payments?tab=' . $ptk) ?>" class="btn btn-sm rounded-pill <?= $tab === $ptk ? 'btn-adm-primary py-1 px-3' : 'btn-light border py-1 px-2.5 px-2' ?>">
                    <?= esc($ptl) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form action="<?= site_url('admin/payments') ?>" method="get" class="d-flex gap-2">
            <input type="hidden" name="tab" value="<?= esc($tab) ?>">
            <input type="text" name="q" value="<?= esc($q) ?>" class="form-control form-control-sm" style="width:210px;" placeholder="Cari invoice / ID Midtrans...">
            <button type="submit" class="btn btn-sm btn-dark rounded-3 px-3">Cari</button>
        </form>
    </div>

    <?php if (empty($payments)): ?>
        <div class="adm-empty-state"><i class="bi bi-credit-card"></i><div class="small">Tidak ada transaksi pembayaran pada kategori ini.</div></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Pelanggan</th>
                        <th>Metode Pembayaran</th>
                        <th class="text-end">Nominal</th>
                        <th>Tanggal Bayar</th>
                        <th>Status Pembayaran</th>
                        <th>ID Transaksi Midtrans</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $pm): ?>
                    <tr>
                        <td><a href="<?= site_url('admin/orders/' . (int) $pm['order_id']) ?>" class="fw-bold text-decoration-none" style="color:var(--adm-dark-rose);"><?= esc($pm['invoice_number']) ?></a></td>
                        <td><?= esc($pm['recipient_name']) ?></td>
                        <td><?= strtoupper(esc($pm['payment_type'] ?: $pm['payment_method'])) ?> <?= $pm['bank'] ? '(' . strtoupper(esc($pm['bank'])) . ')' : '' ?></td>
                        <td class="text-end fw-bold"><?= format_rupiah($pm['gross_amount']) ?></td>
                        <td class="text-muted"><?= $pm['paid_at'] ? date('d M Y, H:i', strtotime($pm['paid_at'])) : '-' ?></td>
                        <td><span class="badge rounded-pill <?= payment_status_badge($pm['payment_status']) ?>"><?= esc(payment_status_label($pm['payment_status'])) ?></span></td>
                        <td><code><?= esc($pm['transaction_id'] ?: ($pm['midtrans_order_id'] ?: '-')) ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $pager->links('default', 'glow_pager') ?>
    <?php endif; ?>
</div>

<div class="admin-card p-4">
    <h6 class="fw-bold mb-3">Log Notifikasi Webhook Midtrans Terverifikasi</h6>
    <?php if (empty($webhooks)): ?>
        <div class="small text-muted">Belum ada webhook masuk dari server Midtrans.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle small">
                <thead>
                    <tr><th>Waktu</th><th>Midtrans Order ID</th><th>Status Gateway</th><th class="text-end">Nominal</th><th>Signature</th><th>Idempotent</th><th>Catatan</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($webhooks as $wh): ?>
                    <tr>
                        <td><?= date('d M Y H:i:s', strtotime($wh['created_at'])) ?></td>
                        <td><code><?= esc($wh['midtrans_order_id']) ?></code></td>
                        <td><code><?= esc($wh['transaction_status']) ?></code></td>
                        <td class="text-end"><?= format_rupiah($wh['gross_amount']) ?></td>
                        <td><?= (int) $wh['signature_valid'] === 1 ? '<span class="badge bg-success">Valid</span>' : '<span class="badge bg-danger">Invalid</span>' ?></td>
                        <td><?= (int) $wh['processed'] === 1 ? '<span class="badge bg-primary">Diproses</span>' : '<span class="badge bg-secondary">Diabaikan</span>' ?></td>
                        <td class="text-muted"><?= esc($wh['processing_note']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
