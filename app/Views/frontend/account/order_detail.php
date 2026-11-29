<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <?= view('partials/account_sidebar') ?>
            </div>

            <div class="col-lg-9">
                <div class="glow-card p-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 border-bottom pb-3 mb-4">
                        <div>
                            <a href="<?= site_url('account/orders') ?>" class="small text-muted"><i class="bi bi-arrow-left me-1"></i>Kembali ke Riwayat</a>
                            <h4 class="font-serif-luxury fw-bold mt-1 mb-0"><?= esc($order['invoice_number']) ?></h4>
                            <div class="small text-muted">Kode Order: <?= esc($order['order_code']) ?> &bull; <?= date('d M Y, H:i', strtotime($order['created_at'])) ?> WIB</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= site_url('account/orders/' . esc($order['order_code']) . '/invoice') ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                <i class="bi bi-printer me-1"></i>Cetak Invoice
                            </a>
                            <?php if (in_array($order['order_status'], ['pending_confirmation', 'pending_payment'], true)): ?>
                                <form action="<?= site_url('account/orders/' . esc($order['order_code']) . '/cancel') ?>" method="post" onsubmit="return confirm('Batalkan pesanan ini? Stok produk akan dikembalikan.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="reason" value="Dibatalkan oleh pelanggan melalui halaman akun">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Batalkan Pesanan</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Status Banner & Midtrans Action -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 rounded-4 bg-cream h-100">
                                <div class="small text-muted">Status Pesanan</div>
                                <div class="mt-1"><span class="badge rounded-pill <?= order_status_badge($order['order_status']) ?>"><?= esc(order_status_label($order['order_status'])) ?></span></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded-4 bg-cream h-100">
                                <div class="small text-muted">Status Pembayaran (<?= strtoupper($order['payment_method']) ?>)</div>
                                <div class="mt-1"><span class="badge rounded-pill <?= payment_status_badge($order['payment_status']) ?>"><?= esc(payment_status_label($order['payment_status'])) ?></span></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded-4 bg-cream h-100">
                                <div class="small text-muted">Ekspedisi &amp; No. Resi</div>
                                <div class="fw-bold small mt-1">
                                    <?= esc($order['shipping']['courier_name'] ?? 'JNE') ?> — <?= ! empty($order['shipping']['tracking_number']) ? esc($order['shipping']['tracking_number']) : '<span class="text-muted fw-normal">Menunggu Resi</span>' ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($order['payment_method'] === 'midtrans' && $order['payment_status'] !== 'paid' && $order['order_status'] !== 'cancelled'): ?>
                        <div class="p-3.5 p-3 rounded-4 border mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3 glow-price-surface">
                            <div>
                                <div class="fw-bold small">Menunggu Pembayaran Online Midtrans</div>
                                <div class="small text-muted">Gunakan tombol di samping untuk membuka Midtrans Snap atau memeriksa status pembayaran terbaru.</div>
                            </div>
                            <div class="d-flex gap-2">
                                <?php if ($midtransConfigured): ?>
                                    <button type="button" id="btnOrderSnapPay" class="btn btn-glow btn-sm px-3" data-snap-token="<?= esc($order['payment']['snap_token'] ?? '') ?>">
                                        <i class="bi bi-credit-card me-1"></i>Bayar Sekarang
                                    </button>
                                    <button type="button" id="btnOrderSync" class="btn btn-glow-outline btn-sm px-3">Sinkron Status</button>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2">Isi Kunci Midtrans di .env untuk mengaktifkan Snap</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Items & Review Trigger -->
                    <h6 class="fw-bold mb-3">Daftar Produk Dipesan</h6>
                    <div class="d-grid gap-3 mb-4">
                        <?php foreach ($order['items'] as $item): ?>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 rounded-4 border">
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= product_image_url($item['product_image']) ?>" alt="<?= esc($item['product_name']) ?>" width="60" height="60" class="rounded-3 object-fit-cover border">
                                <div>
                                    <div class="fw-bold small"><?= esc($item['product_name']) ?></div>
                                    <?php if (! empty($item['variant_name'])): ?>
                                        <div class="small text-muted">Varian: <?= esc($item['variant_name']) ?></div>
                                    <?php endif; ?>
                                    <div class="small"><?= (int) $item['quantity'] ?> x <?= format_rupiah($item['unit_price']) ?></div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <div class="fw-bold text-rose"><?= format_rupiah($item['line_total']) ?></div>
                                <?php if ($order['order_status'] === 'completed' && ! in_array((int) $item['product_id'], $reviewedProductIds, true)): ?>
                                    <button type="button" class="btn btn-sm btn-gold py-1 px-3 js-open-review"
                                            data-bs-toggle="modal" data-bs-target="#reviewModal"
                                            data-product-id="<?= (int) $item['product_id'] ?>"
                                            data-product-name="<?= esc($item['product_name']) ?>">
                                        <i class="bi bi-star-fill me-1"></i>Beri Ulasan
                                    </button>
                                <?php elseif (in_array((int) $item['product_id'], $reviewedProductIds, true)): ?>
                                    <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-check2 me-1"></i>Diulas</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Address & Totals + Timeline -->
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">Pelacakan Riwayat Status</h6>
                            <div class="order-timeline">
                                <?php foreach ($order['histories'] as $h): ?>
                                <div class="order-timeline-item">
                                    <span class="order-timeline-dot"></span>
                                    <div class="fw-bold small"><?= esc(order_status_label($h['new_status'])) ?></div>
                                    <div class="small text-muted"><?= esc($h['note']) ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= date('d M Y, H:i', strtotime($h['created_at'])) ?> WIB</div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3.5 p-3 rounded-4 bg-cream mb-3">
                                <h6 class="fw-bold small text-uppercase text-muted mb-2">Alamat Pengiriman</h6>
                                <div class="fw-bold small"><?= esc($order['recipient_name']) ?> (<?= esc($order['recipient_phone']) ?>)</div>
                                <div class="small text-muted mt-1">
                                    <?= esc($order['address_line']) ?>, Kec. <?= esc($order['district']) ?>, <?= esc($order['city']) ?>, <?= esc($order['province']) ?> <?= esc($order['postal_code']) ?>
                                </div>
                            </div>

                            <div class="p-3.5 p-3 rounded-4 border">
                                <div class="d-flex justify-content-between small mb-2"><span>Subtotal</span><span><?= format_rupiah($order['subtotal']) ?></span></div>
                                <div class="d-flex justify-content-between small mb-2 text-success"><span>Diskon</span><span>- <?= format_rupiah($order['discount_amount']) ?></span></div>
                                <div class="d-flex justify-content-between small mb-2"><span>Ongkos Kirim</span><span><?= (float) $order['shipping_cost'] <= 0 ? 'GRATIS' : format_rupiah($order['shipping_cost']) ?></span></div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between fw-bold fs-5 text-rose"><span>Grand Total</span><span><?= format_rupiah($order['grand_total']) ?></span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Verified Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= site_url('account/reviews/store') ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
            <input type="hidden" name="product_id" id="modalRevProductId" value="">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold">Ulas Produk: <span id="modalRevProductName" class="text-rose"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Rating Bintang</label>
                    <select name="rating" class="form-select" required>
                        <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5 — Sangat Memuaskan)</option>
                        <option value="4">&#9733;&#9733;&#9733;&#9733; (4 — Bagus)</option>
                        <option value="3">&#9733;&#9733;&#9733; (3 — Cukup)</option>
                        <option value="2">&#9733;&#9733; (2 — Kurang)</option>
                        <option value="1">&#9733; (1 — Buruk)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Komentar Ulasan</label>
                    <textarea name="comment" rows="3" class="form-control" required minlength="10" placeholder="Bagikan pengalaman Anda menggunakan produk ini..."></textarea>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold">Upload Foto Produk (Opsional)</label>
                    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-glow px-4">Kirim Ulasan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.js-open-review').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('modalRevProductId').value = btn.dataset.productId;
        document.getElementById('modalRevProductName').textContent = btn.dataset.productName;
    });
});
</script>
<?php if ($order['payment_method'] === 'midtrans' && $midtransConfigured && $order['payment_status'] !== 'paid'): ?>
<script src="<?= esc($midtransSnapJsUrl) ?>" data-client-key="<?= esc($midtransClientKey) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const payBtn = document.getElementById('btnOrderSnapPay');
    const syncBtn = document.getElementById('btnOrderSync');

    const syncStatus = async () => {
        const res = await window.glowPostForm('<?= site_url('payment/midtrans/check/' . esc($order['order_code'])) ?>', {});
        window.showGlowToast(res.message || 'Status diperiksa', !!res.status);
        if (res.status) setTimeout(() => window.location.reload(), 900);
    };
    syncBtn?.addEventListener('click', syncStatus);

    payBtn?.addEventListener('click', async () => {
        let token = payBtn.dataset.snapToken || '';
        if (!token) {
            const r = await window.glowPostForm('<?= site_url('payment/midtrans/snap/' . esc($order['order_code'])) ?>', {});
            if (!r.status) { window.showGlowToast(r.message, false); return; }
            token = r.snap_token;
        }
        if (window.snap) {
            window.snap.pay(token, {
                onSuccess: syncStatus,
                onPending: syncStatus,
                onError: () => window.showGlowToast('Pembayaran gagal.', false)
            });
        }
    });
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
