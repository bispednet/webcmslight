<?php
declare(strict_types=1);

return static function (PDO $db): void {
    // All historical sources remain unattributed until reviewed by staff.
    $source = ['campaign_code'=>"VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'ND'"];
    $columns = [
        'contact_messages'=>$source, 'appointment_requests'=>$source, 'ai_leads'=>$source,
        'commercial_cases'=>[
            'campaign_override'=>'VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NULL',
            'was_qualified'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'was_quoted'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'appointment_held'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'payment_reconciled'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'time_recorded'=>'TINYINT(1) NOT NULL DEFAULT 0',
        ],
    ];
    foreach ($columns as $table => $fields) {
        $existing = $db->query("SHOW COLUMNS FROM {$table}")->fetchAll(PDO::FETCH_COLUMN);
        $add = [];
        foreach ($fields as $field => $definition) {
            if (!in_array($field, $existing, true)) $add[] = "ADD COLUMN {$field} {$definition}";
        }
        if ($add) $db->exec("ALTER TABLE {$table} " . implode(', ', $add));
    }
    $db->exec("CREATE TABLE IF NOT EXISTS campaign_costs (
        period_start DATE NOT NULL,
        campaign_code VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        production_minutes INT UNSIGNED NOT NULL DEFAULT 0,
        updated_by BIGINT UNSIGNED NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(period_start,campaign_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
