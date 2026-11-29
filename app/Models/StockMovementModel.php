<?php

namespace App\Models;

use CodeIgniter\Model;

class StockMovementModel extends Model
{
    protected $table         = 'stock_movements';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'product_id', 'variant_id', 'movement_type', 'quantity',
        'stock_before', 'stock_after', 'reference_type', 'reference_id',
        'reason', 'notes', 'created_by', 'created_at',
    ];

    public function getFilteredMovements(array $filters = [], int $perPage = 20): array
    {
        $builder = $this->select('stock_movements.*, products.name as product_name, products.sku as product_sku, product_variants.variant_name, users.name as actor_name')
            ->join('products', 'products.id = stock_movements.product_id', 'left')
            ->join('product_variants', 'product_variants.id = stock_movements.variant_id', 'left')
            ->join('users', 'users.id = stock_movements.created_by', 'left');

        if (! empty($filters['type']) && in_array($filters['type'], ['in', 'out', 'adjustment'], true)) {
            $builder->where('stock_movements.movement_type', $filters['type']);
        }
        if (! empty($filters['product_id']) && is_numeric($filters['product_id'])) {
            $builder->where('stock_movements.product_id', (int) $filters['product_id']);
        }
        if (! empty($filters['q'])) {
            $builder->groupStart()
                ->like('products.name', $filters['q'])
                ->orLike('products.sku', $filters['q'])
                ->orLike('stock_movements.reason', $filters['q'])
                ->groupEnd();
        }
        if (! empty($filters['date_from'])) {
            $builder->where('DATE(stock_movements.created_at) >=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('DATE(stock_movements.created_at) <=', $filters['date_to']);
        }

        return [
            'movements' => $builder->orderBy('stock_movements.created_at', 'DESC')->orderBy('stock_movements.id', 'DESC')->paginate($perPage),
            'pager'     => $this->pager,
        ];
    }
}
