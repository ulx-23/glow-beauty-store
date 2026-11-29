<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCoreUsersTables extends Migration
{
    public function up()
    {
        // 1. roles
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 60],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('roles', true, ['ENGINE' => 'InnoDB']);

        // 2. users
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'role_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'name'               => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'              => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'              => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'password_hash'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'avatar'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'email_verified_at'  => ['type' => 'DATETIME', 'null' => true],
            'email_verify_token' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'reset_token'        => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'reset_expires_at'   => ['type' => 'DATETIME', 'null' => true],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'last_login_at'      => ['type' => 'DATETIME', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('role_id');
        $this->forge->addKey('reset_token');
        $this->forge->addKey('email_verify_token');
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('users', true, ['ENGINE' => 'InnoDB']);

        // 3. user_addresses
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'label'          => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Rumah'],
            'recipient_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'address_line'   => ['type' => 'TEXT'],
            'province'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'district'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'postal_code'    => ['type' => 'VARCHAR', 'constraint' => 15],
            'is_default'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_addresses', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('user_addresses', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('roles', true);
    }
}
