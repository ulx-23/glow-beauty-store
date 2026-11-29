<?php
/** @var array $p */
$normal   = (float) $p['normal_price'];
$discount = $p['discount_price'] !== null ? (float) $p['discount_price'] : null;
$effPrice = effective_price($normal, $discount);
$discPct  = discount_percent($normal, $discount);
$inStock  = (int) $p['stock'] > 0 && ($p['status'] ?? 'active') === 'active';
?>
<div class="glow-product-card">
    <div class="glow-product-media">
        <?php if ($discPct > 0): ?>
            <span class="glow-discount-tag">-<?= $discPct ?>%</span>
        <?php endif; ?>
        <?php if (! $inStock): ?>
            <span class="badge bg-dark position-absolute top-0 end-0 m-2 rounded-pill z-2">Stok Habis</span>
        <?php endif; ?>
        <a href="<?= site_url('product/' . esc($p['slug'])) ?>" class="d-block w-100 h-100">
            <img src="<?= product_image_url($p['primary_image'] ?? null) ?>" alt="<?= esc($p['name']) ?>" loading="lazy">
        </a>
        <?php if (! empty($p['skin_type'])): ?>
            <span class="glow-skin-tag"><?= esc($p['skin_type']) ?></span>
        <?php endif; ?>
    </div>

    <div class="glow-product-body">
        <div class="glow-product-brand"><?= esc($p['brand_name'] ?? 'Glow Beauty') ?></div>
        <a href="<?= site_url('product/' . esc($p['slug'])) ?>" class="glow-product-title">
            <?= esc($p['name']) ?>
        </a>

        <div class="d-flex align-items-center gap-1 small mb-2">
            <?= render_stars((float) ($p['rating_avg'] ?? 0)) ?>
            <span class="text-muted ms-1" style="font-size: 0.76rem;">
                <?= number_format((float) ($p['rating_avg'] ?? 0), 1) ?> &bull; <?= (int) ($p['sold_count'] ?? 0) ?> terjual
            </span>
        </div>

        <div class="mt-auto pt-2 d-flex align-items-end justify-content-between gap-2">
            <div>
                <div class="glow-price-current"><?= format_rupiah($effPrice) ?></div>
                <?php if ($discPct > 0): ?>
                    <div class="glow-price-old ms-0"><?= format_rupiah($normal) ?></div>
                <?php endif; ?>
            </div>

            <?php if ($inStock): ?>
                <button type="button"
                        class="glow-icon-btn js-add-to-cart border-0"
                        style="background: var(--glow-soft-pink); color: var(--glow-dark-rose);"
                        data-product-id="<?= (int) $p['id'] ?>"
                        title="Tambah ke Keranjang">
                    <i class="bi bi-bag-plus-fill fs-6"></i>
                </button>
            <?php else: ?>
                <a href="<?= site_url('product/' . esc($p['slug'])) ?>" class="btn btn-sm btn-light rounded-pill small">Detail</a>
            <?php endif; ?>
        </div>
    </div>
</div>
