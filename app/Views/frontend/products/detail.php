<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<?php
$normal    = (float) $product['normal_price'];
$discount  = $product['discount_price'] !== null ? (float) $product['discount_price'] : null;
$effPrice  = effective_price($normal, $discount);
$discPct   = discount_percent($normal, $discount);
$mainImage = ! empty($images) ? $images[0]['image_path'] : ($product['primary_image'] ?? null);
$inStock   = (int) $product['stock'] > 0 && $product['status'] === 'active';
?>

<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= site_url('/') ?>">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= site_url('products') ?>">Produk</a></li>
                <?php if (! empty($product['category_slug'])): ?>
                    <li class="breadcrumb-item"><a href="<?= site_url('products?category=' . esc($product['category_slug'])) ?>"><?= esc($product['category_name']) ?></a></li>
                <?php endif; ?>
                <li class="breadcrumb-item active text-truncate" style="max-width: 240px;"><?= esc($product['name']) ?></li>
            </ol>
        </nav>

        <div class="row g-4 g-lg-5 mb-5">
            <!-- Left: Gallery -->
            <div class="col-lg-5">
                <div class="glow-card p-3">
                    <div class="rounded-4 overflow-hidden bg-cream mb-3" style="aspect-ratio: 1/1;">
                        <img id="mainProductImage" src="<?= product_image_url($mainImage) ?>" alt="<?= esc($product['name']) ?>" class="w-100 h-100 object-fit-cover">
                    </div>

                    <?php if (count($images) > 1): ?>
                    <div class="d-flex gap-2 overflow-auto pb-1">
                        <?php foreach ($images as $idx => $im): ?>
                            <button type="button" class="p-0 border rounded-3 overflow-hidden bg-white flex-shrink-0 js-thumb-btn <?= $idx === 0 ? 'border-danger border-2' : '' ?>"
                                    style="width: 68px; height: 68px;"
                                    data-src="<?= product_image_url($im['image_path']) ?>">
                                <img src="<?= product_image_url($im['image_path']) ?>" alt="Thumb" class="w-100 h-100 object-fit-cover">
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Product Details & Add to Cart -->
            <div class="col-lg-7">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <a href="<?= site_url('products?brand=' . esc($product['brand_slug'])) ?>" class="badge rounded-pill bg-soft-pink text-rose px-3 py-1.5 text-uppercase fw-bold">
                        <?= esc($product['brand_name']) ?>
                    </a>
                    <?php if (! empty($product['bpom_number'])): ?>
                        <span class="badge rounded-pill bg-success-subtle text-success px-3 py-1.5">
                            <i class="bi bi-shield-check me-1"></i>BPOM: <?= esc($product['bpom_number']) ?>
                        </span>
                    <?php endif; ?>
                    <span class="badge rounded-pill bg-light text-dark border px-3 py-1.5"><?= esc($product['skin_type']) ?></span>
                </div>

                <h1 class="font-serif-luxury h2 fw-bold mb-2"><?= esc($product['name']) ?></h1>

                <div class="d-flex flex-wrap align-items-center gap-3 small text-muted mb-3">
                    <div><?= render_stars((float) $product['rating_avg']) ?> <strong class="text-dark ms-1"><?= number_format((float) $product['rating_avg'], 1) ?></strong> (<?= (int) $product['review_count'] ?> ulasan)</div>
                    <span>&bull;</span>
                    <div><strong><?= (int) $product['sold_count'] ?></strong> terjual</div>
                    <span>&bull;</span>
                    <div>Berat: <strong id="displayWeight"><?= (int) $product['weight_gram'] ?></strong> gr</div>
                </div>

                <!-- Dynamic Price Display -->
                <div class="p-3.5 p-3 rounded-4 mb-4 glow-price-surface">
                    <div class="d-flex align-items-baseline gap-2">
                        <span id="displayEffectivePrice" class="fs-2 fw-bold text-rose"><?= format_rupiah($effPrice) ?></span>
                        <span id="displayNormalPrice" class="text-muted text-decoration-line-through <?= $discPct > 0 ? '' : 'd-none' ?>"><?= format_rupiah($normal) ?></span>
                        <span id="displayDiscBadge" class="badge rounded-pill bg-danger-subtle text-danger <?= $discPct > 0 ? '' : 'd-none' ?>">Hemat <?= $discPct ?>%</span>
                    </div>
                </div>

                <?php if (! empty($product['short_description'])): ?>
                    <p class="text-muted mb-4"><?= esc($product['short_description']) ?></p>
                <?php endif; ?>

                <form action="<?= site_url('cart/add') ?>" method="post" id="productCartForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="variant_id" id="selectedVariantId" value="<?= ! empty($variants) ? (int) $variants[0]['id'] : '' ?>">

                    <!-- Variants Selector -->
                    <?php if (! empty($variants)): ?>
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-uppercase text-muted mb-2">
                            Pilih <?= esc($variants[0]['variant_type'] ?? 'Varian') ?>:
                        </label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($variants as $idx => $v):
                                $vNormal = $v['price'] !== null ? (float) $v['price'] : $normal;
                                $vDisc   = $v['discount_price'] !== null ? (float) $v['discount_price'] : null;
                                $vEff    = effective_price($vNormal, $vDisc);
                                $vPct    = discount_percent($vNormal, $vDisc);
                                $vStock  = min((int) $v['stock'], (int) $product['stock']);
                            ?>
                            <button type="button"
                                    class="variant-chip js-variant-chip <?= $idx === 0 ? 'active' : '' ?>"
                                    data-id="<?= (int) $v['id'] ?>"
                                    data-eff="<?= $vEff ?>"
                                    data-eff-fmt="<?= format_rupiah($vEff) ?>"
                                    data-normal-fmt="<?= format_rupiah($vNormal) ?>"
                                    data-pct="<?= $vPct ?>"
                                    data-stock="<?= $vStock ?>"
                                    data-weight="<?= (int) ($v['weight_gram'] ?: $product['weight_gram']) ?>">
                                <?php if (! empty($v['color_hex'])): ?>
                                    <span class="variant-swatch" style="background-color: <?= esc($v['color_hex']) ?>;"></span>
                                <?php endif; ?>
                                <?= esc($v['variant_name']) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Quantity & Stock -->
                    <div class="d-flex flex-wrap align-items-center gap-4 mb-4">
                        <div>
                            <label class="form-label small fw-bold text-uppercase text-muted d-block mb-1">Jumlah</label>
                            <div class="input-group" style="width: 138px;">
                                <button class="btn btn-outline-secondary" type="button" id="btnQtyMinus">-</button>
                                <input type="number" name="quantity" id="detailQuantity" class="form-control text-center fw-bold" value="1" min="1" max="<?= max(1, (int) (! empty($variants) ? min((int) $variants[0]['stock'], (int) $product['stock']) : $product['stock'])) ?>">
                                <button class="btn btn-outline-secondary" type="button" id="btnQtyPlus">+</button>
                            </div>
                        </div>

                        <div class="pt-3">
                            <span class="small text-muted">Stok Tersedia: </span>
                            <strong id="displayStockCount" class="<?= $inStock ? 'text-success' : 'text-danger' ?>">
                                <?= ! empty($variants) ? min((int) $variants[0]['stock'], (int) $product['stock']) : (int) $product['stock'] ?> pcs
                            </strong>
                        </div>
                    </div>

                    <!-- CTA Buttons -->
                    <div class="d-flex flex-wrap gap-3">
                        <button type="button"
                                id="btnDetailAddCart"
                                class="btn btn-glow px-4 py-2.5 flex-grow-1 flex-sm-grow-0 js-add-to-cart"
                                data-product-id="<?= (int) $product['id'] ?>"
                                data-variant-id="<?= ! empty($variants) ? (int) $variants[0]['id'] : '' ?>"
                                data-use-detail-qty="1"
                                <?= ! $inStock ? 'disabled' : '' ?>>
                            <i class="bi bi-bag-plus me-2"></i><?= $inStock ? 'Tambah ke Keranjang' : 'Stok Sedang Habis' ?>
                        </button>

                        <?php if ($inStock): ?>
                        <button type="submit" name="buy_now" value="1" class="btn btn-glow-outline px-4 py-2.5">
                            Beli Sekarang
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabs: Description, Ingredients, How to Use, Reviews -->
        <div class="glow-card p-4 p-lg-5 mb-5">
            <ul class="nav nav-pills gap-2 mb-4 border-bottom pb-3" role="tablist">
                <li class="nav-item"><button class="nav-link active rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tabDesc" type="button">Deskripsi Lengkap</button></li>
                <li class="nav-item"><button class="nav-link rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tabIngr" type="button">Komposisi / Ingredients</button></li>
                <li class="nav-item"><button class="nav-link rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tabHow" type="button">Cara Pemakaian</button></li>
                <li class="nav-item"><button class="nav-link rounded-pill px-4" data-bs-toggle="pill" data-bs-target="#tabRev" type="button">Ulasan Pelanggan (<?= count($reviews) ?>)</button></li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tabDesc">
                    <div class="lh-lg"><?= nl2br(esc($product['description'])) ?></div>
                </div>
                <div class="tab-pane fade" id="tabIngr">
                    <p class="mb-0 lh-lg"><?= nl2br(esc($product['ingredients'] ?: 'Informasi komposisi tertera pada kemasan produk resmi berizin BPOM.')) ?></p>
                </div>
                <div class="tab-pane fade" id="tabHow">
                    <p class="mb-0 lh-lg"><?= nl2br(esc($product['how_to_use'] ?: 'Gunakan secara teratur pagi dan malam pada kulit yang telah dibersihkan.')) ?></p>
                </div>
                <div class="tab-pane fade" id="tabRev">
                    <?php if (! empty($eligibleOrderId)): ?>
                        <div class="p-4 rounded-4 bg-cream border mb-4">
                            <h6 class="fw-bold mb-3"><i class="bi bi-star-fill text-gold me-1"></i>Tulis Ulasan Produk Ini</h6>
                            <form action="<?= site_url('account/reviews/store') ?>" method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= (int) $eligibleOrderId ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <div class="row g-3">
                                    <div class="col-sm-4">
                                        <label class="form-label small fw-semibold">Rating Bintang</label>
                                        <select name="rating" class="form-select" required>
                                            <option value="5">5 Bintang — Sangat Puas</option>
                                            <option value="4">4 Bintang — Puas</option>
                                            <option value="3">3 Bintang — Cukup</option>
                                            <option value="2">2 Bintang — Kurang</option>
                                            <option value="1">1 Bintang — Tidak Sesuai</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-8">
                                        <label class="form-label small fw-semibold">Foto Ulasan (Opsional)</label>
                                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Pengalaman Pemakaian Anda</label>
                                        <textarea name="comment" rows="3" class="form-control" required minlength="10" placeholder="Ceritakan tekstur, aroma, dan hasil produk pada kulit Anda..."></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-glow btn-sm">Kirim Ulasan</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($reviews)): ?>
                        <div class="text-center py-4 text-muted">Belum ada ulasan untuk produk ini.</div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($reviews as $rv): ?>
                            <div class="p-3.5 p-3 rounded-4 border bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="fw-bold small"><?= esc($rv['customer_name'] ?? 'Pelanggan Glow') ?> <span class="badge bg-success-subtle text-success ms-1">Verified Buyer</span></div>
                                    <div class="small text-muted"><?= date('d M Y', strtotime($rv['created_at'])) ?></div>
                                </div>
                                <div class="mb-2"><?= render_stars((float) $rv['rating']) ?></div>
                                <p class="small mb-2"><?= esc($rv['comment']) ?></p>
                                <?php if (! empty($rv['photo_path'])): ?>
                                    <img src="<?= product_image_url($rv['photo_path']) ?>" alt="Review Photo" class="rounded-3 border mt-1" style="max-height: 110px;">
                                <?php endif; ?>
                                <?php if (! empty($rv['admin_reply'])): ?>
                                    <div class="mt-2 p-2 px-3 rounded-3 bg-soft-pink small">
                                        <strong class="text-rose">Balasan Admin Glow Beauty:</strong> <?= esc($rv['admin_reply']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (! empty($relatedProducts)): ?>
        <div>
            <h3 class="font-serif-luxury h4 fw-bold mb-4">Produk Serupa Pilihan</h3>
            <div class="row g-3 g-md-4 row-cols-2 row-cols-lg-4">
                <?php foreach ($relatedProducts as $rp): ?>
                    <div class="col"><?= view('partials/product_card', ['p' => $rp]) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mainImg = document.getElementById('mainProductImage');
    document.querySelectorAll('.js-thumb-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            mainImg.src = btn.dataset.src;
            document.querySelectorAll('.js-thumb-btn').forEach(b => b.classList.remove('border-danger', 'border-2'));
            btn.classList.add('border-danger', 'border-2');
        });
    });

    const qtyInput = document.getElementById('detailQuantity');
    document.getElementById('btnQtyMinus')?.addEventListener('click', () => {
        const v = Math.max(1, parseInt(qtyInput.value || '1', 10) - 1);
        qtyInput.value = v;
    });
    document.getElementById('btnQtyPlus')?.addEventListener('click', () => {
        const max = parseInt(qtyInput.max || '99', 10);
        const v = Math.min(max, parseInt(qtyInput.value || '1', 10) + 1);
        qtyInput.value = v;
    });

    document.querySelectorAll('.js-variant-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.js-variant-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');

            const vid = chip.dataset.id;
            const stock = parseInt(chip.dataset.stock || '0', 10);
            const pct = parseInt(chip.dataset.pct || '0', 10);

            document.getElementById('selectedVariantId').value = vid;
            const addBtn = document.getElementById('btnDetailAddCart');
            if (addBtn) {
                addBtn.dataset.variantId = vid;
                addBtn.disabled = stock <= 0;
                addBtn.innerHTML = stock > 0
                    ? '<i class="bi bi-bag-plus me-2"></i>Tambah ke Keranjang'
                    : '<i class="bi bi-x-circle me-2"></i>Varian Habis';
            }

            document.getElementById('displayEffectivePrice').textContent = chip.dataset.effFmt;
            const normEl = document.getElementById('displayNormalPrice');
            const badgeEl = document.getElementById('displayDiscBadge');
            if (pct > 0) {
                normEl.textContent = chip.dataset.normalFmt;
                normEl.classList.remove('d-none');
                badgeEl.textContent = 'Hemat ' + pct + '%';
                badgeEl.classList.remove('d-none');
            } else {
                normEl.classList.add('d-none');
                badgeEl.classList.add('d-none');
            }

            document.getElementById('displayStockCount').textContent = stock + ' pcs';
            document.getElementById('displayWeight').textContent = chip.dataset.weight;
            qtyInput.max = Math.max(1, stock);
            if (parseInt(qtyInput.value, 10) > stock && stock > 0) {
                qtyInput.value = stock;
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
