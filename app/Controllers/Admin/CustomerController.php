<?php

namespace App\Controllers\Admin;

use App\Libraries\ExportService;
use App\Libraries\MailerService;
use App\Models\ActivityLogModel;
use App\Models\CustomerInquiryModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\UserAddressModel;
use App\Models\UserModel;

class CustomerController extends AdminBaseController
{
    public function index(): string
    {
        $userModel    = new UserModel();
        $q            = trim((string) $this->request->getGet('q'));
        $statusFilter = trim((string) $this->request->getGet('status'));

        $builder = $userModel->select(
            'users.*, COUNT(orders.id) as total_orders, '
            . 'MAX(orders.created_at) as last_order_at, '
            . 'COALESCE(SUM(CASE WHEN orders.payment_status = "paid" AND orders.order_status != "cancelled" THEN orders.grand_total ELSE 0 END), 0) as total_spent'
        )
            ->join('roles', 'roles.id = users.role_id')
            ->join('orders', 'orders.user_id = users.id AND orders.deleted_at IS NULL', 'left')
            ->where('roles.slug', 'customer')
            ->groupBy('users.id');

        if ($q !== '') {
            $builder->groupStart()
                ->like('users.name', $q)
                ->orLike('users.email', $q)
                ->orLike('users.phone', $q)
                ->groupEnd();
        }

        if ($statusFilter === 'active') {
            $builder->where('users.is_active', 1)->where('users.email_verified_at IS NOT NULL', null, false);
        } elseif ($statusFilter === 'unverified') {
            $builder->where('users.email_verified_at IS NULL', null, false);
        } elseif ($statusFilter === 'inactive') {
            $builder->where('users.is_active', 0)->where('users.email_verified_at IS NOT NULL', null, false);
        }

        $customers = $builder->orderBy('users.created_at', 'DESC')->paginate(15);

        return $this->renderAdmin('admin/customers/index', [
            'pageTitle'    => 'Data Pelanggan',
            'activeMenu'   => 'customers',
            'customers'    => $customers,
            'pager'        => $userModel->pager,
            'q'            => $q,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function exportExcel()
    {
        $rows = (new UserModel())
            ->select('users.*, COUNT(orders.id) as total_orders, MAX(orders.created_at) as last_order_at, COALESCE(SUM(CASE WHEN orders.payment_status = "paid" AND orders.order_status != "cancelled" THEN orders.grand_total ELSE 0 END), 0) as total_spent')
            ->join('roles', 'roles.id = users.role_id')
            ->join('orders', 'orders.user_id = users.id AND orders.deleted_at IS NULL', 'left')
            ->where('roles.slug', 'customer')
            ->groupBy('users.id')
            ->orderBy('users.created_at', 'DESC')
            ->findAll();

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['name'],
                $r['email'],
                $r['phone'] ?? '-',
                (int) $r['total_orders'],
                (float) $r['total_spent'],
                $r['last_order_at'] ?: '-',
                $r['created_at'],
                empty($r['email_verified_at']) ? 'Belum Verifikasi Email' : ((int) $r['is_active'] === 1 ? 'Aktif' : 'Nonaktif'),
            ];
        }

        return ExportService::downloadExcel(
            'data-pelanggan-glow-beauty-' . date('Ymd') . '.xls',
            'Data Pelanggan',
            ['Nama Pelanggan', 'Email', 'No Telepon', 'Jumlah Pesanan', 'Total Belanja Lunas', 'Pesanan Terakhir', 'Tanggal Bergabung', 'Status Akun'],
            $data
        );
    }

    public function show(int $id)
    {
        $customer = (new UserModel())->findWithRoleById($id);
        if (! $customer || $customer['role_slug'] !== 'customer') {
            return redirect()->to(site_url('admin/customers'))->with('error', 'Pelanggan tidak ditemukan.');
        }

        $orders    = (new OrderModel())->where('user_id', $id)->orderBy('created_at', 'DESC')->findAll(25);
        $addresses = (new UserAddressModel())->getByUser($id);

        return $this->renderAdmin('admin/customers/detail', [
            'pageTitle'  => 'Detail Pelanggan: ' . $customer['name'],
            'activeMenu' => 'customers',
            'customer'   => $customer,
            'orders'     => $orders,
            'addresses'  => $addresses,
        ]);
    }

    public function toggleActive(int $id)
    {
        $userModel = new UserModel();
        $customer  = $userModel->findWithRoleById($id);
        if (! $customer || $customer['role_slug'] !== 'customer') {
            return redirect()->to(site_url('admin/customers'))->with('error', 'Pelanggan tidak ditemukan.');
        }

        $newState = (int) $customer['is_active'] === 1 ? 0 : 1;
        $userModel->update($id, ['is_active' => $newState]);
        ActivityLogModel::record('admin_customer_toggle', "Status pelanggan {$customer['email']} diubah menjadi {$newState}", 'user', $id);

        return redirect()->back()->with('success', 'Status akun pelanggan berhasil diperbarui.');
    }

    // =====================================================================
    // MENU 18: PERTANYAAN PELANGGAN (Customer Beauty Inquiries & Q&A)
    // =====================================================================
    public function inquiries(): string
    {
        $status   = trim((string) $this->request->getGet('status'));
        $inqModel = new CustomerInquiryModel();

        $builder = $inqModel->select('customer_inquiries.*, products.name as product_name, products.slug as product_slug')
            ->join('products', 'products.id = customer_inquiries.product_id', 'left');

        if ($status !== '' && in_array($status, ['open', 'replied', 'closed'], true)) {
            $builder->where('customer_inquiries.status', $status);
        }

        $inquiries = $builder->orderBy('customer_inquiries.created_at', 'DESC')->paginate(15);

        return $this->renderAdmin('admin/inquiries/index', [
            'pageTitle'     => 'Pertanyaan & Konsultasi Pelanggan',
            'activeMenu'    => 'inquiries',
            'inquiries'     => $inquiries,
            'pager'         => $inqModel->pager,
            'currentStatus' => $status,
            'products'      => (new ProductModel())->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function replyInquiry(int $id)
    {
        $inqModel = new CustomerInquiryModel();
        $inq      = $inqModel->find($id);
        if (! $inq) {
            return redirect()->back()->with('error', 'Pertanyaan pelanggan tidak ditemukan.');
        }

        $reply  = trim((string) $this->request->getPost('reply'));
        $status = trim((string) ($this->request->getPost('status') ?: 'replied'));
        if ($reply === '') {
            return redirect()->back()->with('error', 'Isi balasan tidak boleh kosong.');
        }

        $inqModel->update($id, [
            'reply'      => $reply,
            'status'     => in_array($status, ['open', 'replied', 'closed'], true) ? $status : 'replied',
            'replied_by' => current_user()['id'] ?? null,
            'replied_at' => date('Y-m-d H:i:s'),
        ]);

        // Optionally send reply via Gmail SMTP if checked
        if ($this->request->getPost('send_email') && filter_var($inq['email'], FILTER_VALIDATE_EMAIL)) {
            $safeReply = nl2br(htmlspecialchars($reply, ENT_QUOTES, 'UTF-8'));
            $safeSubj  = htmlspecialchars($inq['subject'], ENT_QUOTES, 'UTF-8');
            (new MailerService())->sendHtml(
                $inq['email'],
                'Balasan Konsultasi: ' . $inq['subject'] . ' — Glow Beauty Store',
                "<div style='font-family:sans-serif;max-width:560px;margin:auto;padding:24px;border:1px solid #eee;border-radius:16px;'>"
                . "<h3 style='color:#8F385B;'>Halo, " . htmlspecialchars($inq['name']) . "</h3>"
                . "<p>Terima kasih telah menghubungi <strong>Glow Beauty Store</strong> mengenai <em>{$safeSubj}</em>:</p>"
                . "<div style='background:#FAF5F8;padding:16px;border-radius:12px;color:#29232A;'>{$safeReply}</div>"
                . "<p style='font-size:12px;color:#888;margin-top:20px;'>Salam hangat, Beauty Advisor Glow Beauty Store</p></div>"
            );
        }

        ActivityLogModel::record('admin_inquiry_replied', "Membalas pertanyaan pelanggan #{$id} ({$inq['email']})", 'inquiry', $id);
        return redirect()->to(site_url('admin/inquiries'))->with('success', 'Balasan pertanyaan pelanggan berhasil disimpan.');
    }
}
