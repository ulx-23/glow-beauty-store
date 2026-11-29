<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <div class="d-flex gap-2 mb-4">
        <a href="<?= site_url('admin/reviews') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === '' ? 'btn-dark' : 'btn-light border' ?>">Semua</a>
        <a href="<?= site_url('admin/reviews?status=approved') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === 'approved' ? 'btn-success' : 'btn-light border' ?>">Disetujui</a>
        <a href="<?= site_url('admin/reviews?status=pending') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === 'pending' ? 'btn-warning' : 'btn-light border' ?>">Pending</a>
        <a href="<?= site_url('admin/reviews?status=rejected') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === 'rejected' ? 'btn-danger' : 'btn-light border' ?>">Ditolak</a>
    </div>

    <div class="d-grid gap-3">
        <?php foreach ($reviews as $rv): ?>
        <div class="p-3 rounded-4 border bg-light">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <strong><?= esc($rv['customer_name']) ?></strong> mengulas
                    <a href="<?= site_url('product/' . esc($rv['product_slug'])) ?>" target="_blank" class="fw-bold text-rose"><?= esc($rv['product_name']) ?></a>
                    <span class="text-muted small ms-2">(<?= esc($rv['invoice_number']) ?>)</span>
                </div>
                <span class="small text-muted"><?= date('d M Y H:i', strtotime($rv['created_at'])) ?></span>
            </div>

            <div class="mb-2"><?= render_stars((float) $rv['rating']) ?></div>
            <p class="small mb-2"><?= esc($rv['comment']) ?></p>
            <?php if (! empty($rv['photo_path'])): ?>
                <img src="<?= product_image_url($rv['photo_path']) ?>" height="80" class="rounded-3 border mb-2" alt="">
            <?php endif; ?>

            <form action="<?= site_url('admin/reviews/' . (int) $rv['id'] . '/moderate') ?>" method="post" class="row g-2 align-items-center mt-2">
                <?= csrf_field() ?>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="approved" <?= $rv['status'] === 'approved' ? 'selected' : '' ?>>Approved (Tampil)</option>
                        <option value="pending" <?= $rv['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="rejected" <?= $rv['status'] === 'rejected' ? 'selected' : '' ?>>Rejected (Sembunyikan)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <input type="text" name="admin_reply" value="<?= esc($rv['admin_reply'] ?? '') ?>" class="form-control form-control-sm" placeholder="Balasan resmi admin (opsional)...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-glow px-3">Simpan</button>
                    <button type="submit" formaction="<?= site_url('admin/reviews/' . (int) $rv['id'] . '/delete') ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus ulasan ini?')"><i class="bi bi-trash"></i></button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    </div>

    <?= $pager->links('default', 'glow_pager') ?>
</div>
<?= $this->endSection() ?>
