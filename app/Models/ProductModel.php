<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table          = 'products';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'category_id', 'brand_id', 'sku', 'barcode', 'name', 'slug', 'short_description',
        'description', 'ingredients', 'how_to_use', 'normal_price', 'discount_price',
        'stock', 'low_stock_alert', 'weight_gram', 'skin_type', 'bpom_number',
        'rating_avg', 'review_count', 'sold_count', 'is_featured', 'is_recommended', 'is_new', 'status',
    ];

    public const SKIN_TYPES = [
        'Semua Jenis Kulit',
        'Kulit Normal',
        'Kulit Berminyak',
        'Kulit Kering',
        'Kulit Sensitif',
        'Kulit Kombinasi',
        'Kulit Berjerawat',
    ];

    public function baseCatalogBuilder()
    {
        return $this->select(
            'products.*, categories.name as category_name, categories.slug as category_slug, '
            . 'brands.name as brand_name, brands.slug as brand_slug, '
            . '(SELECT pi.image_path FROM product_images pi WHERE pi.product_id = products.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) as primary_image, '
            . 'COALESCE(NULLIF(products.discount_price, 0), products.normal_price) as effective_price',
            false
        )
            ->join('categories', 'categories.id = products.category_id', 'left')
            ->join('brands', 'brands.id = products.brand_id', 'left');
    }

    public function getFilteredCatalog(array $filters, int $perPage = 12): array
    {
        $builder = $this->baseCatalogBuilder()
            ->where('products.status !=', 'draft')
            ->where('products.status !=', 'archived');

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('products.name', $q)
                ->orLike('products.short_description', $q)
                ->orLike('brands.name', $q)
                ->orLike('categories.name', $q)
                ->orLike('products.sku', $q)
                ->groupEnd();
        }

        if (! empty($filters['category'])) {
            $cat = $filters['category'];
            if (is_numeric($cat)) {
                $builder->where('products.category_id', (int) $cat);
            } else {
                $builder->where('categories.slug', $cat);
            }
        }

        if (! empty($filters['brand'])) {
            $brand = $filters['brand'];
            if (is_numeric($brand)) {
                $builder->where('products.brand_id', (int) $brand);
            } else {
                $builder->where('brands.slug', $brand);
            }
        }

        if (! empty($filters['skin_type'])) {
            $builder->where('products.skin_type', $filters['skin_type']);
        }

        if (! empty($filters['min_price']) && is_numeric($filters['min_price'])) {
            $minPrice = (float) $filters['min_price'];
            $builder->where('COALESCE(NULLIF(products.discount_price, 0), products.normal_price) >=', $minPrice, false);
        }

        if (! empty($filters['max_price']) && is_numeric($filters['max_price'])) {
            $maxPrice = (float) $filters['max_price'];
            $builder->where('COALESCE(NULLIF(products.discount_price, 0), products.normal_price) <=', $maxPrice, false);
        }

        if (! empty($filters['rating']) && is_numeric($filters['rating'])) {
            $builder->where('products.rating_avg >=', (float) $filters['rating']);
        }

        if (! empty($filters['promo'])) {
            $builder->where('products.discount_price IS NOT NULL', null, false)
                ->where('products.discount_price >', 0)
                ->where('products.discount_price < products.normal_price', null, false);
        }

        $sort = $filters['sort'] ?? 'newest';
        switch ($sort) {
            case 'price_asc':
                $builder->orderBy('effective_price', 'ASC');
                break;
            case 'price_desc':
                $builder->orderBy('effective_price', 'DESC');
                break;
            case 'bestseller':
                $builder->orderBy('products.sold_count', 'DESC');
                break;
            case 'rating':
                $builder->orderBy('products.rating_avg', 'DESC');
                break;
            case 'newest':
            default:
                $builder->orderBy('products.created_at', 'DESC')->orderBy('products.id', 'DESC');
                break;
        }

        return [
            'products' => $builder->paginate($perPage),
            'pager'    => $this->pager,
        ];
    }

    public function findDetailBySlug(string $slug): ?array
    {
        return $this->baseCatalogBuilder()
            ->where('products.slug', $slug)
            ->whereIn('products.status', ['active', 'out_of_stock'])
            ->first();
    }

    public function getBestSellers(int $limit = 8): array
    {
        return $this->baseCatalogBuilder()
            ->where('products.status', 'active')
            ->orderBy('products.sold_count', 'DESC')
            ->findAll($limit);
    }

    public function getLatestProducts(int $limit = 8): array
    {
        return $this->baseCatalogBuilder()
            ->where('products.status', 'active')
            ->orderBy('products.created_at', 'DESC')
            ->orderBy('products.id', 'DESC')
            ->findAll($limit);
    }

    public function getRecommendedProducts(int $limit = 8): array
    {
        return $this->baseCatalogBuilder()
            ->where('products.status', 'active')
            ->where('products.is_recommended', 1)
            ->orderBy('products.rating_avg', 'DESC')
            ->findAll($limit);
    }

    public function getPromoProducts(int $limit = 8): array
    {
        return $this->baseCatalogBuilder()
            ->where('products.status', 'active')
            ->where('products.discount_price IS NOT NULL', null, false)
            ->where('products.discount_price >', 0)
            ->where('products.discount_price < products.normal_price', null, false)
            ->orderBy('(products.normal_price - products.discount_price) / products.normal_price', 'DESC', false)
            ->findAll($limit);
    }

    public function getLowStockProducts(int $limit = 20): array
    {
        return $this->baseCatalogBuilder()
            ->where('products.stock <= products.low_stock_alert', null, false)
            ->orderBy('products.stock', 'ASC')
            ->findAll($limit);
    }
}
