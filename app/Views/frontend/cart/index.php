<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <h1 class="font-serif-luxury h2 fw-bold mb-4">Keranjang Belanja</h1>

        <?php if (empty($summary['items'])): ?>
            <div class="glow-card p-5 text-center">
                <i class="bi bi-bag-heart display-3 text-rose opacity-50"></i>
                <h4 class="font-serif-luxury fw-bold mt-3">Keranjang Belanja Anda Masih Kosong</h4>
                <p class="text-muted small mb-4">Yuk temukan rangkaian skincare dan makeup favoritmu sekarang.</p>
                <a href="<?= site_url('products') ?>" class="btn btn-glow px-4">Mulai Belanja</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <!-- Cart Items List -->
                <div class="col-lg-8">
                    <div class="glow-card p-3 p-md-4">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                            <span class="fw-bold small text-uppercase text-muted">Daftar Produk (<?= count($summary['items']) ?> item)</span>
                            <a href="<?= site_url('products') ?>" class="small fw-semibold"><i class="bi bi-plus-circle me-1"></i>Tambah Produk Lain</a>
                        </div>

                        <div class="d-grid gap-3">
                            <?php foreach ($summary['items'] as $item): ?>
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 p-3 rounded-4 border bg-white">
                                <div class="d-flex align-items-center gap-3 flex-grow-1">
                                    <!-- Select Checkbox -->
                                    <form action="<?= site_url('cart/toggle') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="cart_item_id" value="<?= $item['cart_item_id'] ?>">
                                        <input type="hidden" name="is_selected" value="<?= $item['is_selected'] ? '0' : '1' ?>">
                                        <input type="checkbox" class="form-check-input fs-5 mt-0" <?= $item['is_selected'] ? 'checked' : '' ?> onchange="this.form.submit()" title="Pilih produk untuk dibeli">
                                    </form>

                                    <a href="<?= site_url('product/' . esc($item['product_slug'])) ?>" class="flex-shrink-0">
                                        <img src="<?= product_image_url($item['product_image']) ?>" alt="<?= esc($item['product_name']) ?>" width="78" height="78" class="rounded-3 object-fit-cover border">
                                    </a>

                                    <div class="min-w-0">
                                        <a href="<?= site_url('product/' . esc($item['product_slug'])) ?>" class="fw-bold text-dark d-block mb-1"><?= esc($item['product_name']) ?></a>
                                        <?php if (! empty($item['variant_name'])): ?>
                                            <span class="badge bg-soft-pink text-rose rounded-pill mb-1"><?= esc($item['variant_name']) ?></span>
                                        <?php endif; ?>
                                        <div class="small">
                                            <span class="fw-bold text-rose"><?= format_rupiah($item['unit_price']) ?></span>
                                            <?php if ($item['unit_price'] < $item['normal_price']): ?>
                                                <span class="text-muted text-decoration-line-through ms-1"><?= format_rupiah($item['normal_price']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (! $item['stock_valid']): ?>
                                            <div class="small text-danger fw-semibold mt-1"><i class="bi bi-exclamation-circle me-1"></i>Stok tersisa <?= (int) $item['live_stock'] ?> pcs</div>
                                        <?php else: ?>
                                            <div class="small text-muted" style="font-size: 0.75rem;">Stok tersedia: <?= (int) $item['live_stock'] ?> pcs</div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Quantity & Delete -->
                                <div class="d-flex align-items-center justify-content-between justify-content-sm-end gap-3 pt-2 pt-sm-0 border-top border-sm-0">
                                    <form action="<?= site_url('cart/update') ?>" method="post" class="d-flex align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="cart_item_id" value="<?= $item['cart_item_id'] ?>">
                                        <div class="input-group input-group-sm" style="width: 112px;">
                                            <button class="btn btn-outline-secondary" type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>">-</button>
                                            <input type="text" class="form-control text-center fw-bold bg-white" value="<?= $item['quantity'] ?>" readonly>
                                            <button class="btn btn-outline-secondary" type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>" <?= $item['quantity'] >= $item['live_stock'] ? 'disabled' : '' ?>>+</button>
                                        </div>
                                    </form>

                                    <div class="text-end" style="min-width: 105px;">
                                        <div class="fw-bold text-dark"><?= format_rupiah($item['line_total']) ?></div>
                                    </div>

                                    <form action="<?= site_url('cart/remove') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="cart_item_id" value="<?= $item['cart_item_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" title="Hapus Produk"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Summary & Promo Box -->
                <div class="col-lg-4">
                    <div class="glow-card p-4 sticky-lg-top" style="top: 96px;">
                        <h5 class="font-serif-luxury fw-bold mb-3">Ringkasan Belanja</h5>

                        <!-- Promo Input -->
                        <form action="<?= site_url('cart/apply-promo') ?>" method="post" class="mb-3">
                            <?= csrf_field() ?>
                            <label class="form-label small fw-semibold">Kode Voucher / Kupon</label>
                            <div class="input-group">
                                <input type="text" name="promo_code" value="<?= esc($summary['applied_promo']['code'] ?? '') ?>" class="form-control form-control-sm text-uppercase" placeholder="Contoh: GLOW15">
                                <button type="submit" class="btn btn-sm btn-glow px-3">Pakai</button>
                            </div>
                        </form>

                        <?php if (! empty($summary['applied_promo'])): ?>
                            <div class="alert alert-success py-2 px-3 small rounded-3 d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-tag-fill me-1"></i><strong><?= esc($summary['applied_promo']['code']) ?></strong> aktif</span>
                                <form action="<?= site_url('cart/apply-promo') ?>" method="post" class="m-0">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="promo_code" value="">
                                    <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Hapus</button>
                                </form>
                            </div>
                        <?php elseif (! empty($activeVouchers)): ?>
                            <div class="mb-3">
                                <div class="small text-muted mb-1">Voucher tersedia:</div>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach (array_slice($activeVouchers, 0, 3) as $v): ?>
                                        <form action="<?= site_url('cart/apply-promo') ?>" method="post" class="m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="promo_code" value="<?= esc($v['code']) ?>">
                                            <button type="submit" class="badge rounded-pill border-0 bg-soft-pink text-rose px-2.5 py-1.5" style="cursor:pointer;">
                                                <i class="bi bi-ticket-perforated me-1"></i><?= esc($v['code']) ?>
                                            </button>
                                        </form>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <hr>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Produk Dipilih (<?= (int) $summary['selected_qty'] ?> pcs)</span>
                            <span class="fw-semibold"><?= format_rupiah($summary['subtotal']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Diskon Promo</span>
                            <span class="text-success fw-semibold">- <?= format_rupiah($summary['discount_amount']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between small mb-3">
                            <span class="text-muted">Estimasi Ongkir</span>
                            <span class="fw-semibold"><?= $summary['shipping_cost'] <= 0 && $summary['subtotal'] > 0 ? 'GRATIS' : format_rupiah($summary['shipping_cost']) ?></span>
                        </div>

                        <?php if ($summary['free_ship_min'] > 0 && $summary['subtotal'] > 0 && $summary['subtotal'] < $summary['free_ship_min']): ?>
                            <div class="p-2.5 p-2 rounded-3 bg-cream border small text-muted mb-3">
                                <i class="bi bi-truck text-rose me-1"></i>Tambah <strong><?= format_rupiah($summary['free_ship_min'] - $summary['subtotal']) ?></strong> lagi untuk <strong>Gratis Ongkir REG!</strong>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
                            <span class="fw-bold">Total Pembayaran</span>
                            <span class="fs-4 fw-bold text-rose"><?= format_rupiah($summary['grand_total']) ?></span>
                        </div>

                        <?php if ($summary['selected_count'] > 0): ?>
                            <a href="<?= site_url('checkout') ?>" class="btn btn-glow w-100 py-2.5">
                                Lanjut ke Checkout <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        <?php else: ?>
                            <button class="btn btn-secondary w-100 py-2.5 rounded-pill" disabled>Pilih Produk Terlebih Dahulu</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
