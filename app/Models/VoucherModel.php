<?php

namespace App\Models;

use CodeIgniter\Model;

class VoucherModel extends Model
{
    protected $table         = 'vouchers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'code', 'name', 'description', 'discount_type', 'discount_value',
        'min_purchase', 'max_discount', 'scope_type', 'category_id', 'product_id',
        'usage_limit', 'per_user_limit', 'used_count', 'start_date', 'end_date', 'is_active',
    ];

    public function getActiveVouchers(): array
    {
        $now = date('Y-m-d H:i:s');
        return $this->where('is_active', 1)
            ->where('start_date <=', $now)
            ->where('end_date >=', $now)
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
