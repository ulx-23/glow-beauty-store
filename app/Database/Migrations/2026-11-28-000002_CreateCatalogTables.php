<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCatalogTables extends Migration
{
    public function up()
    {
        // 4. categories
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'parent_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'TEXT', 'null' => true],
            'icon'        => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'bi-stars'],
            'image'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_featured' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('parent_id');
        $this->forge->addKey('is_active');
        $this->forge->addForeignKey('parent_id', 'categories', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('categories', true, ['ENGINE' => 'InnoDB']);

        // 5. brands
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'logo'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'tagline'     => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'is_featured' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('is_active');
        $this->forge->createTable('brands', true, ['ENGINE' => 'InnoDB']);

        // 6. products
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'category_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'brand_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sku'               => ['type' => 'VARCHAR', 'constraint' => 60],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 180],
            'slug'              => ['type' => 'VARCHAR', 'constraint' => 200],
            'short_description' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'description'       => ['type' => 'LONGTEXT'],
            'ingredients'       => ['type' => 'TEXT', 'null' => true],
            'how_to_use'        => ['type' => 'TEXT', 'null' => true],
            'normal_price'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'discount_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'stock'             => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'low_stock_alert'   => ['type' => 'INT', 'constraint' => 11, 'default' => 10],
            'weight_gram'       => ['type' => 'INT', 'constraint' => 11, 'default' => 150],
            'skin_type'         => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Semua Jenis Kulit'],
            'bpom_number'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'rating_avg'        => ['type' => 'DECIMAL', 'constraint' => '3,2', 'default' => 0.00],
            'review_count'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'sold_count'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_featured'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_recommended'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'            => ['type' => 'ENUM', 'constraint' => ['active', 'draft', 'out_of_stock', 'archived'], 'default' => 'active'],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sku');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('category_id');
        $this->forge->addKey('brand_id');
        $this->forge->addKey('skin_type');
        $this->forge->addKey('status');
        $this->forge->addKey('sold_count');
        $this->forge->addKey('rating_avg');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('brand_id', 'brands', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('products', true, ['ENGINE' => 'InnoDB']);

        // 7. product_images
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'image_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'alt_text'   => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_images', true, ['ENGINE' => 'InnoDB']);

        // 8. product_variants
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_type'   => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Varian'],
            'variant_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'sku'            => ['type' => 'VARCHAR', 'constraint' => 80],
            'price'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'discount_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'stock'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'weight_gram'    => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'color_hex'      => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sku');
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_variants', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('product_variants', true);
        $this->forge->dropTable('product_images', true);
        $this->forge->dropTable('products', true);
        $this->forge->dropTable('brands', true);
        $this->forge->dropTable('categories', true);
    }
}
