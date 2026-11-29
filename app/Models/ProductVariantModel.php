<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductVariantModel extends Model
{
    protected $table         = 'product_variants';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'product_id', 'variant_type', 'variant_name', 'sku',
        'price', 'discount_price', 'stock', 'weight_gram', 'color_hex', 'is_active',
    ];

    public function getActiveByProduct(int $productId): array
    {
        return $this->where('product_id', $productId)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
