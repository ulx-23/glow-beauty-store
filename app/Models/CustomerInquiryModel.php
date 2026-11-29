<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerInquiryModel extends Model
{
    protected $table         = 'customer_inquiries';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id', 'product_id', 'name', 'email', 'subject',
        'question', 'reply', 'status', 'replied_by', 'replied_at',
    ];
}
