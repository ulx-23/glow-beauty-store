<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Tambah Brand Kosmetik</h6>
            <form action="<?= site_url('admin/brands/store') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Brand</label>
                    <input type="text" name="name" class="form-control" required placeholder="Contoh: Maison Rose">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tagline Singkat</label>
                    <input type="text" name="tagline" class="form-control" placeholder="Luxury Skincare Lab">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Brand</label>
                    <textarea name="description" rows="2" class="form-control"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Logo Brand (Opsional)</label>
                    <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                </div>
                <input type="hidden" name="is_featured" value="1">
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn-glow w-100">Simpan Brand</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Daftar Brand Kosmetik (<?= count($brands) ?>)</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Brand</th>
                            <th>Tagline</th>
                            <th>Jumlah Produk</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($brands as $b): ?>
                        <tr>
                            <td class="fw-bold text-rose"><?= esc($b['name']) ?></td>
                            <td><?= esc($b['tagline']) ?></td>
                            <td><?= (int) $b['product_count'] ?> produk</td>
                            <td><?= (int) $b['is_active'] === 1 ? '<span class="badge bg-success-subtle text-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                            <td class="text-end">
                                <form action="<?= site_url('admin/brands/' . (int) $b['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus brand ini?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
