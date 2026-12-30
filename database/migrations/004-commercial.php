<?php
declare(strict_types=1);

return static function (PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS commercial_cases (
        source ENUM('contact','appointment','chat') NOT NULL,
        source_id BIGINT UNSIGNED NOT NULL,
        parent_ref VARCHAR(40) NULL,
        sector VARCHAR(50) NOT NULL,
        owner VARCHAR(100) NOT NULL DEFAULT '',
        priority TINYINT UNSIGNED NOT NULL DEFAULT 2,
        stage ENUM('new','qualified','contacted','quoted','won','lost','archived') NOT NULL DEFAULT 'new',
        next_action VARCHAR(255) NOT NULL DEFAULT '',
        due_at DATETIME NULL,
        responded_at DATETIME NULL,
        minutes_spent INT UNSIGNED NOT NULL DEFAULT 0,
        margin DECIMAL(12,2) NULL,
        updated_by BIGINT UNSIGNED NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(source,source_id), INDEX idx_cases_followup(stage,due_at), INDEX idx_cases_parent(parent_ref)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->exec("CREATE TABLE IF NOT EXISTS knowledge_reviews (
        source_id BIGINT UNSIGNED PRIMARY KEY,
        origin ENUM('manual','social','offer') NOT NULL,
        sector VARCHAR(50) NOT NULL, url VARCHAR(500) NOT NULL,
        valid_from DATETIME NULL, valid_until DATETIME NULL,
        state ENUM('draft','approved','withdrawn') NOT NULL DEFAULT 'draft',
        reviewed_by BIGINT UNSIGNED NULL, reviewed_at DATETIME NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_knowledge_review FOREIGN KEY(source_id) REFERENCES ai_knowledge_sources(id) ON DELETE CASCADE,
        INDEX idx_review_active(state,valid_until)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if (!$db->query("SHOW COLUMNS FROM ai_conversations LIKE 'privacy_decided_at'")->fetch()) {
        $db->exec('ALTER TABLE ai_conversations ADD privacy_decided_at DATETIME NULL');
    }
};
