<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= site_url('admin/orders') ?>" class="small text-muted"><i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Pesanan</a>
    <a href="<?= site_url('admin/orders/' . (int) $order['id'] . '/invoice') ?>" target="_blank" class="btn btn-sm btn-dark rounded-pill px-3">
        <i class="bi bi-printer me-1"></i>Cetak Invoice
    </a>
</div>

<div class="row g-4">
    <!-- Left: Items, Recipient, History -->
    <div class="col-lg-8">
        <div class="admin-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-3 mb-3">
                <div>
                    <h5 class="fw-bold mb-0"><?= esc($order['invoice_number']) ?></h5>
                    <div class="small text-muted">Order Code: <code><?= esc($order['order_code']) ?></code> &bull; <?= date('d M Y H:i', strtotime($order['created_at'])) ?></div>
                </div>
                <div class="d-flex gap-2">
                    <span class="badge rounded-pill <?= payment_status_badge($order['payment_status']) ?>"><?= esc(payment_status_label($order['payment_status'])) ?></span>
                    <span class="badge rounded-pill <?= order_status_badge($order['order_status']) ?>"><?= esc(order_status_label($order['order_status'])) ?></span>
                </div>
            </div>

            <div class="table-responsive mb-3">
                <table class="table align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Produk</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Harga</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $it): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= product_image_url($it['product_image']) ?>" width="44" height="44" class="rounded-2 object-fit-cover border" alt="">
                                    <div>
                                        <div class="fw-semibold"><?= esc($it['product_name']) ?></div>
                                        <?php if (! empty($it['variant_name'])): ?><div class="text-muted"><?= esc($it['variant_name']) ?></div><?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center"><?= (int) $it['quantity'] ?></td>
                            <td class="text-end"><?= format_rupiah($it['unit_price']) ?></td>
                            <td class="text-end fw-bold"><?= format_rupiah($it['line_total']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="row justify-content-end border-top pt-3">
                <div class="col-md-6 small">
                    <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span><?= format_rupiah($order['subtotal']) ?></span></div>
                    <div class="d-flex justify-content-between mb-1 text-success"><span>Diskon <?= $order['voucher_code'] ? '(' . esc($order['voucher_code']) . ')' : '' ?></span><span>- <?= format_rupiah($order['discount_amount']) ?></span></div>
                    <div class="d-flex justify-content-between mb-2"><span>Ongkos Kirim</span><span><?= format_rupiah($order['shipping_cost']) ?></span></div>
                    <div class="d-flex justify-content-between fw-bold fs-6 text-rose border-top pt-2"><span>Total Pembayaran</span><span><?= format_rupiah($order['grand_total']) ?></span></div>
                </div>
            </div>
        </div>

        <!-- Recipient & Audit History -->
        <div class="row g-4">
            <div class="col-md-6">
                <div class="admin-card p-4 h-100">
                    <h6 class="fw-bold mb-3">Alamat &amp; Pengiriman</h6>
                    <div class="small fw-bold"><?= esc($order['recipient_name']) ?></div>
                    <div class="small"><?= esc($order['recipient_phone']) ?></div>
                    <div class="small text-muted mt-1 mb-3">
                        <?= esc($order['address_line']) ?>, Kec. <?= esc($order['district']) ?>, <?= esc($order['city']) ?>, <?= esc($order['province']) ?> <?= esc($order['postal_code']) ?>
                    </div>
                    <?php if (! empty($order['customer_note'])): ?>
                        <div class="p-2 rounded-3 bg-warning-subtle small mb-2"><strong>Catatan:</strong> <?= esc($order['customer_note']) ?></div>
                    <?php endif; ?>
                    <div class="small border-top pt-2">
                        Ekspedisi: <strong><?= esc($order['shipping']['courier_name'] ?? 'JNE') ?> (<?= esc($order['shipping']['courier_service'] ?? 'REG') ?>)</strong><br>
                        No. Resi: <strong><?= esc($order['shipping']['tracking_number'] ?: 'Belum diinput') ?></strong>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="admin-card p-4 h-100">
                    <h6 class="fw-bold mb-3">Riwayat Perubahan Status</h6>
                    <div class="order-timeline">
                        <?php foreach ($order['histories'] as $h): ?>
                        <div class="order-timeline-item">
                            <span class="order-timeline-dot"></span>
                            <div class="fw-bold small"><?= esc(order_status_label($h['new_status'])) ?> <span class="text-muted fw-normal">(<?= esc($h['changed_by_role'] ?? 'system') ?>)</span></div>
                            <div class="small text-muted"><?= esc($h['note']) ?></div>
                            <div class="text-muted" style="font-size:0.72rem;"><?= date('d M Y H:i', strtotime($h['created_at'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Admin Actions (COD Confirmation, Payment Verification, Status & Resi) -->
    <div class="col-lg-4">
        <?php if ($order['payment_method'] === 'cod'): ?>
        <div class="admin-card p-4 mb-4 border-warning">
            <h6 class="fw-bold mb-2"><i class="bi bi-cash-coin text-warning me-2"></i>Kontrol Khusus Pesanan COD</h6>
            <p class="small text-muted">Status pembayaran COD tetap <strong>Belum Dibayar</strong> sampai admin mengonfirmasi uang diterima dari kurir.</p>

            <?php if ($order['order_status'] === 'pending_confirmation'): ?>
                <form action="<?= site_url('admin/orders/' . (int) $order['id'] . '/confirm-cod') ?>" method="post" class="mb-3">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-glow w-100 btn-sm py-2">
                        <i class="bi bi-check2-circle me-1"></i>1. Konfirmasi &amp; Proses Pesanan COD
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($order['payment_status'] !== 'paid' && $order['order_status'] !== 'cancelled'): ?>
                <form action="<?= site_url('admin/orders/' . (int) $order['id'] . '/confirm-cod-paid') ?>" method="post" onsubmit="return confirm('Konfirmasi bahwa uang tunai COD sebesar <?= format_rupiah($order['grand_total']) ?> benar-benar telah diterima? Tindakan ini tercatat pada audit log.')">
                    <?= csrf_field() ?>
                    <input type="text" name="note" class="form-control form-control-sm mb-2" placeholder="Catatan penerimaan dana COD...">
                    <button type="submit" class="btn btn-success w-100 btn-sm rounded-pill py-2">
                        <i class="bi bi-cash-stack me-1"></i>Konfirmasi Uang COD Diterima (Lunas)
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="admin-card p-4 mb-4">
            <h6 class="fw-bold mb-2"><i class="bi bi-shield-check text-primary me-2"></i>Transaksi Midtrans</h6>
            <div class="small text-muted mb-2">
                Midtrans Order ID: <code><?= esc($order['payment']['midtrans_order_id'] ?? '-') ?></code><br>
                Metode: <strong><?= esc(strtoupper($order['payment']['payment_type'] ?? 'Menunggu')) ?></strong><br>
                Status Gateway: <strong><?= esc($order['payment']['transaction_status'] ?? '-') ?></strong>
            </div>
            <form action="<?= site_url('admin/orders/' . (int) $order['id'] . '/sync-midtrans') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill w-100">
                    <i class="bi bi-arrow-repeat me-1"></i>Sinkronkan Status dari Midtrans API
                </button>
            </form>
        </div>
        <?php endif; ?>

        <!-- Update Order Status & Tracking -->
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Perbarui Status Pesanan &amp; Resi</h6>
            <form action="<?= site_url('admin/orders/' . (int) $order['id'] . '/update-status') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Pesanan Baru</label>
                    <select name="order_status" class="form-select form-select-sm">
                        <?php foreach (['pending_confirmation','pending_payment','payment_success','processing','packed','shipped','completed','cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $order['order_status'] === $st ? 'selected' : '' ?>><?= esc(order_status_label($st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ekspedisi</label>
                    <input type="text" name="courier_name" value="<?= esc($order['shipping']['courier_name'] ?? 'JNE') ?>" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nomor Resi Pengiriman</label>
                    <input type="text" name="tracking_number" value="<?= esc($order['shipping']['tracking_number'] ?? '') ?>" class="form-control form-control-sm" placeholder="Masukkan no. resi saat dikirim">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Perubahan</label>
                    <textarea name="note" rows="2" class="form-control form-control-sm" placeholder="Contoh: Paket telah diserahkan ke kurir JNE"></textarea>
                </div>
                <button type="submit" class="btn btn-glow w-100 btn-sm py-2">Simpan Pembaruan Status</button>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
