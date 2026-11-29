<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderRefundModel extends Model
{
    protected $table         = 'order_refunds';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'refund_code', 'order_id', 'user_id', 'amount', 'refund_type',
        'reason', 'customer_notes', 'admin_notes', 'status',
        'restock_items', 'restocked', 'processed_by', 'processed_at',
    ];

    public function generateRefundCode(): string
    {
        return 'RFD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    }
}
