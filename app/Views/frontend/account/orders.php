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
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <h5 class="font-serif-luxury fw-bold mb-0">Riwayat Pesanan Saya</h5>
                        <div class="d-flex flex-wrap gap-1">
                            <?php
                            $tabs = [
                                'all'                  => 'Semua',
                                'pending_payment'      => 'Belum Bayar',
                                'pending_confirmation' => 'Konfirmasi COD',
                                'processing'           => 'Diproses',
                                'shipped'              => 'Dikirim',
                                'completed'            => 'Selesai',
                                'cancelled'            => 'Dibatalkan',
                            ];
                            foreach ($tabs as $key => $label): ?>
                                <a href="<?= site_url('account/orders?status=' . $key) ?>" class="btn btn-sm rounded-pill <?= $currentStatus === $key ? 'btn-glow py-1 px-3' : 'btn-light border' ?>">
                                    <?= esc($label) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (empty($orders)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-receipt display-4 text-muted opacity-50"></i>
                            <p class="text-muted mt-3 mb-3">Belum ada pesanan pada kategori status ini.</p>
                            <a href="<?= site_url('products') ?>" class="btn btn-glow btn-sm">Belanja Sekarang</a>
                        </div>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($orders as $o): ?>
                            <div class="p-3.5 p-3 rounded-4 border bg-white">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-2 mb-3">
                                    <div>
                                        <span class="fw-bold"><?= esc($o['invoice_number']) ?></span>
                                        <span class="small text-muted ms-2"><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></span>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <span class="badge rounded-pill <?= payment_status_badge($o['payment_status']) ?>"><?= esc(payment_status_label($o['payment_status'])) ?></span>
                                        <span class="badge rounded-pill <?= order_status_badge($o['order_status']) ?>"><?= esc(order_status_label($o['order_status'])) ?></span>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                    <div class="small">
                                        <div>Penerima: <strong><?= esc($o['recipient_name']) ?></strong> (<?= esc($o['city']) ?>)</div>
                                        <div class="text-muted">Metode: <strong><?= $o['payment_method'] === 'cod' ? 'Cash on Delivery (COD)' : 'Online — Midtrans Snap' ?></strong></div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="text-end">
                                            <div class="small text-muted">Total Belanja</div>
                                            <div class="fw-bold text-rose fs-6"><?= format_rupiah($o['grand_total']) ?></div>
                                        </div>
                                        <a href="<?= site_url('account/orders/' . esc($o['order_code'])) ?>" class="btn btn-sm btn-glow-outline px-3">Detail</a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <?= $pager->links('default', 'glow_pager') ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
