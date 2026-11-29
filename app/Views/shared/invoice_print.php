<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice <?= esc($order['invoice_number']) ?> — GLOW BEAUTY STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #FAF6F7; color: #2C1E24; }
        .invoice-sheet { max-width: 820px; margin: 24px auto; background: #fff; border-radius: 16px; padding: 36px; border: 1px solid #F0DCE3; }
        .text-dark-rose { color: #A94F73; }
        @media print {
            body { background: #fff; }
            .invoice-sheet { border: none; margin: 0; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="invoice-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark-rose mb-1"><?= esc(glow_setting('store_name', 'GLOW BEAUTY STORE')) ?></h1>
            <div class="small text-muted"><?= esc(glow_setting('store_address')) ?></div>
            <div class="small text-muted"><?= esc(glow_setting('store_email')) ?> &bull; <?= esc(glow_setting('store_phone')) ?></div>
        </div>
        <div class="text-end">
            <div class="fw-bold fs-5">INVOICE</div>
            <div class="fw-semibold text-dark-rose"><?= esc($order['invoice_number']) ?></div>
            <div class="small text-muted">Order ID: <?= esc($order['order_code']) ?></div>
            <div class="small text-muted">Tanggal: <?= date('d M Y, H:i', strtotime($order['created_at'])) ?></div>
        </div>
    </div>

    <div class="row g-3 mb-4 small">
        <div class="col-6">
            <div class="text-muted text-uppercase fw-bold mb-1" style="font-size:0.72rem;">Ditujukan Kepada</div>
            <div class="fw-bold"><?= esc($order['recipient_name']) ?></div>
            <div><?= esc($order['recipient_phone']) ?></div>
            <div><?= esc($order['address_line']) ?></div>
            <div><?= esc($order['district']) ?>, <?= esc($order['city']) ?>, <?= esc($order['province']) ?> <?= esc($order['postal_code']) ?></div>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted text-uppercase fw-bold mb-1" style="font-size:0.72rem;">Status &amp; Metode Pembayaran</div>
            <div>Metode: <strong><?= strtoupper($order['payment_method']) ?></strong></div>
            <div>Status Pembayaran: <strong><?= payment_status_label($order['payment_status']) ?></strong></div>
            <div>Status Pesanan: <strong><?= order_status_label($order['order_status']) ?></strong></div>
            <?php if (! empty($order['shipping']['tracking_number'])): ?>
                <div>Resi (<?= esc($order['shipping']['courier_name']) ?>): <strong><?= esc($order['shipping']['tracking_number']) ?></strong></div>
            <?php endif; ?>
        </div>
    </div>

    <table class="table table-bordered align-middle small mb-4">
        <thead class="table-light">
            <tr>
                <th>Produk</th>
                <th class="text-center" style="width:70px;">Qty</th>
                <th class="text-end" style="width:140px;">Harga Satuan</th>
                <th class="text-end" style="width:150px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order['items'] as $it): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= esc($it['product_name']) ?></div>
                        <?php if (! empty($it['variant_name'])): ?>
                            <div class="text-muted" style="font-size:0.78rem;">Varian: <?= esc($it['variant_name']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= (int) $it['quantity'] ?></td>
                    <td class="text-end"><?= format_rupiah($it['unit_price']) ?></td>
                    <td class="text-end fw-semibold"><?= format_rupiah($it['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row justify-content-end mb-4">
        <div class="col-md-5 small">
            <div class="d-flex justify-content-between py-1"><span>Subtotal</span><span><?= format_rupiah($order['subtotal']) ?></span></div>
            <div class="d-flex justify-content-between py-1 text-success"><span>Diskon <?= $order['voucher_code'] ? '(' . esc($order['voucher_code']) . ')' : '' ?></span><span>-<?= format_rupiah($order['discount_amount']) ?></span></div>
            <div class="d-flex justify-content-between py-1"><span>Biaya Pengiriman</span><span><?= (float) $order['shipping_cost'] <= 0 ? 'GRATIS' : format_rupiah($order['shipping_cost']) ?></span></div>
            <div class="d-flex justify-content-between py-2 border-top fw-bold fs-6 text-dark-rose"><span>GRAND TOTAL</span><span><?= format_rupiah($order['grand_total']) ?></span></div>
        </div>
    </div>

    <div class="text-center small text-muted border-top pt-3">
        Terima kasih telah berbelanja di <?= esc(glow_setting('store_name', 'GLOW BEAUTY STORE')) ?>. Invoice ini sah dan diterbitkan otomatis oleh sistem.
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 me-2">Cetak / Simpan PDF</button>
        <button onclick="window.close()" class="btn btn-outline-secondary rounded-pill px-4">Tutup</button>
    </div>
</div>
</body>
</html>
