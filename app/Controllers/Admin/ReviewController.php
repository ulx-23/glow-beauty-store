<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Models\ReviewModel;

class ReviewController extends AdminBaseController
{
    public function index(): string
    {
        $reviewModel = new ReviewModel();
        $status      = trim((string) $this->request->getGet('status'));

        $builder = $reviewModel->select('reviews.*, users.name as customer_name, products.name as product_name, products.slug as product_slug, orders.invoice_number')
            ->join('users', 'users.id = reviews.user_id', 'left')
            ->join('products', 'products.id = reviews.product_id', 'left')
            ->join('orders', 'orders.id = reviews.order_id', 'left');

        if ($status !== '' && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $builder->where('reviews.status', $status);
        }

        $reviews = $builder->orderBy('reviews.created_at', 'DESC')->paginate(15);

        return $this->renderAdmin('admin/reviews/index', [
            'pageTitle'     => 'Moderasi Ulasan Pelanggan',
            'activeMenu'    => 'reviews',
            'reviews'       => $reviews,
            'pager'         => $reviewModel->pager,
            'currentStatus' => $status,
        ]);
    }

    public function moderate(int $id)
    {
        $reviewModel = new ReviewModel();
        $review      = $reviewModel->find($id);
        if (! $review) {
            return redirect()->back()->with('error', 'Ulasan tidak ditemukan.');
        }

        $status = trim((string) $this->request->getPost('status'));
        if (! in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $status = $review['status'];
        }

        $admin = current_user();
        $reviewModel->update($id, [
            'status'       => $status,
            'admin_reply'  => trim((string) $this->request->getPost('admin_reply')) ?: null,
            'moderated_by' => (int) $admin['id'],
            'moderated_at' => date('Y-m-d H:i:s'),
        ]);

        $reviewModel->recalculateProductRating((int) $review['product_id']);
        ActivityLogModel::record('admin_review_moderated', "Ulasan #{$id} dimoderasi menjadi {$status}", 'review', $id);

        return redirect()->back()->with('success', 'Moderasi ulasan berhasil disimpan.');
    }

    public function delete(int $id)
    {
        $reviewModel = new ReviewModel();
        $review      = $reviewModel->find($id);
        if ($review) {
            $pid = (int) $review['product_id'];
            $reviewModel->delete($id);
            $reviewModel->recalculateProductRating($pid);
        }
        return redirect()->back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
