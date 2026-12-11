<?php

function ensure_message_media_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    foreach ([
        'type' => "ALTER TABLE messages ADD COLUMN type ENUM('text','image','voice','call') NOT NULL DEFAULT 'text'",
        'media' => "ALTER TABLE messages ADD COLUMN media VARCHAR(500) NOT NULL DEFAULT ''",
        'duration' => "ALTER TABLE messages ADD COLUMN duration INT NOT NULL DEFAULT 0",
    ] as $column => $sql) {
        $exists = (int) db_value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['messages', $column], 0);
        if ($exists === 0) db()->exec($sql);
    }
}

function message_row_payload(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'sender_id' => (int) $row['sender_id'],
        'content' => $row['content'],
        'type' => $row['type'] ?? 'text',
        'media' => !empty($row['media']) ? absolute_url(media_url($row['media'])) : '',
        'duration' => (int) ($row['duration'] ?? 0),
        'is_read' => (int) $row['is_read'] === 1,
        'created_at' => $row['created_at'],
    ];
}
