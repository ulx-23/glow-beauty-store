<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SuperAdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('auth_user');
        if (! is_array($user) || empty($user['id'])) {
            return redirect()->to(site_url('admin/login'))->with('error', 'Silakan login sebagai Super Admin.');
        }

        $db  = \Config\Database::connect();
        $row = $db->table('users u')
            ->select('r.slug as role_slug, u.is_active')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', (int) $user['id'])
            ->get()
            ->getRowArray();

        if (! $row || (int) $row['is_active'] !== 1 || $row['role_slug'] !== 'superadmin') {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Hanya Super Admin yang dapat mengakses fitur ini.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
