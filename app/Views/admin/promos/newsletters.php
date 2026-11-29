<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-2">Kirim Email Broadcast Promo (Gmail SMTP)</h6>
            <p class="small text-muted mb-3">Kirimkan info peluncuran produk baru atau kode voucher ke seluruh pelanggan yang berlangganan newsletter.</p>
            <form action="<?= site_url('admin/newsletters/broadcast') ?>" method="post" class="js-confirm-form" data-confirm="Kirimkan email broadcast ini ke seluruh subscriber newsletter aktif?">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Subjek Email</label>
                    <input type="text" name="subject" class="form-control form-control-sm" placeholder="Promo Eksklusif Glow Beauty Insider Minggu Ini!" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Isi Pesan Promo</label>
                    <textarea name="message" rows="5" class="form-control form-control-sm" placeholder="Halo Beauty Lovers! Gunakan kode voucher GLOW15 untuk diskon 15%..." required></textarea>
                </div>
                <button type="submit" class="btn btn-sm btn-adm-primary w-100 py-2"><i class="bi bi-send me-1"></i>Kirim Broadcast</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="admin-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Daftar Subscriber Newsletter</h6>
                <a href="<?= site_url('admin/newsletters/export') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
            </div>
            <?php if (empty($subscribers)): ?>
                <div class="adm-empty-state"><i class="bi bi-envelope-paper-heart"></i><div class="small">Belum ada pelanggan yang mendaftar newsletter.</div></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead><tr><th>Alamat Email</th><th>Tanggal Berlangganan</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($subscribers as $s): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($s['email']) ?></td>
                                <td class="text-muted"><?= date('d M Y, H:i', strtotime($s['subscribed_at'])) ?></td>
                                <td><span class="badge rounded-pill bg-success-subtle text-success">Aktif</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?= $pager->links('default', 'glow_pager') ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
