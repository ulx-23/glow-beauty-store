<?php

namespace App\Controllers;

use App\Libraries\MidtransService;
use App\Libraries\OrderService;
use App\Libraries\UploadService;
use App\Models\ActivityLogModel;
use App\Models\OrderModel;
use App\Models\ReviewModel;
use App\Models\UserAddressModel;
use App\Models\UserModel;
use App\Models\UserNotificationModel;

class AccountController extends BaseController
{
    public function profile(): string
    {
        $userId     = (int) current_user()['id'];
        $user       = (new UserModel())->findWithRoleById($userId);
        $orderModel = new OrderModel();
        $stats      = [
            'total_orders'     => $orderModel->where('user_id', $userId)->countAllResults(),
            'active_orders'    => $orderModel->where('user_id', $userId)->whereNotIn('order_status', ['completed', 'cancelled'])->countAllResults(),
            'completed_orders' => $orderModel->where('user_id', $userId)->where('order_status', 'completed')->countAllResults(),
            'addresses_count'  => (new UserAddressModel())->where('user_id', $userId)->countAllResults(),
        ];

        return $this->renderFront('frontend/account/profile', [
            'pageTitle'  => 'Profil Saya — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'accountTab' => 'profile',
            'user'       => $user,
            'stats'      => $stats,
        ]);
    }

    public function updateProfile()
    {
        $userId = (int) current_user()['id'];
        $rules  = [
            'name'  => 'required|min_length[3]|max_length[120]',
            'phone' => 'required|min_length[9]|max_length[25]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'  => trim((string) $this->request->getPost('name')),
            'phone' => trim((string) $this->request->getPost('phone')),
        ];

        $avatarFile = $this->request->getFile('avatar');
        if ($avatarFile && $avatarFile->isValid() && ! $avatarFile->hasMoved()) {
            $up = UploadService::uploadImage($avatarFile, 'avatars', 2048);
            if (! $up['status']) {
                return redirect()->back()->with('error', $up['message']);
            }
            $data['avatar'] = $up['path'];
        }

        $userModel = new UserModel();
        $userModel->update($userId, $data);

        // Refresh session auth_user snapshot
        $fresh = $userModel->findWithRoleById($userId);
        session()->set('auth_user', [
            'id'        => (int) $fresh['id'],
            'name'      => $fresh['name'],
            'email'     => $fresh['email'],
            'phone'     => $fresh['phone'],
            'avatar'    => $fresh['avatar'],
            'role_id'   => (int) $fresh['role_id'],
            'role_name' => $fresh['role_name'],
            'role_slug' => $fresh['role_slug'],
        ]);

        ActivityLogModel::record('profile_updated', 'Pelanggan memperbarui profil akun.', 'user', $userId);
        return redirect()->to(site_url('account/profile'))->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updatePassword()
    {
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]|max_length[100]',
            'confirm_password' => 'required|matches[new_password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userId    = (int) current_user()['id'];
        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (! password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
            return redirect()->back()->with('error', 'Password saat ini tidak sesuai.');
        }

        $userModel->update($userId, [
            'password_hash' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_BCRYPT),
        ]);

        ActivityLogModel::record('password_changed', 'Pelanggan mengganti password.', 'user', $userId);
        return redirect()->to(site_url('account/profile'))->with('success', 'Password berhasil diganti.');
    }

    public function addresses(): string
    {
        $userId = (int) current_user()['id'];
        return $this->renderFront('frontend/account/addresses', [
            'pageTitle'  => 'Buku Alamat — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'accountTab' => 'addresses',
            'addresses'  => (new UserAddressModel())->getByUser($userId),
            'provinces'  => CheckoutController::PROVINCES,
        ]);
    }

    public function saveAddress()
    {
        return $this->storeAddress();
    }

    public function storeAddress()
    {
        $rules = [
            'label'          => 'required|max_length[60]',
            'recipient_name' => 'required|max_length[120]',
            'phone'          => 'required|max_length[25]',
            'address_line'   => 'required|min_length[8]|max_length[500]',
            'province'       => 'required|max_length[100]',
            'city'           => 'required|max_length[100]',
            'district'       => 'required|max_length[100]',
            'postal_code'    => 'required|max_length[15]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId    = (int) current_user()['id'];
        $addrModel = new UserAddressModel();
        $addressId = (int) $this->request->getPost('address_id');
        $isDefault = $this->request->getPost('is_default') ? 1 : 0;

        if ($isDefault === 1) {
            $addrModel->where('user_id', $userId)->set(['is_default' => 0])->update();
        }

        $payload = [
            'user_id'        => $userId,
            'label'          => trim((string) $this->request->getPost('label')),
            'recipient_name' => trim((string) $this->request->getPost('recipient_name')),
            'phone'          => trim((string) $this->request->getPost('phone')),
            'address_line'   => trim((string) $this->request->getPost('address_line')),
            'province'       => trim((string) $this->request->getPost('province')),
            'city'           => trim((string) $this->request->getPost('city')),
            'district'       => trim((string) $this->request->getPost('district')),
            'postal_code'    => trim((string) $this->request->getPost('postal_code')),
            'is_default'     => $isDefault,
        ];

        if ($addressId > 0) {
            $existing = $addrModel->where('id', $addressId)->where('user_id', $userId)->first();
            if ($existing) {
                $addrModel->update($addressId, $payload);
                return redirect()->to(site_url('account/addresses'))->with('success', 'Alamat pengiriman diperbarui.');
            }
        }

        if ($isDefault === 0 && $addrModel->where('user_id', $userId)->countAllResults() === 0) {
            $payload['is_default'] = 1;
        }
        $addrModel->insert($payload);

        return redirect()->to(site_url('account/addresses'))->with('success', 'Alamat pengiriman berhasil disimpan.');
    }

    public function setDefaultAddress(int $id)
    {
        $userId    = (int) current_user()['id'];
        $addrModel = new UserAddressModel();
        $addr      = $addrModel->where('id', $id)->where('user_id', $userId)->first();
        if ($addr) {
            $addrModel->where('user_id', $userId)->set(['is_default' => 0])->update();
            $addrModel->update($id, ['is_default' => 1]);
        }
        return redirect()->to(site_url('account/addresses'))->with('success', 'Alamat utama berhasil diperbarui.');
    }

    public function deleteAddress(int $id)
    {
        $userId    = (int) current_user()['id'];
        $addrModel = new UserAddressModel();
        $addrModel->where('id', $id)->where('user_id', $userId)->delete();
        return redirect()->to(site_url('account/addresses'))->with('success', 'Alamat berhasil dihapus.');
    }

    public function orders(): string
    {
        $userId     = (int) current_user()['id'];
        $status     = trim((string) $this->request->getGet('status'));
        $orderModel = new OrderModel();

        $builder = $orderModel->where('user_id', $userId);
        if ($status !== '' && $status !== 'all') {
            $builder->where('order_status', $status);
        }
        $orders = $builder->orderBy('created_at', 'DESC')->paginate(10);

        return $this->renderFront('frontend/account/orders', [
            'pageTitle'     => 'Riwayat Pesanan — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'accountTab'    => 'orders',
            'orders'        => $orders,
            'pager'         => $orderModel->pager,
            'status'        => $status,
            'currentStatus' => $status ?: 'all',
        ]);
    }

    public function orderDetail(string $orderCode)
    {
        $userId     = (int) current_user()['id'];
        $orderModel = new OrderModel();
        $row        = $orderModel->where('order_code', $orderCode)->where('user_id', $userId)->first();

        if (! $row) {
            return redirect()->to(site_url('account/orders'))->with('error', 'Pesanan tidak ditemukan atau bukan milik akun Anda.');
        }

        $order = $orderModel->findFullOrder((int) $row['id']);

        // Map already-reviewed products for this order
        $existingReviews = (new ReviewModel())->where('order_id', $order['id'])->where('user_id', $userId)->findAll();
        $reviewedProdIds = array_map(fn($r) => (int) $r['product_id'], $existingReviews);

        $midtrans = new MidtransService();
        $config   = $midtrans->getConfig();

        return $this->renderFront('frontend/account/order_detail', [
            'pageTitle'          => 'Detail Pesanan ' . $order['invoice_number'],
            'accountTab'         => 'orders',
            'order'              => $order,
            'reviewedProdIds'    => $reviewedProdIds,
            'reviewedProductIds' => $reviewedProdIds,
            'midtransConfigured' => $midtrans->isConfigured(),
            'midtransClientKey'  => $config->clientKey,
            'midtransSnapJsUrl'  => $config->getSnapJsUrl(),
        ]);
    }

    public function invoice(string $orderCode)
    {
        return $this->orderInvoice($orderCode);
    }

    public function orderInvoice(string $orderCode)
    {
        $userId     = (int) current_user()['id'];
        $orderModel = new OrderModel();
        $row        = $orderModel->where('order_code', $orderCode)->where('user_id', $userId)->first();

        if (! $row) {
            return redirect()->to(site_url('account/orders'))->with('error', 'Invoice tidak ditemukan.');
        }

        return view('shared/invoice_print', ['order' => $orderModel->findFullOrder((int) $row['id'])]);
    }

    public function cancelOrder(string $orderCode)
    {
        $userId     = (int) current_user()['id'];
        $orderModel = new OrderModel();
        $row        = $orderModel->where('order_code', $orderCode)->where('user_id', $userId)->first();

        if (! $row) {
            return redirect()->to(site_url('account/orders'))->with('error', 'Pesanan tidak ditemukan.');
        }

        $reason = trim((string) ($this->request->getPost('reason') ?: 'Dibatalkan oleh pelanggan'));
        $res    = (new OrderService())->cancelOrderByCustomer((int) $row['id'], $userId, $reason);

        return redirect()->to(site_url('account/orders/' . $orderCode))
            ->with($res['status'] ? 'success' : 'error', $res['message']);
    }

    public function submitReview()
    {
        return $this->storeReview();
    }

    public function storeReview()
    {
        $rules = [
            'order_id'   => 'required|is_natural_no_zero',
            'product_id' => 'required|is_natural_no_zero',
            'rating'     => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[5]',
            'comment'    => 'required|min_length[10]|max_length[1500]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId    = (int) current_user()['id'];
        $orderId   = (int) $this->request->getPost('order_id');
        $productId = (int) $this->request->getPost('product_id');

        // Strict verification: must belong to user, order must be COMPLETED, and order must contain product!
        $db   = \Config\Database::connect();
        $item = $db->table('orders o')
            ->select('oi.id as order_item_id, o.order_code')
            ->join('order_items oi', 'oi.order_id = o.id')
            ->where('o.id', $orderId)
            ->where('o.user_id', $userId)
            ->where('o.order_status', 'completed')
            ->where('oi.product_id', $productId)
            ->get()
            ->getRowArray();

        if (! $item) {
            return redirect()->back()->with('error', 'Anda hanya dapat memberikan ulasan untuk produk pada pesanan Anda yang sudah Selesai.');
        }

        $reviewModel = new ReviewModel();
        if ($reviewModel->where(['order_id' => $orderId, 'product_id' => $productId, 'user_id' => $userId])->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Anda sudah memberikan ulasan untuk produk ini pada pesanan tersebut.');
        }

        $photoPath = null;
        $photoFile = $this->request->getFile('photo');
        if ($photoFile && $photoFile->isValid() && ! $photoFile->hasMoved()) {
            $up = UploadService::uploadImage($photoFile, 'reviews', 3072);
            if (! $up['status']) {
                return redirect()->back()->with('error', $up['message']);
            }
            $photoPath = $up['path'];
        }

        $reviewModel->insert([
            'order_id'      => $orderId,
            'order_item_id' => (int) $item['order_item_id'],
            'product_id'    => $productId,
            'user_id'       => $userId,
            'rating'        => (int) $this->request->getPost('rating'),
            'comment'       => trim((string) $this->request->getPost('comment')),
            'photo_path'    => $photoPath,
            'status'        => 'approved',
        ]);

        $reviewModel->recalculateProductRating($productId);

        return redirect()->back()->with('success', 'Terima kasih! Ulasan dan rating Anda telah berhasil dikirim.');
    }

    public function notifications(): string
    {
        $userId = (int) current_user()['id'];
        $model  = new UserNotificationModel();
        $list   = $model->where('user_id', $userId)->orderBy('created_at', 'DESC')->findAll(40);
        $model->where('user_id', $userId)->where('is_read', 0)->set(['is_read' => 1])->update();

        return $this->renderFront('frontend/account/notifications', [
            'pageTitle'     => 'Notifikasi Pesanan — ' . glow_setting('store_name', 'GLOW BEAUTY STORE'),
            'accountTab'    => 'notifications',
            'notifications' => $list,
        ]);
    }
}
