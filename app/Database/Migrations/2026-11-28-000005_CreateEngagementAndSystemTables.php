<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEngagementAndSystemTables extends Migration
{
    public function up()
    {
        // 20. reviews
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'product_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rating'        => ['type' => 'TINYINT', 'constraint' => 1],
            'comment'       => ['type' => 'TEXT'],
            'photo_path'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['pending', 'approved', 'rejected'], 'default' => 'approved'],
            'admin_reply'   => ['type' => 'TEXT', 'null' => true],
            'moderated_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'moderated_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['order_id', 'product_id', 'user_id']);
        $this->forge->addKey('product_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_item_id', 'order_items', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('reviews', true, ['ENGINE' => 'InnoDB']);

        // 21. settings
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_group' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'general'],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value' => ['type' => 'LONGTEXT', 'null' => true],
            'value_type'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'text'],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->addKey('setting_group');
        $this->forge->createTable('settings', true, ['ENGINE' => 'InnoDB']);

        // 22. banners
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'badge_text'         => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'title'              => ['type' => 'VARCHAR', 'constraint' => 180],
            'subtitle'           => ['type' => 'TEXT', 'null' => true],
            'cta_primary_text'   => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Belanja Sekarang'],
            'cta_primary_url'    => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => '/products'],
            'cta_secondary_text' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'cta_secondary_url'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image_path'         => ['type' => 'VARCHAR', 'constraint' => 255],
            'sort_order'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['is_active', 'sort_order']);
        $this->forge->createTable('banners', true, ['ENGINE' => 'InnoDB']);

        // 23. newsletters
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'subscribed_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('newsletters', true, ['ENGINE' => 'InnoDB']);

        // 24. activity_logs
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'role'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'entity_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'user_agent'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('action');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('activity_logs', true, ['ENGINE' => 'InnoDB']);

        // 25. user_notifications
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'message'    => ['type' => 'TEXT'],
            'type'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'order'],
            'is_read'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_read']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('user_notifications', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('user_notifications', true);
        $this->forge->dropTable('activity_logs', true);
        $this->forge->dropTable('newsletters', true);
        $this->forge->dropTable('banners', true);
        $this->forge->dropTable('settings', true);
        $this->forge->dropTable('reviews', true);
    }
}
