<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table         = 'activity_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'user_id', 'role', 'action', 'entity_type', 'entity_id',
        'description', 'ip_address', 'user_agent', 'created_at',
    ];

    public static function record(string $action, string $description, ?string $entityType = null, ?int $entityId = null, ?int $userId = null, ?string $role = null): void
    {
        try {
            $user    = session()->get('auth_user');
            $request = service('request');
            $model   = new self();
            $model->insert([
                'user_id'     => $userId ?? ($user['id'] ?? null),
                'role'        => $role ?? ($user['role_slug'] ?? 'system'),
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'description' => $description,
                'ip_address'  => method_exists($request, 'getIPAddress') ? $request->getIPAddress() : 'cli',
                'user_agent'  => method_exists($request, 'getUserAgent') ? substr((string) $request->getUserAgent(), 0, 250) : 'cli',
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'ActivityLog failed: ' . $e->getMessage());
        }
    }
}
