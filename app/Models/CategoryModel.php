<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table          = 'categories';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'parent_id', 'name', 'slug', 'description', 'icon', 'image',
        'sort_order', 'is_featured', 'is_active',
    ];

    public function getActiveCategories(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    public function getFeaturedCategories(int $limit = 8): array
    {
        return $this->where('is_active', 1)
            ->where('is_featured', 1)
            ->orderBy('sort_order', 'ASC')
            ->findAll($limit);
    }

    public function getWithProductCounts(): array
    {
        return $this->select('categories.*, COUNT(products.id) as product_count')
            ->join('products', 'products.category_id = categories.id AND products.deleted_at IS NULL AND products.status = "active"', 'left')
            ->where('categories.is_active', 1)
            ->groupBy('categories.id')
            ->orderBy('categories.sort_order', 'ASC')
            ->findAll();
    }
}
