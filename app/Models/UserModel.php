<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'role_id', 'name', 'email', 'phone', 'password_hash', 'avatar',
        'email_verified_at', 'email_verify_token', 'reset_token',
        'reset_expires_at', 'is_active', 'last_login_at',
    ];

    public function findWithRoleByEmail(string $email): ?array
    {
        return $this->select('users.*, roles.name as role_name, roles.slug as role_slug')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.email', strtolower(trim($email)))
            ->first();
    }

    public function findWithRoleById(int $id): ?array
    {
        return $this->select('users.*, roles.name as role_name, roles.slug as role_slug')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id', $id)
            ->first();
    }
}
