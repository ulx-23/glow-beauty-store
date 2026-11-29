<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="mb-4">
            <a href="<?= site_url('cart') ?>" class="small text-muted"><i class="bi bi-arrow-left me-1"></i>Kembali ke Keranjang</a>
            <h1 class="font-serif-luxury h2 fw-bold mt-1 mb-0">Checkout Pesanan</h1>
        </div>

        <form action="<?= site_url('checkout/place-order') ?>" method="post" id="checkoutForm">
            <?= csrf_field() ?>
            <div class="row g-4">
                <!-- Left: Recipient, Shipping, Payment Method -->
                <div class="col-lg-7">
                    <!-- 1. Alamat Pengiriman -->
                    <div class="glow-card p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="font-serif-luxury fw-bold mb-0"><i class="bi bi-geo-alt-fill text-rose me-2"></i>Informasi Pengiriman</h5>
                            <?php if (! empty($addresses)): ?>
                                <span class="small text-muted">Pilih dari buku alamat:</span>
                            <?php endif; ?>
                        </div>

                        <?php if (! empty($addresses)): ?>
                        <div class="d-flex gap-2 overflow-auto pb-2 mb-3">
                            <?php foreach ($addresses as $idx => $ad): ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill text-nowrap js-pick-address <?= $idx === 0 ? 'border-danger text-rose fw-bold' : '' ?>"
                                    data-name="<?= esc($ad['recipient_name']) ?>"
                                    data-phone="<?= esc($ad['phone']) ?>"
                                    data-address="<?= esc($ad['address_line']) ?>"
                                    data-province="<?= esc($ad['province']) ?>"
                                    data-city="<?= esc($ad['city']) ?>"
                                    data-district="<?= esc($ad['district']) ?>"
                                    data-postal="<?= esc($ad['postal_code']) ?>">
                                <i class="bi bi-bookmark-heart me-1"></i><?= esc($ad['label']) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Penerima <span class="text-danger">*</span></label>
                                <input type="text" name="recipient_name" id="fRecipientName" value="<?= old('recipient_name', $defaultAddress['recipient_name'] ?? $authUser['name'] ?? '') ?>" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                                <input type="text" name="recipient_phone" id="fRecipientPhone" value="<?= old('recipient_phone', $defaultAddress['phone'] ?? $authUser['phone'] ?? '') ?>" class="form-control" placeholder="0812xxxxxxxx" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Provinsi <span class="text-danger">*</span></label>
                                <select name="province" id="fProvince" class="form-select" required>
                                    <?php $selProv = old('province', $defaultAddress['province'] ?? 'DKI Jakarta'); ?>
                                    <?php foreach ($provinces as $prov): ?>
                                        <option value="<?= esc($prov) ?>" <?= $selProv === $prov ? 'selected' : '' ?>><?= esc($prov) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kabupaten / Kota <span class="text-danger">*</span></label>
                                <input type="text" name="city" id="fCity" value="<?= old('city', $defaultAddress['city'] ?? '') ?>" class="form-control" placeholder="Contoh: Jakarta Selatan" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Kecamatan <span class="text-danger">*</span></label>
                                <input type="text" name="district" id="fDistrict" value="<?= old('district', $defaultAddress['district'] ?? '') ?>" class="form-control" placeholder="Contoh: Kebayoran Baru" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Kode Pos <span class="text-danger">*</span></label>
                                <input type="text" name="postal_code" id="fPostal" value="<?= old('postal_code', $defaultAddress['postal_code'] ?? '') ?>" class="form-control" placeholder="12190" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                                <textarea name="address_line" id="fAddress" rows="2" class="form-control" placeholder="Nama jalan, nomor rumah, RT/RW, patokan..." required><?= old('address_line', $defaultAddress['address_line'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Catatan Pesanan (Opsional)</label>
                                <input type="text" name="customer_note" value="<?= old('customer_note') ?>" class="form-control" placeholder="Contoh: Tolong bungkus sebagai kado / titip di resepsionis">
                            </div>
                            <?php if (empty($addresses)): ?>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_address" value="1" id="chkSaveAddr" checked>
                                    <label class="form-check-label small" for="chkSaveAddr">Simpan alamat ini ke Buku Alamat saya</label>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 2. Opsi Pengiriman -->
                    <div class="glow-card p-4 mb-4">
                        <h5 class="font-serif-luxury fw-bold mb-3"><i class="bi bi-truck text-rose me-2"></i>Ekspedisi &amp; Layanan</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Pilih Ekspedisi</label>
                                <select name="courier_name" class="form-select">
                                    <option value="JNE">JNE Express</option>
                                    <option value="SiCepat">SiCepat Ekspres</option>
                                    <option value="J&T Express">J&amp;T Express</option>
                                    <option value="AnterAja">AnterAja</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Layanan Pengiriman</label>
                                <select name="courier_service" id="fCourierService" class="form-select">
                                    <option value="REG">Reguler (2-3 Hari Kerja)</option>
                                    <option value="YES">Express / Next Day (1 Hari)</option>
                                    <option value="INSTANT">Instant / Same Day</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Metode Pembayaran -->
                    <div class="glow-card p-4">
                        <h5 class="font-serif-luxury fw-bold mb-3"><i class="bi bi-credit-card-2-front-fill text-rose me-2"></i>Metode Pembayaran</h5>
                        <div class="d-grid gap-3">
                            <?php if ($midtransEnabled): ?>
                            <label class="payment-option-card selected d-flex align-items-start gap-3">
                                <input type="radio" name="payment_method" value="midtrans" class="form-check-input mt-1 js-pay-radio" checked>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <span class="fw-bold">Pembayaran Online Instan (Midtrans Snap)</span>
                                        <span class="badge bg-primary-subtle text-primary rounded-pill">Otomatis Terverifikasi</span>
                                    </div>
                                    <p class="small text-muted mb-2 mt-1">
                                        Mendukung Virtual Account (BCA, BNI, BRI, Mandiri, Permata), QRIS, GoPay, ShopeePay, DANA, serta Kartu Kredit/Debit sesuai konfigurasi akun Midtrans.
                                    </p>
                                    <?php if (! $midtransConfigured): ?>
                                        <div class="small text-warning-emphasis bg-warning-subtle px-2.5 px-2 py-1 rounded-2">
                                            <i class="bi bi-info-circle me-1"></i>Catatan: Server Key &amp; Client Key Midtrans dapat diatur oleh Admin melalui menu Pengaturan Midtrans / file <code>.env</code>.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </label>
                            <?php endif; ?>

                            <?php if ($codEnabled): ?>
                            <label class="payment-option-card <?= ! $midtransEnabled ? 'selected' : '' ?> d-flex align-items-start gap-3">
                                <input type="radio" name="payment_method" value="cod" class="form-check-input mt-1 js-pay-radio" <?= ! $midtransEnabled ? 'checked' : '' ?>>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <span class="fw-bold">Cash on Delivery (COD — Bayar di Tempat)</span>
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">Bayar Saat Terima</span>
                                    </div>
                                    <p class="small text-muted mb-0 mt-1">
                                        Bayar uang tunai langsung kepada kurir saat paket tiba di alamat Anda. Pesanan akan dikonfirmasi oleh admin sebelum dikirim (maks. <?= format_rupiah($codMaxAmount) ?>).
                                    </p>
                                </div>
                            </label>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right: Order Items & Totals -->
                <div class="col-lg-5">
                    <div class="glow-card p-4 sticky-lg-top" style="top: 96px;">
                        <h5 class="font-serif-luxury fw-bold mb-3">Ringkasan Pesanan</h5>

                        <div class="d-grid gap-3 mb-3" style="max-height: 320px; overflow-y: auto;">
                            <?php foreach ($summary['selected_items'] as $item): ?>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= product_image_url($item['product_image']) ?>" alt="<?= esc($item['product_name']) ?>" width="56" height="56" class="rounded-3 object-fit-cover border flex-shrink-0">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="small fw-semibold text-truncate"><?= esc($item['product_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        <?= $item['variant_name'] ? esc($item['variant_name']) . ' &bull; ' : '' ?><?= (int) $item['quantity'] ?> x <?= format_rupiah($item['unit_price']) ?>
                                    </div>
                                </div>
                                <div class="small fw-bold text-nowrap"><?= format_rupiah($item['line_total']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Total Berat</span>
                            <span><?= number_format($summary['total_weight']) ?> gram</span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Subtotal Produk</span>
                            <span id="coSubtotal" class="fw-semibold"><?= format_rupiah($summary['subtotal']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Diskon <?= ! empty($summary['applied_promo']) ? '(' . esc($summary['applied_promo']['code']) . ')' : '' ?></span>
                            <span id="coDiscount" class="text-success fw-semibold">- <?= format_rupiah($summary['discount_amount']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Biaya Pengiriman</span>
                            <span id="coShipping" class="fw-semibold"><?= $summary['shipping_cost'] <= 0 ? 'GRATIS' : format_rupiah($summary['shipping_cost']) ?></span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
                            <span class="fw-bold">Total Pembayaran</span>
                            <span id="coGrandTotal" class="fs-4 fw-bold text-rose"><?= format_rupiah($summary['grand_total']) ?></span>
                        </div>

                        <button type="submit" class="btn btn-glow w-100 py-3 fs-6">
                            <i class="bi bi-lock-fill me-2"></i>Buat Pesanan Sekarang
                        </button>
                        <div class="text-center small text-muted mt-2">
                            <i class="bi bi-shield-check text-success me-1"></i>Harga &amp; stok diverifikasi otomatis secara real-time.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const provEl = document.getElementById('fProvince');
    const servEl = document.getElementById('fCourierService');

    const refreshRates = async () => {
        try {
            const json = await window.glowPostForm('<?= site_url('checkout/shipping-rate') ?>', {
                province: provEl.value,
                courier_service: servEl.value
            });
            if (json.status) {
                document.getElementById('coSubtotal').textContent = json.formatted.subtotal;
                document.getElementById('coDiscount').textContent = '- ' + json.formatted.discount_amount;
                document.getElementById('coShipping').textContent = json.formatted.shipping_cost;
                document.getElementById('coGrandTotal').textContent = json.formatted.grand_total;
            }
        } catch (_) {}
    };

    provEl?.addEventListener('change', refreshRates);
    servEl?.addEventListener('change', refreshRates);

    document.querySelectorAll('.js-pick-address').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.js-pick-address').forEach(b => b.classList.remove('border-danger', 'text-rose', 'fw-bold'));
            btn.classList.add('border-danger', 'text-rose', 'fw-bold');
            document.getElementById('fRecipientName').value = btn.dataset.name;
            document.getElementById('fRecipientPhone').value = btn.dataset.phone;
            document.getElementById('fAddress').value = btn.dataset.address;
            document.getElementById('fProvince').value = btn.dataset.province;
            document.getElementById('fCity').value = btn.dataset.city;
            document.getElementById('fDistrict').value = btn.dataset.district;
            document.getElementById('fPostal').value = btn.dataset.postal;
            refreshRates();
        });
    });

    document.querySelectorAll('.js-pay-radio').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.payment-option-card').forEach(c => c.classList.remove('selected'));
            radio.closest('.payment-option-card')?.classList.add('selected');
        });
    });
});
</script>
<?= $this->endSection() ?>
