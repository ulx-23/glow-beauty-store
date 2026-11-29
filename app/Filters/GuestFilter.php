<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class GuestFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('auth_user');
        if (is_array($user) && ! empty($user['id'])) {
            if (\App\Libraries\RbacService::isStaffRole($user['role_slug'] ?? null)) {
                return redirect()->to(site_url('admin/dashboard'));
            }
            return redirect()->to(site_url('account/profile'));
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
