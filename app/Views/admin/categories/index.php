<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Tambah Kategori Kosmetik</h6>
            <form action="<?= site_url('admin/categories/store') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori</label>
                    <input type="text" name="name" class="form-control" required placeholder="Contoh: Eye Cream">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Bootstrap Icon Class</label>
                    <input type="text" name="icon" value="bi-stars" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" rows="2" class="form-control"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Urutan Tampil</label>
                    <input type="number" name="sort_order" value="14" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Foto Kategori (Opsional)</label>
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="catFeat" checked>
                    <label class="form-check-label small" for="catFeat">Tampilkan di Kategori Unggulan</label>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="catAct" checked>
                    <label class="form-check-label small" for="catAct">Kategori Aktif</label>
                </div>
                <button type="submit" class="btn btn-glow w-100">Simpan Kategori</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Daftar Kategori (<?= count($categories) ?>)</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Kategori</th>
                            <th>Slug</th>
                            <th>Produk</th>
                            <th>Unggulan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                        <tr>
                            <td class="fw-bold"><i class="bi <?= esc($c['icon'] ?: 'bi-stars') ?> text-rose me-2"></i><?= esc($c['name']) ?></td>
                            <td><code><?= esc($c['slug']) ?></code></td>
                            <td><?= (int) $c['product_count'] ?></td>
                            <td><?= (int) $c['is_featured'] === 1 ? '<span class="badge bg-soft-pink text-rose">Ya</span>' : '-' ?></td>
                            <td><?= (int) $c['is_active'] === 1 ? '<span class="badge bg-success-subtle text-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                            <td class="text-end">
                                <form action="<?= site_url('admin/categories/' . (int) $c['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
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
