<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run()
    {
        foreach (['Chocolate Bar', 'Wafer Roll', 'Biscuit Cream', 'Candy Mint'] as $name) {
            $this->db->table('products')->insert(['name' => $name]);
        }
        foreach (['Production Machine 01', 'Production Machine 02', 'Production Machine 03'] as $name) {
            $this->db->table('machines')->insert(['name' => $name]);
        }
        foreach (['Budi Santoso', 'Siti Rahma', 'Agus Pratama'] as $name) {
            $this->db->table('operators')->insert(['name' => $name]);
        }

        $productIds = array_column($this->db->table('products')->select('id')->orderBy('id')->get()->getResultArray(), 'id');
        $machineIds = array_column($this->db->table('machines')->select('id')->orderBy('id')->get()->getResultArray(), 'id');
        $operatorIds = array_column($this->db->table('operators')->select('id')->orderBy('id')->get()->getResultArray(), 'id');

        $this->db->table('production_orders')->insert([
            'order_code' => 'PO-001',
            'product_id' => $productIds[0],
            'machine_id' => $machineIds[0],
            'operator_id' => $operatorIds[0],
            'target_qty' => 1000,
            'due_date' => '2026-12-15',
            'produced_qty' => 500,
            'inspected_qty' => 500,
            'passed_qty' => 480,
            'failed_qty' => 20,
            'status' => 'InProgress',
        ]);
        $this->db->table('production_orders')->insert([
            'order_code' => 'PO-002',
            'product_id' => $productIds[1],
            'machine_id' => $machineIds[1],
            'operator_id' => $operatorIds[1],
            'target_qty' => 800,
            'due_date' => '2026-12-18',
            'status' => 'Pending',
        ]);

        $orderId = (int) $this->db->table('production_orders')
            ->where('order_code', 'PO-001')
            ->get()
            ->getRowArray()['id'];
        $this->db->table('production_records')->insert(['order_id' => $orderId, 'quantity' => 500]);
        $this->db->table('quality_inspections')->insert([
            'order_id' => $orderId,
            'inspected_qty' => 500,
            'failed_qty' => 20,
        ]);
    }
}
