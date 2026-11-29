<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="mb-3"><a href="<?= site_url('admin/customers') ?>" class="small text-muted"><i class="bi bi-arrow-left me-1"></i>Kembali ke Data Pelanggan</a></div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-card p-4 mb-4">
            <h6 class="fw-bold mb-2"><?= esc($customer['name']) ?></h6>
            <div class="small text-muted mb-1"><i class="bi bi-envelope me-2"></i><?= esc($customer['email']) ?></div>
            <div class="small text-muted mb-1"><i class="bi bi-whatsapp me-2"></i><?= esc($customer['phone'] ?: '-') ?></div>
            <div class="small text-muted mb-3"><i class="bi bi-calendar me-2"></i>Bergabung: <?= date('d M Y', strtotime($customer['created_at'])) ?></div>
            <span class="badge rounded-pill <?= (int) $customer['is_active'] === 1 ? 'bg-success-subtle text-success' : 'bg-danger' ?>">
                <?= (int) $customer['is_active'] === 1 ? 'Akun Aktif' : 'Nonaktif' ?>
            </span>
        </div>

        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Buku Alamat Pelanggan</h6>
            <?php if (empty($addresses)): ?>
                <div class="small text-muted">Belum ada alamat tersimpan.</div>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($addresses as $ad): ?>
                    <div class="p-2.5 p-2 rounded-3 bg-light small">
                        <div class="fw-bold"><?= esc($ad['label']) ?> — <?= esc($ad['recipient_name']) ?></div>
                        <div class="text-muted"><?= esc($ad['address_line']) ?>, <?= esc($ad['city']) ?>, <?= esc($ad['province']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3">Riwayat Transaksi Pelanggan</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice</th>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Total</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($o['invoice_number']) ?></td>
                            <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
                            <td><?= strtoupper($o['payment_method']) ?></td>
                            <td class="fw-bold text-rose"><?= format_rupiah($o['grand_total']) ?></td>
                            <td><span class="badge rounded-pill <?= payment_status_badge($o['payment_status']) ?>"><?= esc(payment_status_label($o['payment_status'])) ?></span></td>
                            <td><span class="badge rounded-pill <?= order_status_badge($o['order_status']) ?>"><?= esc(order_status_label($o['order_status'])) ?></span></td>
                            <td><a href="<?= site_url('admin/orders/' . (int) $o['id']) ?>" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2">Detail</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
