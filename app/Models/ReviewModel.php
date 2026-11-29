<?php

namespace App\Models;

use CodeIgniter\Model;

class ReviewModel extends Model
{
    protected $table         = 'reviews';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_id', 'order_item_id', 'product_id', 'user_id',
        'rating', 'comment', 'photo_path', 'status',
        'admin_reply', 'moderated_by', 'moderated_at',
    ];

    public function getApprovedByProduct(int $productId): array
    {
        return $this->select('reviews.*, users.name as customer_name, users.avatar as customer_avatar')
            ->join('users', 'users.id = reviews.user_id', 'left')
            ->where('reviews.product_id', $productId)
            ->where('reviews.status', 'approved')
            ->orderBy('reviews.created_at', 'DESC')
            ->findAll();
    }

    public function getFeaturedTestimonials(int $limit = 6): array
    {
        return $this->select('reviews.*, users.name as customer_name, users.avatar as customer_avatar, products.name as product_name, products.slug as product_slug')
            ->join('users', 'users.id = reviews.user_id', 'left')
            ->join('products', 'products.id = reviews.product_id', 'left')
            ->where('reviews.status', 'approved')
            ->where('reviews.rating >=', 4)
            ->orderBy('reviews.rating', 'DESC')
            ->orderBy('reviews.created_at', 'DESC')
            ->findAll($limit);
    }

    public function recalculateProductRating(int $productId): void
    {
        $row = $this->select('AVG(rating) as avg_rating, COUNT(id) as total_reviews')
            ->where('product_id', $productId)
            ->where('status', 'approved')
            ->first();

        $avg   = round((float) ($row['avg_rating'] ?? 0), 2);
        $count = (int) ($row['total_reviews'] ?? 0);

        $db = \Config\Database::connect();
        $db->table('products')->where('id', $productId)->update([
            'rating_avg'   => $avg,
            'review_count' => $count,
        ]);
    }
}
