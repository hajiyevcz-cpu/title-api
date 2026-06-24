<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ManticoreService
{
    public function indexOrder(array $order): void
    {
        $connection = DB::connection('manticore');

        $connection->statement("
            INSERT INTO orders_index (id, name, email, number, status, create_date)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                email = VALUES(email),
                number = VALUES(number),
                status = VALUES(status),
                create_date = VALUES(create_date)
        ", [
            $order['id'],
            $order['name'] ?? '',
            $order['email'] ?? '',
            $order['number'] ?? '',
            $order['status'] ?? 1,
            strtotime($order['create_date'] ?? 'now'),
        ]);
    }

    public function search(string $query, int $limit = 10, int $offset = 0): array
    {
        $connection = DB::connection('manticore');

        $results = $connection->select("
            SELECT id, name, email, number, status
            FROM orders_index
            WHERE MATCH(?)
            LIMIT ? OFFSET ?
        ", [$query, $limit, $offset]);

        return array_map(fn($r) => (array) $r, $results);
    }

    public function createIndex(): void
    {
        $connection = DB::connection('manticore');

        $connection->statement("
            CREATE TABLE IF NOT EXISTS orders_index (
                id bigint,
                name text,
                email string,
                number string,
                status integer,
                create_date timestamp
            ) engine='columnar'
        ");
    }
}
