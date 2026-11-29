<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/inquiries') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === '' ? 'btn-adm-primary' : 'btn-light border' ?>">Semua Pertanyaan</a>
            <a href="<?= site_url('admin/inquiries?status=open') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === 'open' ? 'btn-info text-white' : 'btn-light border' ?>">Belum Dijawab</a>
            <a href="<?= site_url('admin/inquiries?status=replied') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === 'replied' ? 'btn-success' : 'btn-light border' ?>">Sudah Dijawab</a>
            <a href="<?= site_url('admin/inquiries?status=closed') ?>" class="btn btn-sm rounded-pill <?= $currentStatus === 'closed' ? 'btn-secondary' : 'btn-light border' ?>">Ditutup</a>
        </div>
    </div>

    <?php if (empty($inquiries)): ?>
        <div class="adm-empty-state"><i class="bi bi-chat-dots"></i><div class="small">Belum ada pertanyaan pelanggan pada kategori ini.</div></div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($inquiries as $inq): ?>
            <div class="p-3.5 p-3 rounded-4 border bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <span class="fw-bold"><?= esc($inq['subject']) ?></span>
                        <span class="badge rounded-pill ms-2 <?= $inq['status'] === 'open' ? 'bg-info text-white' : ($inq['status'] === 'replied' ? 'bg-success-subtle text-success' : 'bg-secondary') ?>"><?= strtoupper($inq['status']) ?></span>
                    </div>
                    <span class="small text-muted"><?= date('d M Y, H:i', strtotime($inq['created_at'])) ?></span>
                </div>
                <div class="small text-muted mb-2">
                    Dari: <strong><?= esc($inq['name']) ?></strong> (<?= esc($inq['email']) ?>)
                    <?php if (! empty($inq['product_name'])): ?>
                        &bull; Produk: <a href="<?= site_url('product/' . esc($inq['product_slug'])) ?>" target="_blank" class="fw-semibold"><?= esc($inq['product_name']) ?></a>
                    <?php endif; ?>
                </div>
                <div class="p-3 rounded-3 bg-light small mb-3"><?= nl2br(esc($inq['question'])) ?></div>

                <form action="<?= site_url('admin/inquiries/' . (int) $inq['id'] . '/reply') ?>" method="post" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold mb-1">Balasan Beauty Advisor / Admin</label>
                        <textarea name="reply" rows="2" class="form-control form-control-sm" placeholder="Tulis jawaban konsultasi..." required><?= esc($inq['reply'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="replied" <?= $inq['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
                            <option value="closed" <?= $inq['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="send_email" value="1" id="em_<?= (int) $inq['id'] ?>" checked>
                            <label class="form-check-label small" for="em_<?= (int) $inq['id'] ?>">Kirim juga ke Email</label>
                        </div>
                        <button type="submit" class="btn btn-sm btn-adm-primary w-100">Simpan Balasan</button>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?= $pager->links('default', 'glow_pager') ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
