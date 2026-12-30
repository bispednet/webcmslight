<?php
declare(strict_types=1);

/**
 * Stop writes during the migration. Historical product names, prices, slugs
 * and order identifiers stay on the order even when the item disappears.
 */
return static function (PDO $db): void {
    $columns = static function (string $table) use ($db): array {
        return $db->query("SHOW COLUMNS FROM " . $table)->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    };

    if (!isset($columns('products')['archived_at'])) {
        $db->exec('ALTER TABLE products ADD COLUMN archived_at DATETIME NULL');
    }

    $fields = $columns('product_payment_orders');
    $changes = [];
    foreach ([
        'product_id_snapshot' => 'INT UNSIGNED NULL',
        'product_sku' => 'VARCHAR(120) NULL',
        'quantity' => 'INT UNSIGNED NOT NULL DEFAULT 1',
        'request_key' => 'CHAR(64) NULL',
        'stock_reserved' => 'TINYINT(1) NOT NULL DEFAULT 0',
    ] as $key => $type) {
        if (!isset($fields[$key])) {
            $changes[] = "ADD COLUMN {$key} {$type}";
        }
    }

    $status = $fields['status']['Type'];
    if (str_starts_with($status, 'enum(')) {
        $expanded = $status;
        foreach (['capturing', 'reconcile'] as $name) {
            if (!str_contains($expanded, "'{$name}'")) {
                $expanded = substr($expanded, 0, -1) . ",'{$name}')";
            }
        }
        if ($expanded !== $status) {
            $changes[] = "MODIFY COLUMN status {$expanded} NOT NULL DEFAULT 'created'";
        }
    }

    $indexes = array_column($db->query('SHOW INDEX FROM product_payment_orders')->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
    if (!in_array('uq_orders_request_key', $indexes, true)) {
        $changes[] = 'ADD UNIQUE KEY uq_orders_request_key (request_key)';
    }
    if (!in_array('idx_orders_reservations', $indexes, true)) {
        $changes[] = 'ADD INDEX idx_orders_reservations (product_id,stock_reserved)';
    }
    if ($changes) {
        $db->exec('ALTER TABLE product_payment_orders ' . implode(', ', $changes));
    }

    $db->exec("UPDATE product_payment_orders o LEFT JOIN products p ON p.id=o.product_id
        SET o.product_id_snapshot=o.product_id, o.product_sku=COALESCE(o.product_sku,p.sku), o.updated_at=o.updated_at
        WHERE o.product_id_snapshot IS NULL AND o.product_id IS NOT NULL");

    $foreignKey = $db->query("SELECT rc.CONSTRAINT_NAME, rc.DELETE_RULE
        FROM information_schema.REFERENTIAL_CONSTRAINTS rc
        JOIN information_schema.KEY_COLUMN_USAGE k ON k.CONSTRAINT_SCHEMA=rc.CONSTRAINT_SCHEMA
            AND k.CONSTRAINT_NAME=rc.CONSTRAINT_NAME AND k.TABLE_NAME=rc.TABLE_NAME
        WHERE rc.CONSTRAINT_SCHEMA=DATABASE() AND rc.TABLE_NAME='product_payment_orders'
            AND k.COLUMN_NAME='product_id' AND k.REFERENCED_TABLE_NAME='products'")->fetch(PDO::FETCH_ASSOC);

    if (!$foreignKey || $foreignKey['DELETE_RULE'] !== 'SET NULL' || $fields['product_id']['Null'] !== 'YES') {
        // MySQL cannot modify a column while its previous FK still exists.
        // A restart after a failed DDL statement also handles the missing FK.
        if ($foreignKey) {
            $name = $foreignKey['CONSTRAINT_NAME'];
            if (!preg_match('/^[a-zA-Z0-9_]+$/D', $name)) {
                throw new RuntimeException('Controllare il nome della relazione ordini/prodotti.');
            }
            $db->exec('ALTER TABLE product_payment_orders DROP FOREIGN KEY ' . $name);
        }
        $db->exec('ALTER TABLE product_payment_orders MODIFY product_id INT UNSIGNED NULL,
            ADD CONSTRAINT fk_orders_current_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL');
    }

    $db->exec("CREATE TABLE IF NOT EXISTS pc_quote_snapshots (
        reference CHAR(32) PRIMARY KEY,
        product_slug VARCHAR(150) NOT NULL,
        selection_json JSON NOT NULL,
        summary TEXT NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        created_at DATETIME NOT NULL,
        expires_at DATETIME NOT NULL,
        INDEX idx_pc_quote_expires (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
