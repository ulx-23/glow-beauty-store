<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrderAndPaymentTables extends Migration
{
    public function up()
    {
        // 13. orders
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_code'            => ['type' => 'VARCHAR', 'constraint' => 64],
            'invoice_number'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'user_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'recipient_name'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'recipient_phone'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'address_line'          => ['type' => 'TEXT'],
            'province'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'city'                  => ['type' => 'VARCHAR', 'constraint' => 100],
            'district'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'postal_code'           => ['type' => 'VARCHAR', 'constraint' => 15],
            'customer_note'         => ['type' => 'TEXT', 'null' => true],
            'payment_method'        => ['type' => 'ENUM', 'constraint' => ['cod', 'midtrans'], 'default' => 'midtrans'],
            'order_status'          => [
                'type'       => 'ENUM',
                'constraint' => [
                    'pending_confirmation',
                    'pending_payment',
                    'payment_success',
                    'processing',
                    'packed',
                    'shipped',
                    'completed',
                    'cancelled',
                ],
                'default'    => 'pending_payment',
            ],
            'payment_status'        => [
                'type'       => 'ENUM',
                'constraint' => [
                    'unpaid',
                    'pending',
                    'paid',
                    'failed',
                    'expired',
                    'cancelled',
                    'refunded',
                    'partial_refund',
                ],
                'default'    => 'unpaid',
            ],
            'subtotal'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'discount_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'shipping_cost'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'grand_total'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'voucher_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'voucher_code'          => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'coupon_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'stock_deducted'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'stock_restored'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'cod_confirmed_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'cod_confirmed_at'      => ['type' => 'DATETIME', 'null' => true],
            'cod_paid_confirmed_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'cod_paid_confirmed_at' => ['type' => 'DATETIME', 'null' => true],
            'cancelled_reason'      => ['type' => 'TEXT', 'null' => true],
            'cancelled_at'          => ['type' => 'DATETIME', 'null' => true],
            'completed_at'          => ['type' => 'DATETIME', 'null' => true],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_code');
        $this->forge->addUniqueKey('invoice_number');
        $this->forge->addKey('user_id');
        $this->forge->addKey('order_status');
        $this->forge->addKey('payment_status');
        $this->forge->addKey('payment_method');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('voucher_id', 'vouchers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('coupon_id', 'coupons', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('orders', true, ['ENGINE' => 'InnoDB']);

        // 14. order_items
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'product_name'  => ['type' => 'VARCHAR', 'constraint' => 180],
            'variant_name'  => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'product_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'normal_price'  => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'unit_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'quantity'      => ['type' => 'INT', 'constraint' => 11],
            'weight_gram'   => ['type' => 'INT', 'constraint' => 11, 'default' => 150],
            'line_total'    => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('order_items', true, ['ENGINE' => 'InnoDB']);

        // 15. payments
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'midtrans_order_id'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'payment_method'     => ['type' => 'ENUM', 'constraint' => ['cod', 'midtrans'], 'default' => 'midtrans'],
            'payment_type'       => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'transaction_id'     => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'snap_token'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'snap_redirect_url'  => ['type' => 'TEXT', 'null' => true],
            'gross_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'transaction_status' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'unpaid'],
            'fraud_status'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'va_number'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'bank'               => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'paid_at'            => ['type' => 'DATETIME', 'null' => true],
            'expired_at'         => ['type' => 'DATETIME', 'null' => true],
            'verified_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'raw_response'       => ['type' => 'LONGTEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addUniqueKey('midtrans_order_id');
        $this->forge->addKey('transaction_id');
        $this->forge->addKey('transaction_status');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('payments', true, ['ENGINE' => 'InnoDB']);

        // 16. payment_notifications (Midtrans webhook log & idempotency guard)
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'payment_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'midtrans_order_id'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'transaction_id'     => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'transaction_status' => ['type' => 'VARCHAR', 'constraint' => 40],
            'fraud_status'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'payment_type'       => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'status_code'        => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'gross_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'signature_key'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'signature_valid'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'idempotency_key'    => ['type' => 'VARCHAR', 'constraint' => 128],
            'processed'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'processed_at'       => ['type' => 'DATETIME', 'null' => true],
            'processing_note'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'payload'            => ['type' => 'LONGTEXT'],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('idempotency_key');
        $this->forge->addKey('midtrans_order_id');
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('payment_notifications', true, ['ENGINE' => 'InnoDB']);

        // 17. shipping
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'courier_name'      => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'JNE'],
            'courier_service'   => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'REG (2-3 Hari)'],
            'tracking_number'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'shipping_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'total_weight_gram' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'shipping_status'   => ['type' => 'ENUM', 'constraint' => ['pending', 'packed', 'shipped', 'in_transit', 'delivered', 'returned'], 'default' => 'pending'],
            'shipped_at'        => ['type' => 'DATETIME', 'null' => true],
            'delivered_at'      => ['type' => 'DATETIME', 'null' => true],
            'notes'             => ['type' => 'TEXT', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_id');
        $this->forge->addKey('tracking_number');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('shipping', true, ['ENGINE' => 'InnoDB']);

        // 18. order_status_histories
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'old_status'         => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'new_status'         => ['type' => 'VARCHAR', 'constraint' => 40],
            'old_payment_status' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'new_payment_status' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'note'               => ['type' => 'TEXT', 'null' => true],
            'changed_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'changed_by_role'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('order_status_histories', true, ['ENGINE' => 'InnoDB']);

        // 19. voucher_usages
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'voucher_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'used_at'         => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['voucher_id', 'user_id']);
        $this->forge->addUniqueKey('order_id');
        $this->forge->addForeignKey('voucher_id', 'vouchers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('voucher_usages', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('voucher_usages', true);
        $this->forge->dropTable('order_status_histories', true);
        $this->forge->dropTable('shipping', true);
        $this->forge->dropTable('payment_notifications', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('order_items', true);
        $this->forge->dropTable('orders', true);
    }
}
