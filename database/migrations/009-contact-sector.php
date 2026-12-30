<?php
declare(strict_types=1);

return static function (PDO $db): void {
    // Older contacts retain their original text and any assignment made by staff.
    if (!$db->query("SHOW COLUMNS FROM contact_messages LIKE 'sector'")->fetch()) {
        $db->exec('ALTER TABLE contact_messages ADD COLUMN sector VARCHAR(24) NULL');
    }
};
