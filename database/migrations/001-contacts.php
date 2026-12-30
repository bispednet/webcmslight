<?php
declare(strict_types=1);

return static function (PDO $db): void {
    // All tables are additive. Existing contact and appointment IDs are left intact.
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS web_submissions (
    request_key CHAR(64) CHARACTER SET ascii PRIMARY KEY,
    reference CHAR(16) CHARACTER SET ascii NOT NULL UNIQUE,
    kind VARCHAR(32) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    locale CHAR(2) NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY idx_submission_entity (kind, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS contact_outbox (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_type VARCHAR(48) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    target VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    available_at DATETIME NOT NULL,
    started_at DATETIME NULL,
    sent_at DATETIME NULL,
    last_error VARCHAR(120) NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY idx_contact_job (job_type, entity_id, target),
    INDEX idx_contact_queue (status, available_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) CHARACTER SET ascii NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    locale CHAR(2) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    generation CHAR(32) CHARACTER SET ascii NOT NULL UNIQUE,
    requested_at DATETIME NOT NULL,
    confirmed_at DATETIME NULL,
    revoked_at DATETIME NULL,
    INDEX idx_subscriber_status (status, confirmed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS newsletter_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subscriber_id BIGINT UNSIGNED NOT NULL,
    generation CHAR(32) CHARACTER SET ascii NOT NULL,
    event_type VARCHAR(20) NOT NULL,
    policy_version VARCHAR(32) NOT NULL,
    locale CHAR(2) NOT NULL,
    occurred_at DATETIME NOT NULL,
    UNIQUE KEY idx_consent_event (subscriber_id, generation, event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
};
