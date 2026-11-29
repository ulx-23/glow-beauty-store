<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'midtrans_order_id', 'payment_method', 'payment_type',
        'transaction_id', 'snap_token', 'snap_redirect_url', 'gross_amount',
        'transaction_status', 'fraud_status', 'va_number', 'bank',
        'paid_at', 'expired_at', 'verified_by', 'raw_response',
    ];
}
