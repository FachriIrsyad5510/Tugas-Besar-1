<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProductionTables extends Migration
{
    public function up()
    {
        foreach (['products', 'machines', 'operators'] as $table) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'name' => ['type' => 'VARCHAR', 'constraint' => 120],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('name', false, true);
            $this->forge->createTable($table, true);
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_code' => ['type' => 'VARCHAR', 'constraint' => 20],
            'product_id' => ['type' => 'INT', 'unsigned' => true],
            'machine_id' => ['type' => 'INT', 'unsigned' => true],
            'operator_id' => ['type' => 'INT', 'unsigned' => true],
            'target_qty' => ['type' => 'INT', 'unsigned' => true],
            'due_date' => ['type' => 'DATE'],
            'produced_qty' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'inspected_qty' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'passed_qty' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'failed_qty' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_code', false, true);
        $this->forge->addKey('product_id');
        $this->forge->addKey('machine_id');
        $this->forge->addKey('operator_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('machine_id', 'machines', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('operator_id', 'operators', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('production_orders', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_id' => ['type' => 'INT', 'unsigned' => true],
            'quantity' => ['type' => 'INT', 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('order_id', 'production_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('production_records', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'order_id' => ['type' => 'INT', 'unsigned' => true],
            'inspected_qty' => ['type' => 'INT', 'unsigned' => true],
            'failed_qty' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('order_id', 'production_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('quality_inspections', true);
    }

    public function down()
    {
        $this->forge->dropTable('quality_inspections', true);
        $this->forge->dropTable('production_records', true);
        $this->forge->dropTable('production_orders', true);
        $this->forge->dropTable('operators', true);
        $this->forge->dropTable('machines', true);
        $this->forge->dropTable('products', true);
    }
}
