<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="glow-card p-4 p-md-5 text-center mb-4">
                    <div class="rounded-circle bg-soft-pink text-rose d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
                        <i class="bi bi-bag-check-fill fs-1"></i>
                    </div>

                    <h1 class="font-serif-luxury h3 fw-bold mb-2">Pesanan Berhasil Dibuat!</h1>
                    <p class="text-muted small mb-4">
                        Nomor Invoice: <strong class="text-dark"><?= esc($order['invoice_number']) ?></strong> &bull;
                        Kode Pesanan: <strong class="text-dark"><?= esc($order['order_code']) ?></strong>
                    </p>

                    <div class="row g-3 text-start mb-4">
                        <div class="col-sm-4">
                            <div class="p-3 rounded-4 bg-cream h-100">
                                <div class="small text-muted">Metode Pembayaran</div>
                                <div class="fw-bold mt-1"><?= $order['payment_method'] === 'cod' ? 'Cash on Delivery (COD)' : 'Midtrans Online Payment' ?></div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 rounded-4 bg-cream h-100">
                                <div class="small text-muted">Status Pembayaran</div>
                                <div class="mt-1"><span id="livePaymentBadge" class="badge rounded-pill <?= payment_status_badge($order['payment_status']) ?>"><?= esc(payment_status_label($order['payment_status'])) ?></span></div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 rounded-4 bg-cream h-100">
                                <div class="small text-muted">Total Pembayaran</div>
                                <div class="fw-bold text-rose fs-5 mt-1"><?= format_rupiah($order['grand_total']) ?></div>
                            </div>
                        </div>
                    </div>

                    <?php if ($order['payment_method'] === 'cod'): ?>
                        <div class="alert alert-warning rounded-4 text-start small border-0 mb-4">
                            <div class="fw-bold mb-1"><i class="bi bi-cash-coin me-1"></i>Instruksi Cash on Delivery (COD):</div>
                            Pesanan Anda telah tercatat dengan status <strong>Menunggu Konfirmasi</strong> dan pembayaran <strong>Belum Dibayar</strong>. Admin kami akan segera mengonfirmasi pesanan, lalu siapkan uang tunai sebesar <strong><?= format_rupiah($order['grand_total']) ?></strong> saat kurir tiba.
                        </div>
                    <?php else: ?>
                        <?php if ($order['payment_status'] === 'paid'): ?>
                            <div class="alert alert-success rounded-4 small border-0 mb-4">
                                <i class="bi bi-check-circle-fill me-1"></i>Pembayaran Anda telah terverifikasi lunas! Pesanan segera kami kemas.
                            </div>
                        <?php elseif ($midtransConfigured): ?>
                            <div class="p-4 rounded-4 border mb-4 glow-price-surface">
                                <h6 class="fw-bold mb-2">Selesaikan Pembayaran Online (Midtrans <?= esc($midtransMode) ?>)</h6>
                                <p class="small text-muted mb-3">Klik tombol di bawah untuk membuka jendela pembayaran resmi Midtrans Snap (Virtual Account, QRIS, E-Wallet, atau Kartu).</p>
                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    <button type="button" id="btnPayMidtrans" class="btn btn-glow px-4 py-2.5" data-snap-token="<?= esc($order['payment']['snap_token'] ?? '') ?>">
                                        <i class="bi bi-shield-lock-fill me-2"></i>Bayar Sekarang dengan Midtrans
                                    </button>
                                    <button type="button" id="btnSyncMidtrans" class="btn btn-glow-outline px-3 py-2.5">
                                        <i class="bi bi-arrow-repeat me-1"></i>Cek Status Pembayaran
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info rounded-4 text-start small border-0 mb-4">
                                <div class="fw-bold mb-1"><i class="bi bi-gear-fill me-1"></i>Menunggu Konfigurasi Kunci Midtrans:</div>
                                Pesanan online Anda telah tersimpan dengan aman. Untuk memunculkan jendela pembayaran asli <strong>Midtrans Snap</strong>, isi <code>midtrans.serverKey</code> dan <code>midtrans.clientKey</code> dari akun Midtrans Sandbox/Production pada file <code>.env</code> atau melalui Dashboard Admin &rarr; Pengaturan Midtrans, kemudian buka kembali halaman detail pesanan ini.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="<?= site_url('account/orders/' . esc($order['order_code'])) ?>" class="btn btn-glow-outline px-4">Lihat Detail &amp; Lacak Pesanan</a>
                        <a href="<?= site_url('account/orders/' . esc($order['order_code']) . '/invoice') ?>" target="_blank" class="btn btn-light border rounded-pill px-4"><i class="bi bi-printer me-1"></i>Cetak Invoice</a>
                        <a href="<?= site_url('products') ?>" class="btn btn-link text-rose">Belanja Lagi</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($order['payment_method'] === 'midtrans' && $midtransConfigured && $order['payment_status'] !== 'paid'): ?>
<script src="<?= esc($midtransSnapJsUrl) ?>" data-client-key="<?= esc($midtransClientKey) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const payBtn = document.getElementById('btnPayMidtrans');
    const syncBtn = document.getElementById('btnSyncMidtrans');
    const orderCode = '<?= esc($order['order_code']) ?>';

    const syncFromServer = async () => {
        try {
            const json = await window.glowPostForm('<?= site_url('payment/midtrans/check/' . esc($order['order_code'])) ?>', {});
            if (json.status) {
                window.showGlowToast(json.message, true);
                setTimeout(() => window.location.reload(), 900);
            } else {
                window.showGlowToast(json.message || 'Menunggu pembayaran.', false);
            }
        } catch (_) {}
    };

    syncBtn?.addEventListener('click', syncFromServer);

    payBtn?.addEventListener('click', async () => {
        let token = payBtn.dataset.snapToken || '';
        if (!token) {
            payBtn.disabled = true;
            const res = await window.glowPostForm('<?= site_url('payment/midtrans/snap/' . esc($order['order_code'])) ?>', {});
            payBtn.disabled = false;
            if (!res.status || !res.snap_token) {
                window.showGlowToast(res.message || 'Gagal membuat token Midtrans.', false);
                return;
            }
            token = res.snap_token;
            payBtn.dataset.snapToken = token;
        }

        if (window.snap) {
            window.snap.pay(token, {
                onSuccess: function () { syncFromServer(); },
                onPending: function () { syncFromServer(); },
                onError: function () { window.showGlowToast('Pembayaran gagal diproses.', false); },
                onClose: function () { window.showGlowToast('Jendela pembayaran ditutup. Anda tetap dapat melanjutkan pembayaran kapan saja.', false); }
            });
        }
    });
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
