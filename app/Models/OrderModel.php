<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table          = 'orders';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'order_code', 'invoice_number', 'user_id',
        'recipient_name', 'recipient_phone', 'address_line', 'province', 'city', 'district', 'postal_code', 'customer_note',
        'payment_method', 'order_status', 'payment_status',
        'subtotal', 'discount_amount', 'shipping_cost', 'grand_total',
        'voucher_id', 'voucher_code', 'coupon_id',
        'stock_deducted', 'stock_restored',
        'cod_confirmed_by', 'cod_confirmed_at', 'cod_paid_confirmed_by', 'cod_paid_confirmed_at',
        'cancelled_reason', 'cancelled_at', 'completed_at',
    ];

    public function generateOrderCode(): string
    {
        do {
            $code = 'GBS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ($this->where('order_code', $code)->countAllResults() > 0);

        return $code;
    }

    public function generateInvoiceNumber(): string
    {
        $prefix = 'INV/GBS/' . date('Ymd') . '/';
        $count  = $this->where('DATE(created_at)', date('Y-m-d'))->withDeleted()->countAllResults();
        $seq    = $count + 1;

        do {
            $invoice = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while ($this->where('invoice_number', $invoice)->withDeleted()->countAllResults() > 0);

        return $invoice;
    }

    public function findFullOrder(int $orderId): ?array
    {
        $order = $this->select('orders.*, users.name as customer_name, users.email as customer_email, users.phone as customer_phone')
            ->join('users', 'users.id = orders.user_id', 'left')
            ->where('orders.id', $orderId)
            ->first();

        if (! $order) {
            return null;
        }

        $db = \Config\Database::connect();
        $order['items']     = $db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
        $order['payment']   = $db->table('payments')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getRowArray();
        $order['shipping']  = $db->table('shipping')->where('order_id', $orderId)->get()->getRowArray();
        $order['histories'] = $db->table('order_status_histories h')
            ->select('h.*, u.name as actor_name')
            ->join('users u', 'u.id = h.changed_by', 'left')
            ->where('h.order_id', $orderId)
            ->orderBy('h.created_at', 'DESC')
            ->orderBy('h.id', 'DESC')
            ->get()
            ->getResultArray();

        return $order;
    }
}
