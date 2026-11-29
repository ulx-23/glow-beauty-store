<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentNotificationModel extends Model
{
    protected $table         = 'payment_notifications';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'order_id', 'payment_id', 'midtrans_order_id', 'transaction_id',
        'transaction_status', 'fraud_status', 'payment_type', 'status_code',
        'gross_amount', 'signature_key', 'signature_valid', 'idempotency_key',
        'processed', 'processed_at', 'processing_note', 'payload', 'created_at',
    ];
}
