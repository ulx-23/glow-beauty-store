<?php

namespace App\Controllers;

use App\Models\BrandModel;
use App\Models\CategoryModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\ProductVariantModel;
use App\Models\ReviewModel;

class ProductController extends BaseController
{
    public function index(): string
    {
        $productModel  = new ProductModel();
        $categoryModel = new CategoryModel();
        $brandModel    = new BrandModel();

        $filters = [
            'q'         => trim((string) $this->request->getGet('q')),
            'category'  => trim((string) $this->request->getGet('category')),
            'brand'     => trim((string) $this->request->getGet('brand')),
            'skin_type' => trim((string) $this->request->getGet('skin_type')),
            'min_price' => trim((string) $this->request->getGet('min_price')),
            'max_price' => trim((string) $this->request->getGet('max_price')),
            'rating'    => trim((string) $this->request->getGet('rating')),
            'promo'     => trim((string) $this->request->getGet('promo')),
            'sort'      => trim((string) ($this->request->getGet('sort') ?: 'newest')),
        ];

        $result = $productModel->getFilteredCatalog($filters, 12);

        return $this->renderFront('frontend/products/index', [
            'pageTitle'  => 'Katalog Produk — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'products'   => $result['products'],
            'pager'      => $result['pager'],
            'filters'    => $filters,
            'categories' => $categoryModel->getWithProductCounts(),
            'brands'     => $brandModel->getActiveBrands(),
            'skinTypes'  => ProductModel::SKIN_TYPES,
        ]);
    }

    public function show(string $slug)
    {
        $productModel = new ProductModel();
        $product      = $productModel->findDetailBySlug($slug);

        if (! $product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        $images   = (new ProductImageModel())->getByProduct((int) $product['id']);
        $variants = (new ProductVariantModel())->getActiveByProduct((int) $product['id']);
        $reviews  = (new ReviewModel())->getApprovedByProduct((int) $product['id']);

        $related = $productModel->baseCatalogBuilder()
            ->where('products.category_id', $product['category_id'])
            ->where('products.id !=', $product['id'])
            ->where('products.status', 'active')
            ->orderBy('products.sold_count', 'DESC')
            ->findAll(4);

        // Check if current logged-in customer is eligible to review this product (has a completed order containing it)
        $eligibleOrderId = null;
        $user            = current_user();
        if ($user && ! empty($user['id'])) {
            $db  = \Config\Database::connect();
            $row = $db->table('orders o')
                ->select('o.id')
                ->join('order_items oi', 'oi.order_id = o.id')
                ->where('o.user_id', (int) $user['id'])
                ->where('o.order_status', 'completed')
                ->where('oi.product_id', (int) $product['id'])
                ->whereNotIn('o.id', function ($sub) use ($product, $user) {
                    return $sub->select('order_id')
                        ->from('reviews')
                        ->where('product_id', (int) $product['id'])
                        ->where('user_id', (int) $user['id']);
                })
                ->orderBy('o.id', 'DESC')
                ->get()
                ->getRowArray();
            if ($row) {
                $eligibleOrderId = (int) $row['id'];
            }
        }

        return $this->renderFront('frontend/products/detail', [
            'pageTitle'       => $product['name'] . ' — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'product'         => $product,
            'images'          => $images,
            'variants'        => $variants,
            'reviews'         => $reviews,
            'relatedProducts' => $related,
            'eligibleOrderId' => $eligibleOrderId,
        ]);
    }

    public function quickSearch()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return $this->response->setJSON(['items' => []]);
        }

        $items = (new ProductModel())->baseCatalogBuilder()
            ->where('products.status', 'active')
            ->groupStart()
                ->like('products.name', $q)
                ->orLike('brands.name', $q)
                ->orLike('categories.name', $q)
            ->groupEnd()
            ->orderBy('products.sold_count', 'DESC')
            ->findAll(6);

        $mapped = array_map(static function (array $p) {
            $price = effective_price((float) $p['normal_price'], $p['discount_price'] !== null ? (float) $p['discount_price'] : null);
            return [
                'name'       => $p['name'],
                'brand'      => $p['brand_name'],
                'price_fmt'  => format_rupiah($price),
                'image'      => product_image_url($p['primary_image'] ?? null),
                'url'        => site_url('product/' . $p['slug']),
            ];
        }, $items);

        return $this->response->setJSON(['items' => $mapped]);
    }
}
