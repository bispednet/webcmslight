<?php
declare(strict_types=1);

return static function (PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS telephony_offers (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        operator_slug VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        code VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        kind ENUM('offer','installment') NOT NULL,
        title_it VARCHAR(140) NOT NULL,
        description_it TEXT NOT NULL,
        requirements_it TEXT NOT NULL,
        title_en VARCHAR(140) NOT NULL DEFAULT '',
        description_en TEXT NOT NULL,
        requirements_en TEXT NOT NULL,
        monthly_cents INT UNSIGNED NOT NULL,
        upfront_cents INT UNSIGNED NOT NULL,
        months SMALLINT UNSIGNED NOT NULL,
        source_url VARCHAR(1000) NOT NULL,
        valid_from DATE NOT NULL,
        valid_until DATE NOT NULL,
        state ENUM('draft','approved','withdrawn') NOT NULL DEFAULT 'draft',
        revision INT UNSIGNED NOT NULL DEFAULT 1,
        feed_version INT UNSIGNED NULL,
        feed_hash CHAR(64) NULL,
        checked_at DATETIME NULL,
        approved_by BIGINT UNSIGNED NULL,
        updated_by BIGINT UNSIGNED NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_telephony_offer(operator_slug,code),
        INDEX idx_telephony_visible(state,valid_until,valid_from)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
