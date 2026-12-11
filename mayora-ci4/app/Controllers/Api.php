<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class Api extends BaseController
{
    private const MASTER_TABLES = [
        'products'  => 'products',
        'machines'  => 'machines',
        'operators' => 'operators',
    ];

    public function state(): ResponseInterface
    {
        $db = db_connect();
        $masters = [];

        foreach (self::MASTER_TABLES as $key => $table) {
            $masters[$key] = array_map(
                static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']],
                $db->table($table)->select('id, name')->orderBy('id')->get()->getResultArray()
            );
        }

        $orders = $db->table('production_orders po')
            ->select('po.id, po.order_code, po.target_qty, po.due_date, po.produced_qty, po.inspected_qty, po.passed_qty, po.failed_qty, po.status, p.name AS product, m.name AS machine, op.name AS operator')
            ->join('products p', 'p.id = po.product_id')
            ->join('machines m', 'm.id = po.machine_id')
            ->join('operators op', 'op.id = po.operator_id')
            ->orderBy('po.id')
            ->get()
            ->getResultArray();

        $masters['orders'] = array_map(static fn (array $row): array => [
            'id'        => $row['order_code'],
            'product'   => $row['product'],
            'target'    => (int) $row['target_qty'],
            'machine'   => $row['machine'],
            'operator'  => $row['operator'],
            'due'       => $row['due_date'],
            'produced'  => (int) $row['produced_qty'],
            'inspected' => (int) $row['inspected_qty'],
            'pass'      => (int) $row['passed_qty'],
            'fail'      => (int) $row['failed_qty'],
            'status'    => $row['status'],
            '_id'       => (int) $row['id'],
        ], $orders);

        return $this->response->setJSON($masters);
    }

    public function createMaster(string $resource): ResponseInterface
    {
        if (! isset(self::MASTER_TABLES[$resource])) {
            return $this->error('Jenis data master tidak dikenal.', 404);
        }

        $data = $this->request->getJSON(true);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            return $this->error('Nama wajib diisi dan maksimal 120 karakter.', 422);
        }

        $table = self::MASTER_TABLES[$resource];
        $db = db_connect();
        if ($db->table($table)->where('name', $name)->countAllResults() > 0) {
            return $this->error('Nama tersebut sudah terdaftar.', 409);
        }

        $db->table($table)->insert(['name' => $name]);

        return $this->response->setStatusCode(201)->setJSON(['message' => 'Data master ditambahkan.']);
    }

    public function deleteMaster(string $resource, int $id): ResponseInterface
    {
        if (! isset(self::MASTER_TABLES[$resource])) {
            return $this->error('Jenis data master tidak dikenal.', 404);
        }

        $table = self::MASTER_TABLES[$resource];
        $db = db_connect();
        if ($db->table($table)->where('id', $id)->countAllResults() === 0) {
            return $this->error('Data master tidak ditemukan.', 404);
        }

        $references = [
            'products'  => ['production_orders', 'product_id'],
            'machines'  => ['production_orders', 'machine_id'],
            'operators' => ['production_orders', 'operator_id'],
        ];
        [$orderTable, $foreignKey] = $references[$resource];
        if ($db->table($orderTable)->where($foreignKey, $id)->countAllResults() > 0) {
            return $this->error('Data tidak dapat dihapus karena sudah dipakai pada perintah produksi.', 409);
        }

        $db->table($table)->where('id', $id)->delete();

        return $this->response->setJSON(['message' => 'Data master dihapus.']);
    }

    public function createOrder(): ResponseInterface
    {
        $data = $this->request->getJSON(true);
        $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT);
        $machineId = filter_var($data['machine_id'] ?? null, FILTER_VALIDATE_INT);
        $operatorId = filter_var($data['operator_id'] ?? null, FILTER_VALIDATE_INT);
        $target = filter_var($data['target'] ?? null, FILTER_VALIDATE_INT);
        $due = (string) ($data['due'] ?? '');

        if (! $productId || ! $machineId || ! $operatorId || ! $target || $target < 1 || ! $this->validDate($due)) {
            return $this->error('Produk, mesin, operator, target positif, dan tanggal selesai yang valid wajib diisi.', 422);
        }

        $db = db_connect();
        foreach ([['products', $productId], ['machines', $machineId], ['operators', $operatorId]] as [$table, $id]) {
            if ($db->table($table)->where('id', $id)->countAllResults() === 0) {
                return $this->error('Data master yang dipilih tidak ditemukan.', 422);
            }
        }

        $nextNumber = (int) ($db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(order_code, 4) AS UNSIGNED)), 0) + 1 AS next_number FROM production_orders")->getRowArray()['next_number'] ?? 1);
        $db->table('production_orders')->insert([
            'order_code'   => 'PO-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT),
            'product_id'   => $productId,
            'machine_id'   => $machineId,
            'operator_id'  => $operatorId,
            'target_qty'   => $target,
            'due_date'     => $due,
            'status'       => 'Pending',
        ]);

        return $this->response->setStatusCode(201)->setJSON(['message' => 'Perintah produksi dibuat.']);
    }

    public function startOrder(int $id): ResponseInterface
    {
        $order = $this->findOrder($id);
        if ($order === null) {
            return $this->error('Perintah produksi tidak ditemukan.', 404);
        }
        if ($order['status'] !== 'Pending') {
            return $this->error('Hanya perintah berstatus Pending yang dapat dimulai.', 409);
        }

        db_connect()->table('production_orders')->where('id', $id)->update(['status' => 'InProgress']);

        return $this->response->setJSON(['message' => 'Produksi dimulai.']);
    }

    public function addProduction(int $id): ResponseInterface
    {
        $order = $this->findOrder($id);
        if ($order === null) {
            return $this->error('Perintah produksi tidak ditemukan.', 404);
        }
        if ($order['status'] !== 'InProgress') {
            return $this->error('Hasil hanya dapat dicatat saat produksi berstatus In Progress.', 409);
        }

        $data = $this->request->getJSON(true);
        $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (! $quantity || $quantity < 1) {
            return $this->error('Jumlah produksi harus bilangan bulat positif.', 422);
        }

        $actualQuantity = min($quantity, (int) $order['target_qty'] - (int) $order['produced_qty']);
        $db = db_connect();
        $db->transStart();
        $db->table('production_records')->insert(['order_id' => $id, 'quantity' => $actualQuantity]);
        $produced = (int) $order['produced_qty'] + $actualQuantity;
        $this->updateOrderProgress($id, $order, ['produced_qty' => $produced]);
        $db->transComplete();

        return $this->response->setJSON(['message' => 'Hasil produksi dicatat.']);
    }

    public function addInspection(int $id): ResponseInterface
    {
        $order = $this->findOrder($id);
        if ($order === null) {
            return $this->error('Perintah produksi tidak ditemukan.', 404);
        }

        $data = $this->request->getJSON(true);
        $inspected = filter_var($data['inspected'] ?? null, FILTER_VALIDATE_INT);
        $failed = filter_var($data['failed'] ?? 0, FILTER_VALIDATE_INT);
        $waiting = (int) $order['produced_qty'] - (int) $order['inspected_qty'];
        if (! $inspected || $inspected < 1 || $failed === false || $failed < 0 || $failed > $inspected || $inspected > $waiting) {
            return $this->error('Jumlah pemeriksaan atau unit gagal tidak valid.', 422);
        }

        $db = db_connect();
        $db->transStart();
        $db->table('quality_inspections')->insert([
            'order_id'       => $id,
            'inspected_qty'  => $inspected,
            'failed_qty'     => $failed,
        ]);
        $updates = [
            'inspected_qty' => (int) $order['inspected_qty'] + $inspected,
            'passed_qty'    => (int) $order['passed_qty'] + $inspected - $failed,
            'failed_qty'    => (int) $order['failed_qty'] + $failed,
        ];
        $this->updateOrderProgress($id, $order, $updates);
        $db->transComplete();

        return $this->response->setJSON(['message' => 'Hasil pemeriksaan kualitas disimpan.']);
    }

    public function reset(): ResponseInterface
    {
        $db = db_connect();
        $db->transStart();
        foreach (['quality_inspections', 'production_records', 'production_orders', 'products', 'machines', 'operators'] as $table) {
            $db->table($table)->where('id >', 0)->delete();
        }
        \Config\Database::seeder()->call('DemoSeeder');
        $db->transComplete();

        return $this->response->setJSON(['message' => 'Data contoh dipulihkan.']);
    }

    private function findOrder(int $id): ?array
    {
        return db_connect()->table('production_orders')->where('id', $id)->get()->getRowArray() ?: null;
    }

    private function updateOrderProgress(int $id, array $order, array $updates): void
    {
        $produced = $updates['produced_qty'] ?? (int) $order['produced_qty'];
        $inspected = $updates['inspected_qty'] ?? (int) $order['inspected_qty'];
        $updates['status'] = $produced >= (int) $order['target_qty']
            ? ($inspected >= $produced ? 'Completed' : 'QC')
            : 'InProgress';

        db_connect()->table('production_orders')->where('id', $id)->update($updates);
    }

    private function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function error(string $message, int $status): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(['error' => $message]);
    }
}
