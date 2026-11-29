<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Tambah Banner Promosi Homepage</h6>
            <form action="<?= site_url('admin/banners/store') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Label Kecil (Badge)</label>
                    <input type="text" name="badge_text" class="form-control form-control-sm" placeholder="NEW SKINCARE COLLECTION">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Judul Utama Banner <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Reveal Your Natural Beauty" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Sub-headline</label>
                    <textarea name="subtitle" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Teks Tombol</label>
                        <input type="text" name="cta_primary_text" value="Belanja Sekarang" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Link Tujuan</label>
                        <input type="text" name="cta_primary_url" value="products" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Gambar Banner (16:9)</label>
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control form-control-sm">
                </div>
                <button type="submit" class="btn btn-sm btn-adm-primary w-100 py-2">Simpan Banner Promosi</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Daftar Banner Slider Beranda (<?= count($banners) ?>)</h6>
            <div class="d-grid gap-3">
                <?php foreach ($banners as $bn): ?>
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-3 rounded-4 border bg-white">
                    <div class="d-flex align-items-center gap-3">
                        <img src="<?= product_image_url($bn['image_path']) ?>" width="128" height="72" class="rounded-3 object-fit-cover border flex-shrink-0" alt="">
                        <div>
                            <div class="badge bg-soft-pink text-rose mb-1"><?= esc($bn['badge_text'] ?: 'BANNER') ?></div>
                            <div class="fw-bold"><?= esc($bn['title']) ?></div>
                            <div class="small text-muted"><?= esc(character_limiter($bn['subtitle'] ?? '', 90)) ?></div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill <?= (int) $bn['is_active'] === 1 ? 'bg-success-subtle text-success' : 'bg-secondary' ?>">
                            <?= (int) $bn['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                        <form action="<?= site_url('admin/banners/' . (int) $bn['id'] . '/toggle') ?>" method="post"><?= csrf_field() ?><button class="btn btn-sm btn-light border py-1 px-2"><i class="bi bi-power"></i></button></form>
                        <form action="<?= site_url('admin/banners/' . (int) $bn['id'] . '/delete') ?>" method="post" class="js-confirm-form" data-confirm="Hapus banner promosi ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger py-1 px-2"><i class="bi bi-trash"></i></button></form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
