<?php

namespace App\Models;

use CodeIgniter\Model;

class ShippingModel extends Model
{
    protected $table         = 'shipping';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'courier_name', 'courier_service', 'tracking_number',
        'shipping_cost', 'total_weight_gram', 'shipping_status',
        'shipped_at', 'delivered_at', 'notes',
    ];
}
