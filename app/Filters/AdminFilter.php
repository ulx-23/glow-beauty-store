<?php

namespace App\Filters;

use App\Libraries\RbacService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('auth_user');
        if (! is_array($user) || empty($user['id'])) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON([
                    'status'  => false,
                    'message' => 'Sesi admin telah berakhir. Silakan login kembali.',
                ]);
            }
            return redirect()->to(site_url('admin/login'))->with('error', 'Silakan login ke Admin Console terlebih dahulu.');
        }

        // Verify live user status and role directly from DB to prevent session privilege tampering
        $db = \Config\Database::connect();
        $row = $db->table('users u')
            ->select('u.id, u.is_active, u.deleted_at, r.slug as role_slug, r.name as role_name')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', (int) $user['id'])
            ->get()
            ->getRowArray();

        if (! $row || (int) $row['is_active'] !== 1 || ! empty($row['deleted_at']) || ! RbacService::isStaffRole($row['role_slug'])) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON([
                    'status'  => false,
                    'message' => 'Akses ditolak. Anda tidak memiliki hak akses Admin Console.',
                ]);
            }
            return redirect()->to(site_url('/'))->with('error', 'Akses ditolak. Halaman ini khusus untuk Administrator & Staff.');
        }

        // Sync fresh role info into session
        $user['role_slug'] = $row['role_slug'];
        $user['role_name'] = $row['role_name'];
        session()->set('auth_user', $user);

        // Enforce granular module RBAC when route specifies e.g. ['filter' => 'admin:catalog']
        $requiredModule = $arguments[0] ?? null;
        if (! empty($requiredModule) && ! RbacService::can($user, (string) $requiredModule)) {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON([
                    'status'  => false,
                    'message' => 'Role Anda (' . $row['role_name'] . ') tidak memiliki izin untuk mengakses modul ini.',
                ]);
            }
            return redirect()->to(site_url('admin/dashboard'))
                ->with('error', 'Akses dibatasi: Role "' . $row['role_name'] . '" tidak memiliki izin pada modul tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
