<?php

namespace App\Models;

use CodeIgniter\Model;

class BannerModel extends Model
{
    protected $table         = 'banners';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'badge_text', 'title', 'subtitle', 'cta_primary_text', 'cta_primary_url',
        'cta_secondary_text', 'cta_secondary_url', 'image_path', 'sort_order', 'is_active',
    ];

    public function getActiveBanners(): array
    {
        return $this->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
    }
}
