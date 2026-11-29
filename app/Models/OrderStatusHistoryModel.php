<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderStatusHistoryModel extends Model
{
    protected $table         = 'order_status_histories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'order_id', 'old_status', 'new_status', 'old_payment_status',
        'new_payment_status', 'note', 'changed_by', 'changed_by_role', 'created_at',
    ];
}
