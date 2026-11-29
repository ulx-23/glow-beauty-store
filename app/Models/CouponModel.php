<?php

namespace App\Models;

use CodeIgniter\Model;

class CouponModel extends Model
{
    protected $table         = 'coupons';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'code', 'title', 'description', 'discount_type', 'discount_value',
        'min_purchase', 'max_discount', 'target_category_id', 'target_product_id',
        'quota', 'used_count', 'valid_from', 'valid_until', 'is_public', 'is_active',
    ];

    public function getPublicActiveCoupons(): array
    {
        $now = date('Y-m-d H:i:s');
        return $this->where('is_active', 1)
            ->where('is_public', 1)
            ->where('valid_from <=', $now)
            ->where('valid_until >=', $now)
            ->orderBy('id', 'DESC')
            ->findAll();
    }
}
