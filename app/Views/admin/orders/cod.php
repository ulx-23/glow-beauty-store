<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="small text-muted">Menunggu Konfirmasi COD</div>
            <div class="fs-4 fw-bold text-warning mt-1"><?= (int) ($codSummary['waiting_confirm'] ?? 0) ?> Pesanan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="small text-muted">COD Belum Dibayar (Dalam Pengiriman)</div>
            <div class="fs-4 fw-bold text-info mt-1"><?= (int) ($codSummary['unpaid_cod'] ?? 0) ?> Pesanan</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="small text-muted">Total Pendapatan COD Diterima (Lunas)</div>
            <div class="fs-4 fw-bold" style="color:var(--adm-dark-rose);"><?= format_rupiah($codSummary['paid_cod_revenue'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="admin-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/orders/cod') ?>" class="btn btn-sm rounded-pill <?= $status === '' ? 'btn-adm-primary' : 'btn-light border' ?>">Semua COD</a>
            <a href="<?= site_url('admin/orders/cod?status=pending_confirmation') ?>" class="btn btn-sm rounded-pill <?= $status === 'pending_confirmation' ? 'btn-warning' : 'btn-light border' ?>">Menunggu Konfirmasi</a>
            <a href="<?= site_url('admin/orders/cod?status=unpaid') ?>" class="btn btn-sm rounded-pill <?= $status === 'unpaid' ? 'btn-info text-white' : 'btn-light border' ?>">Belum Lunas</a>
            <a href="<?= site_url('admin/orders/cod?status=paid') ?>" class="btn btn-sm rounded-pill <?= $status === 'paid' ? 'btn-success' : 'btn-light border' ?>">Sudah Lunas</a>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="adm-empty-state"><i class="bi bi-cash-coin"></i><div class="small">Tidak ada pesanan COD pada status ini.</div></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr><th>Invoice</th><th>Penerima &amp; Alamat</th><th class="text-end">Nominal COD</th><th>Pembayaran</th><th>Status Pesanan</th><th class="text-end">Aksi Cepat</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><a href="<?= site_url('admin/orders/' . (int) $o['id']) ?>" class="fw-bold text-decoration-none" style="color:var(--adm-dark-rose);"><?= esc($o['invoice_number']) ?></a></td>
                        <td>
                            <div class="fw-semibold"><?= esc($o['recipient_name']) ?> (<?= esc($o['recipient_phone']) ?>)</div>
                            <div class="text-muted" style="font-size:0.74rem;"><?= esc($o['city']) ?>, <?= esc($o['province']) ?></div>
                        </td>
                        <td class="text-end fw-bold"><?= format_rupiah($o['grand_total']) ?></td>
                        <td><span class="badge rounded-pill <?= payment_status_badge($o['payment_status']) ?>"><?= esc(payment_status_label($o['payment_status'])) ?></span></td>
                        <td><span class="badge rounded-pill <?= order_status_badge($o['order_status']) ?>"><?= esc(order_status_label($o['order_status'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($o['order_status'] === 'pending_confirmation'): ?>
                                <form action="<?= site_url('admin/orders/' . (int) $o['id'] . '/confirm-cod') ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-adm-primary py-1 px-2">Konfirmasi COD</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($o['payment_status'] !== 'paid' && $o['order_status'] !== 'cancelled'): ?>
                                <form action="<?= site_url('admin/orders/' . (int) $o['id'] . '/confirm-cod-paid') ?>" method="post" class="d-inline js-confirm-form" data-confirm="Konfirmasi uang COD untuk <?= esc($o['invoice_number']) ?> benar-benar telah diterima?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-success rounded-3 py-1 px-2">Terima Tunai</button>
                                </form>
                            <?php endif; ?>
                            <a href="<?= site_url('admin/orders/' . (int) $o['id']) ?>" class="btn btn-sm btn-light border rounded-3 py-1 px-2">Detail</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $pager->links('default', 'glow_pager') ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
