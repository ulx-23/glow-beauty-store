<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <h6 class="fw-bold mb-3">Manajemen Pengiriman &amp; Input Nomor Resi</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>Invoice</th>
                    <th>Penerima &amp; Kota</th>
                    <th>Metode</th>
                    <th>Status Pesanan</th>
                    <th>Input Ekspedisi, Nomor Resi &amp; Status Kirim</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($shipments as $sh): ?>
                <tr>
                    <td><a href="<?= site_url('admin/orders/' . (int) $sh['order_id']) ?>" class="fw-bold"><?= esc($sh['invoice_number']) ?></a></td>
                    <td>
                        <div class="fw-semibold"><?= esc($sh['recipient_name']) ?></div>
                        <div class="text-muted"><?= esc($sh['city']) ?>, <?= esc($sh['province']) ?></div>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border"><?= strtoupper($sh['payment_method']) ?></span>
                        <span class="badge rounded-pill <?= payment_status_badge($sh['payment_status']) ?>"><?= esc(payment_status_label($sh['payment_status'])) ?></span>
                    </td>
                    <td><span class="badge rounded-pill <?= order_status_badge($sh['order_status']) ?>"><?= esc(order_status_label($sh['order_status'])) ?></span></td>
                    <td style="min-width: 390px;">
                        <form action="<?= site_url('admin/shipping/' . (int) $sh['order_id'] . '/update') ?>" method="post" class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="text" name="courier_name" value="<?= esc($sh['courier_name']) ?>" class="form-control form-control-sm" style="width:95px;" placeholder="Kurir">
                            <input type="text" name="tracking_number" value="<?= esc($sh['tracking_number'] ?? '') ?>" class="form-control form-control-sm" placeholder="Nomor Resi...">
                            <select name="shipping_status" class="form-select form-select-sm" style="width:125px;">
                                <option value="pending" <?= $sh['shipping_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="packed" <?= $sh['shipping_status'] === 'packed' ? 'selected' : '' ?>>Dikemas</option>
                                <option value="shipped" <?= $sh['shipping_status'] === 'shipped' ? 'selected' : '' ?>>Dikirim</option>
                                <option value="delivered" <?= $sh['shipping_status'] === 'delivered' ? 'selected' : '' ?>>Selesai</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-glow px-3">Simpan</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $pager->links('default', 'glow_pager') ?>
</div>
<?= $this->endSection() ?>
