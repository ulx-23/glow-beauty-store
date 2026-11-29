<?= $this->extend('layouts/frontend') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-3">
                <?= view('partials/account_sidebar') ?>
            </div>

            <div class="col-lg-9">
                <div class="glow-card p-4">
                    <h5 class="font-serif-luxury fw-bold mb-3">Notifikasi Aktivitas &amp; Pesanan</h5>

                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-5 text-muted">Belum ada notifikasi terbaru.</div>
                    <?php else: ?>
                        <div class="d-grid gap-2">
                            <?php foreach ($notifications as $n): ?>
                            <div class="p-3 rounded-4 border bg-white d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="fw-bold small text-rose"><?= esc($n['title']) ?></div>
                                    <div class="small text-dark mt-1"><?= esc($n['message']) ?></div>
                                </div>
                                <div class="small text-muted text-nowrap"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
