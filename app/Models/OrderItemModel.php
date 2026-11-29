<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table         = 'order_items';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'order_id', 'product_id', 'variant_id', 'product_name', 'variant_name',
        'product_image', 'normal_price', 'unit_price', 'quantity', 'weight_gram', 'line_total', 'created_at',
    ];
}
