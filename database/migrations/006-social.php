<?php
declare(strict_types=1);

return static function (PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS marketing_posts (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        campaign_code VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        source_type ENUM('service','product','post') NOT NULL,
        source_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        source_hash CHAR(64) NOT NULL,
        landing_path VARCHAR(512) NOT NULL,
        body TEXT NOT NULL,
        image_path VARCHAR(512) NOT NULL DEFAULT '',
        image_hash CHAR(64) NOT NULL DEFAULT '',
        state ENUM('draft','approved','queued','sending','review','published','archived') NOT NULL DEFAULT 'draft',
        scheduled_at DATETIME NULL,
        expires_at DATETIME NOT NULL,
        author_id BIGINT UNSIGNED NOT NULL,
        approved_by BIGINT UNSIGNED NULL,
        approved_at DATETIME NULL,
        last_actor BIGINT UNSIGNED NULL,
        provider_id VARCHAR(180) NULL,
        last_result VARCHAR(180) NULL,
        revision INT UNSIGNED NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_social_queue(state,scheduled_at),
        INDEX idx_social_topic(campaign_code,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
