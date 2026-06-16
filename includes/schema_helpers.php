<?php
/**
 * Lightweight schema checks (non-destructive).
 */
function ensureTaskSchema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $col = $pdo->query("SHOW COLUMNS FROM tasks LIKE 'daily_completed'")->fetch();
    if (!$col) {
        $pdo->exec('ALTER TABLE tasks ADD COLUMN daily_completed TINYINT NOT NULL DEFAULT 0');
    }

    $statusCol = $pdo->query("SHOW COLUMNS FROM tasks LIKE 'status'")->fetch();
    $type = (string)($statusCol['Type'] ?? '');
    if ($statusCol && (stripos($type, 'completed') === false || stripos($type, 'failed') === false)) {
        $pdo->exec("ALTER TABLE tasks MODIFY status ENUM('pending', 'assigned', 'in_progress', 'verified', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'pending'");
    }
}

function taskHasVerificationResult(array $taskRow): bool
{
    return in_array($taskRow['status'] ?? '', ['completed', 'verified'], true)
        || !empty($taskRow['has_result']);
}
