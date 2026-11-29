<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('auth_user');
        if (! is_array($user) || empty($user['id'])) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'   => false,
                        'message'  => 'Silakan login terlebih dahulu untuk melanjutkan.',
                        'redirect' => site_url('login'),
                    ]);
            }

            session()->set('intended_url', current_url() . (! empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        }

        // Verify user still active in DB
        $db = \Config\Database::connect();
        $row = $db->table('users')
            ->select('id, is_active, deleted_at')
            ->where('id', (int) $user['id'])
            ->get()
            ->getRowArray();

        if (! $row || (int) $row['is_active'] !== 1 || ! empty($row['deleted_at'])) {
            session()->remove('auth_user');
            return redirect()->to(site_url('login'))->with('error', 'Akun Anda tidak aktif. Silakan hubungi layanan pelanggan.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
