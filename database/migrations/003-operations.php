<?php
declare(strict_types=1);

return static function (PDO $db): void {
    if (!$db->query("SHOW COLUMNS FROM products LIKE 'category_slug'")->fetch()) {
        $db->exec('ALTER TABLE products ADD category_slug VARCHAR(80) NULL');
    }
    $db->exec("CREATE TABLE IF NOT EXISTS ingest_log (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        source_id INT UNSIGNED DEFAULT NULL,
        action ENUM('product_upsert','blog_post_created','blog_post_updated','error','info') NOT NULL,
        entity_type VARCHAR(50), entity_slug VARCHAR(150), message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_created (created_at), KEY idx_source(source_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS ingest_sources (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        brand VARCHAR(80) NOT NULL,
        category ENUM('smartphone','informatica','gaming','connettivita','energia','audio','wearable','tablet','accessori') NOT NULL,
        source_type ENUM('rss','api','sitemap','manual') NOT NULL DEFAULT 'rss',
        url VARCHAR(500) NOT NULL, last_fetched_at TIMESTAMP NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 1, notes VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS editorial_runs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        source VARCHAR(60) NOT NULL, item_limit SMALLINT UNSIGNED NOT NULL,
        state ENUM('queued','running','drafts','empty','partial','error') NOT NULL DEFAULT 'queued',
        drafts INT UNSIGNED NOT NULL DEFAULT 0, errors INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL, started_at DATETIME NULL, finished_at DATETIME NULL,
        INDEX idx_editorial_state (state,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    foreach ([
    "CREATE TABLE IF NOT EXISTS product_metrics (
        product_id INT UNSIGNED PRIMARY KEY,
        views_total BIGINT UNSIGNED NOT NULL DEFAULT 0,
        views_30d BIGINT UNSIGNED NOT NULL DEFAULT 0,
        last_viewed_at TIMESTAMP NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS product_metric_daily (
        product_id INT UNSIGNED NOT NULL,
        metric_date DATE NOT NULL,
        views INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (product_id, metric_date),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
] as $sql) $db->exec($sql);
};
