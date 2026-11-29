<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Status Navigation Pills -->
<div class="admin-card p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-1.5 gap-1">
            <?php
            $curSt = $filters['order_status'];
            $tabs = [
                ''                     => 'Semua',
                'pending_confirmation' => 'Menunggu Konfirmasi',
                'pending_payment'      => 'Menunggu Pembayaran',
                'payment_success'      => 'Pembayaran Berhasil',
                'processing'           => 'Diproses',
                'packed'               => 'Dikemas',
                'shipped'              => 'Dikirim',
                'completed'            => 'Selesai',
                'cancelled'            => 'Dibatalkan',
            ];
            foreach ($tabs as $tk => $tl): ?>
                <a href="<?= site_url('admin/orders' . ($tk !== '' ? '?order_status=' . $tk : '')) ?>"
                   class="btn btn-sm rounded-pill <?= ($curSt === $tk && $preset === '') ? 'btn-adm-primary py-1 px-3' : 'btn-light border py-1 px-2.5 px-2' ?>">
                    <?= esc($tl) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <a href="<?= site_url('admin/orders/export') ?>" class="btn btn-sm btn-adm-outline"><i class="bi bi-file-earmark-excel me-1"></i>Export Excel</a>
    </div>
</div>

<!-- Search & Filter + Orders Table -->
<div class="admin-card p-4">
    <form action="<?= site_url('admin/orders') ?>" method="get" class="row g-2 align-items-end mb-4">
        <?php if ($preset !== ''): ?><input type="hidden" name="preset" value="<?= esc($preset) ?>"><?php endif; ?>
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Pencarian Invoice / Pelanggan</label>
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" placeholder="INV/GBS/... atau nama">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Metode Pembayaran</label>
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">Semua Metode</option>
                <option value="midtrans" <?= $filters['payment_method'] === 'midtrans' ? 'selected' : '' ?>>Midtrans Online</option>
                <option value="cod" <?= $filters['payment_method'] === 'cod' ? 'selected' : '' ?>>COD</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Status Pesanan</label>
            <select name="order_status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <?php foreach (['pending_confirmation','pending_payment','payment_success','processing','packed','shipped','completed','cancelled'] as $st): ?>
                    <option value="<?= $st ?>" <?= $filters['order_status'] === $st ? 'selected' : '' ?>><?= esc(order_status_label($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Dari Tanggal</label>
            <input type="date" name="date_from" value="<?= esc($filters['date_from']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted mb-1">Sampai</label>
            <input type="date" name="date_to" value="<?= esc($filters['date_to']) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-sm btn-dark rounded-3">Cari</button>
        </div>
    </form>

    <?php if (empty($orders)): ?>
        <div class="adm-empty-state"><i class="bi bi-receipt"></i><div class="small">Tidak ada pesanan yang sesuai filter.</div></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle small">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Pelanggan &amp; Tujuan</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th class="text-end">Total</th>
                        <th>Pembayaran</th>
                        <th>Status Pesanan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('admin/orders/' . (int) $o['id']) ?>" class="fw-bold text-decoration-none" style="color:var(--adm-dark-rose);"><?= esc($o['invoice_number']) ?></a>
                            <div class="text-muted" style="font-size:0.72rem;"><?= esc($o['order_code']) ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= esc($o['recipient_name']) ?></div>
                            <div class="text-muted" style="font-size:0.73rem;"><?= esc($o['city']) ?> &bull; <?= esc($o['recipient_phone']) ?></div>
                        </td>
                        <td class="text-muted"><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></td>
                        <td><span class="badge rounded-pill bg-light text-dark border"><?= strtoupper($o['payment_method']) ?></span></td>
                        <td class="text-end fw-bold"><?= format_rupiah($o['grand_total']) ?></td>
                        <td><span class="badge rounded-pill <?= payment_status_badge($o['payment_status']) ?>"><?= esc(payment_status_label($o['payment_status'])) ?></span></td>
                        <td><span class="badge rounded-pill <?= order_status_badge($o['order_status']) ?>"><?= esc(order_status_label($o['order_status'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= site_url('admin/orders/' . (int) $o['id']) ?>" class="btn btn-sm btn-adm-outline py-1 px-2.5 px-2">Kelola</a>
                            <a href="<?= site_url('admin/orders/' . (int) $o['id'] . '/invoice') ?>" target="_blank" class="btn btn-sm btn-light border rounded-3 py-1 px-2" title="Cetak Invoice"><i class="bi bi-printer"></i></a>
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
