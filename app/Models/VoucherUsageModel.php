<?php

namespace App\Models;

use CodeIgniter\Model;

class VoucherUsageModel extends Model
{
    protected $table         = 'voucher_usages';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['voucher_id', 'user_id', 'order_id', 'discount_amount', 'used_at'];
}
