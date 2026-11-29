<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$activeChannels = array_map('trim', explode(',', $channels));
$allChannels = [
    'qris'        => 'QRIS (Semua E-Wallet & Mobile Banking)',
    'bca_va'      => 'BCA Virtual Account',
    'bni_va'      => 'BNI Virtual Account',
    'bri_va'      => 'BRI Virtual Account',
    'echannel'    => 'Mandiri Bill Payment',
    'permata_va'  => 'Permata Virtual Account',
    'other_va'    => 'ATM Bersama / Other VA',
    'gopay'       => 'GoPay',
    'shopeepay'   => 'ShopeePay',
    'dana'        => 'DANA',
    'credit_card' => 'Kartu Kredit / Debit (3DS)',
];
?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="admin-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Konfigurasi Midtrans Snap API</h6>
                <span class="badge rounded-pill <?= $midtransConfigured ? 'bg-success' : 'bg-warning text-dark' ?>">
                    <?= $midtransConfigured ? 'Terhubung (' . ($isProduction ? 'Production' : 'Sandbox') . ')' : 'Menunggu API Key' ?>
                </span>
            </div>

            <div class="alert alert-info small rounded-3">
                <i class="bi bi-shield-lock-fill me-1"></i>
                <strong>Standar Keamanan:</strong> Server Key disimpan eksklusif di file <code>.env</code> pada sisi server dan <strong>tidak pernah</strong> ditampilkan di HTML/JavaScript frontend.
            </div>

            <form action="<?= site_url('admin/settings/midtrans/update') ?>" method="post">
                <?= csrf_field() ?>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="midtrans_enabled" value="1" id="chkMidEn" <?= $midtransEnabled ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="chkMidEn">Aktifkan Pembayaran Online Midtrans di Checkout</label>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Environment Mode</label>
                        <select name="midtrans_mode" class="form-select">
                            <option value="sandbox" <?= ! $isProduction ? 'selected' : '' ?>>Sandbox (Pengujian)</option>
                            <option value="production" <?= $isProduction ? 'selected' : '' ?>>Production (Transaksi Nyata)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Merchant ID</label>
                        <input type="text" name="merchant_id" value="<?= esc($merchantId) ?>" class="form-control" placeholder="G123456789">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Midtrans Client Key (Digunakan oleh Snap.js)</label>
                        <input type="text" name="client_key" value="<?= esc($clientKey) ?>" class="form-control" placeholder="SB-Mid-client-xxxxxxxxxxxx">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">
                            Midtrans Server Key (Rahasia Backend)
                            <?php if ($serverKeySet): ?>
                                <span class="badge bg-success-subtle text-success ms-1">Tersimpan: <?= esc($maskedServerKey) ?></span>
                            <?php endif; ?>
                        </label>
                        <input type="password" name="server_key" value="" class="form-control" placeholder="<?= $serverKeySet ? 'Kosongkan jika tidak ingin mengubah Server Key' : 'SB-Mid-server-xxxxxxxxxxxx' ?>" autocomplete="new-password">
                    </div>
                </div>

                <label class="form-label small fw-semibold mb-2">Channel Pembayaran yang Ditampilkan</label>
                <div class="row g-2 mb-4">
                    <?php foreach ($allChannels as $chKey => $chLabel): ?>
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="channels[]" value="<?= $chKey ?>" id="ch_<?= $chKey ?>" <?= in_array($chKey, $activeChannels, true) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="ch_<?= $chKey ?>"><?= esc($chLabel) ?></label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" class="btn btn-glow px-4">Simpan Pengaturan Midtrans</button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Endpoint Payment Notification (Webhook)</h6>
            <p class="small text-muted">
                Salin URL di bawah ini ke Dashboard Midtrans &rarr; <strong>Settings &rarr; Configuration &rarr; Payment Notification URL</strong>:
            </p>
            <div class="p-3 rounded-3 bg-light border mb-3">
                <code class="small text-rose fw-bold break-all"><?= esc($webhookUrl) ?></code>
            </div>

            <h6 class="fw-bold small mb-2">Fitur Keamanan Webhook yang Aktif:</h6>
            <ul class="small text-muted ps-3 mb-0 d-grid gap-1">
                <li>Verifikasi <code>signature_key</code> algoritma resmi SHA-512 (<code>order_id + status_code + gross_amount + ServerKey</code>).</li>
                <li>Validasi kecocokan <code>gross_amount</code> terhadap total pesanan database.</li>
                <li>Idempotency Guard (<code>payment_notifications.idempotency_key</code>) mencegah pemrosesan ganda &amp; pemotongan/pengembalian stok berulang.</li>
                <li>Pemisahan tegas antara <code>order_status</code> dan <code>payment_status</code>.</li>
            </ul>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
