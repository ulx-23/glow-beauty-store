<?php

namespace App\Models;

use CodeIgniter\Model;

class UserNotificationModel extends Model
{
    protected $table         = 'user_notifications';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['user_id', 'order_id', 'title', 'message', 'type', 'is_read', 'created_at'];

    public static function push(int $userId, string $title, string $message, ?int $orderId = null, string $type = 'order'): void
    {
        try {
            (new self())->insert([
                'user_id'    => $userId,
                'order_id'   => $orderId,
                'title'      => $title,
                'message'    => $message,
                'type'       => $type,
                'is_read'    => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'UserNotification failed: ' . $e->getMessage());
        }
    }
}
