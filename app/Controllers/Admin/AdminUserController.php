<?php

namespace App\Controllers\Admin;

use App\Libraries\RbacService;
use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;

class AdminUserController extends AdminBaseController
{
    /**
     * Menu 30: Manajemen Admin & Staff (All 5 Roles)
     */
    public function index(): string
    {
        $admins = (new UserModel())
            ->select('users.*, roles.name as role_name, roles.slug as role_slug')
            ->join('roles', 'roles.id = users.role_id')
            ->whereIn('roles.slug', RbacService::ADMIN_ROLES)
            ->orderBy('users.id', 'ASC')
            ->findAll();

        $roles = (new RoleModel())->whereIn('slug', RbacService::ADMIN_ROLES)->orderBy('id', 'ASC')->findAll();

        return $this->renderAdmin('admin/admins/index', [
            'pageTitle'  => 'Manajemen Admin & Staff',
            'activeMenu' => 'admins',
            'admins'     => $admins,
            'roles'      => $roles,
        ]);
    }

    public function store()
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'phone'    => 'required|min_length[9]|max_length[25]',
            'role_id'  => 'required|integer',
            'password' => 'required|min_length[8]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role = (new RoleModel())->find((int) $this->request->getPost('role_id'));
        if (! $role || ! RbacService::isStaffRole($role['slug'])) {
            return redirect()->back()->with('error', 'Role staff/admin tidak valid.');
        }

        $id = (int) (new UserModel())->insert([
            'role_id'           => (int) $role['id'],
            'name'              => trim((string) $this->request->getPost('name')),
            'email'             => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'             => trim((string) $this->request->getPost('phone')),
            'password_hash'     => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'email_verified_at' => date('Y-m-d H:i:s'),
            'is_active'         => 1,
        ]);

        ActivityLogModel::record('admin_user_created', "Menambahkan akun {$role['name']}: " . $this->request->getPost('email'), 'user', $id);
        return redirect()->to(site_url('admin/admins'))->with('success', 'Akun administrator/staff baru berhasil dibuat.');
    }

    public function updateRole(int $id)
    {
        $me = current_user();
        if ((int) $me['id'] === $id) {
            return redirect()->back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $roleId = (int) $this->request->getPost('role_id');
        $role   = (new RoleModel())->find($roleId);
        if (! $role || ! RbacService::isStaffRole($role['slug'])) {
            return redirect()->back()->with('error', 'Role tidak valid.');
        }

        (new UserModel())->update($id, ['role_id' => $roleId]);
        ActivityLogModel::record('admin_role_changed', "Mengubah role user #{$id} menjadi {$role['name']}", 'user', $id);

        return redirect()->to(site_url('admin/admins'))->with('success', 'Role akun berhasil diperbarui.');
    }

    public function toggleActive(int $id)
    {
        $me = current_user();
        if ((int) $me['id'] === $id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $model = new UserModel();
        $admin = $model->findWithRoleById($id);
        if (! $admin || ! RbacService::isStaffRole($admin['role_slug'])) {
            return redirect()->back()->with('error', 'Akun tidak ditemukan.');
        }

        $model->update($id, ['is_active' => (int) $admin['is_active'] === 1 ? 0 : 1]);
        ActivityLogModel::record('admin_user_toggle', "Status akun {$admin['email']} diubah", 'user', $id);

        return redirect()->to(site_url('admin/admins'))->with('success', 'Status akun berhasil diperbarui.');
    }

    /**
     * Menu 31: Hak Akses (Interactive RBAC Matrix)
     */
    public function roles(): string
    {
        $roles = (new RoleModel())->whereIn('slug', RbacService::ADMIN_ROLES)->orderBy('id', 'ASC')->findAll();
        foreach ($roles as &$r) {
            $r['perm_list'] = RbacService::getPermissionsForRole($r['slug']);
        }

        return $this->renderAdmin('admin/admins/roles', [
            'pageTitle'  => 'Manajemen Role & Hak Akses (RBAC)',
            'activeMenu' => 'roles',
            'roles'      => $roles,
            'modules'    => RbacService::MODULES,
        ]);
    }

    public function updatePermissions()
    {
        $posted    = (array) $this->request->getPost('perms');
        $roleModel = new RoleModel();
        $roles     = $roleModel->whereIn('slug', RbacService::ADMIN_ROLES)->findAll();
        $validKeys = array_keys(RbacService::MODULES);

        foreach ($roles as $r) {
            if ($r['slug'] === 'superadmin') {
                $roleModel->update($r['id'], ['permissions' => json_encode($validKeys)]);
                continue;
            }
            $selected = isset($posted[$r['slug']]) && is_array($posted[$r['slug']]) ? $posted[$r['slug']] : [];
            $clean    = array_values(array_intersect($validKeys, array_merge(['dashboard'], $selected)));
            $roleModel->update($r['id'], ['permissions' => json_encode($clean)]);
        }

        ActivityLogModel::record('admin_rbac_updated', 'Super Admin memperbarui matriks hak akses RBAC', 'role', null);
        return redirect()->to(site_url('admin/roles'))->with('success', 'Konfigurasi hak akses role berhasil disimpan.');
    }

    /**
     * Menu 32: Log Aktivitas (Audit Trail)
     */
    public function logs(): string
    {
        $q        = trim((string) $this->request->getGet('q'));
        $role     = trim((string) $this->request->getGet('role'));
        $dateFrom = trim((string) $this->request->getGet('date_from'));
        $dateTo   = trim((string) $this->request->getGet('date_to'));

        $logModel = new ActivityLogModel();
        $builder  = $logModel->select('activity_logs.*, users.name as user_name, users.email as user_email')
            ->join('users', 'users.id = activity_logs.user_id', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('activity_logs.action', $q)
                ->orLike('activity_logs.description', $q)
                ->orLike('users.name', $q)
                ->groupEnd();
        }
        if ($role !== '') {
            $builder->where('activity_logs.role', $role);
        }
        if ($dateFrom !== '') {
            $builder->where('DATE(activity_logs.created_at) >=', $dateFrom);
        }
        if ($dateTo !== '') {
            $builder->where('DATE(activity_logs.created_at) <=', $dateTo);
        }

        $logs = $builder->orderBy('activity_logs.created_at', 'DESC')->orderBy('activity_logs.id', 'DESC')->paginate(25);

        return $this->renderAdmin('admin/admins/logs', [
            'pageTitle'  => 'Audit Log Aktivitas Sistem',
            'activeMenu' => 'logs',
            'logs'       => $logs,
            'pager'      => $logModel->pager,
            'filters'    => ['q' => $q, 'role' => $role, 'date_from' => $dateFrom, 'date_to' => $dateTo],
        ]);
    }
}
