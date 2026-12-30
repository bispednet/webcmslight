<?php
declare(strict_types=1);

return static function (PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS telephony_operators (
        slug VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
        name VARCHAR(70) NOT NULL,
        url VARCHAR(255) NOT NULL,
        base_host VARCHAR(250) NOT NULL,
        services_it VARCHAR(160) NOT NULL,
        question_it VARCHAR(200) NOT NULL,
        advice_it TEXT NOT NULL,
        bring_it TEXT NOT NULL,
        services_en VARCHAR(160) NOT NULL,
        question_en VARCHAR(200) NOT NULL,
        advice_en TEXT NOT NULL,
        bring_en TEXT NOT NULL,
        needs VARCHAR(255) NOT NULL,
        state ENUM('draft','active','suspended') NOT NULL DEFAULT 'draft',
        revision INT UNSIGNED NOT NULL DEFAULT 1,
        updated_by BIGINT UNSIGNED NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_operator_name(name),
        UNIQUE KEY uq_operator_host(base_host)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $columns=$db->query('SHOW COLUMNS FROM telephony_offers')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('internal_ref',$columns,true)) {
        $db->exec("ALTER TABLE telephony_offers ADD COLUMN internal_ref VARCHAR(80) NOT NULL DEFAULT ''");
    }
    if (!in_array('document_verified_at',$columns,true)) {
        $db->exec('ALTER TABLE telephony_offers ADD COLUMN document_verified_at DATETIME NULL');
    }
};
