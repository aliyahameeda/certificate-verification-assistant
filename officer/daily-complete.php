<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireOfficer();

header('Content-Type: application/json');

function jsonOut(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['ok' => false, 'message' => 'Invalid request method.'], 405);
}

$officer_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT t.id, t.status, (vr.task_id IS NOT NULL) AS has_result
    FROM task_assignments ta
    JOIN tasks t ON t.id = ta.task_id
    LEFT JOIN verification_results vr ON vr.task_id = t.id
    WHERE ta.officer_id = ?
      AND t.scheduled_date = CURDATE()
      AND COALESCE(t.daily_completed, 0) = 0
");
$stmt->execute([$officer_id]);
$tasks = $stmt->fetchAll();

if (empty($tasks)) {
    require_once __DIR__ . '/RetrainingManager.php';
    $manager = new RetrainingManager($pdo, __DIR__ . '/../officer-ai-model/last_retrain.json');
    $manager->checkAndRetrain();
    jsonOut(['ok' => false, 'message' => 'No pending daily tasks for today (already completed or none assigned).']);
}

$allMarked = true;
foreach ($tasks as $task) {
    if (!taskHasVerificationResult($task)) {
        $allMarked = false;
        break;
    }
}

$pdo->beginTransaction();
try {
    if (!$allMarked) {
        $failStmt = $pdo->prepare("
            UPDATE tasks t
            INNER JOIN task_assignments ta ON ta.task_id = t.id
            LEFT JOIN verification_results vr ON vr.task_id = t.id
            SET t.status = 'failed'
            WHERE ta.officer_id = ?
              AND t.scheduled_date = CURDATE()
              AND COALESCE(t.daily_completed, 0) = 0
              AND t.status NOT IN ('completed', 'verified')
              AND vr.task_id IS NULL
        ");
        $failStmt->execute([$officer_id]);
    }

    $completeStmt = $pdo->prepare("
        UPDATE tasks t
        INNER JOIN task_assignments ta ON ta.task_id = t.id
        SET t.daily_completed = 1
        WHERE ta.officer_id = ?
          AND t.scheduled_date = CURDATE()
          AND COALESCE(t.daily_completed, 0) = 0
    ");
    $completeStmt->execute([$officer_id]);

    $pdo->commit();
    // Check if model retraining needed
    require_once __DIR__ . '/RetrainingManager.php';
    $manager = new RetrainingManager($pdo, __DIR__ . '/../officer-ai-model/last_retrain.json');
$result = $manager->checkAndRetrain();
file_put_contents(__DIR__ . '/../officer-ai-model/debug_log.txt', json_encode($result) . "\n", FILE_APPEND);
    jsonOut([
        'ok' => true,
        'message' => $allMarked
            ? 'Daily tasks marked as completed.'
            : 'Daily tasks closed. Unmarked tasks were recorded as failed.',
        'failed_marked' => !$allMarked,
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonOut(['ok' => false, 'message' => 'Could not complete daily tasks. Please try again.'], 500);
}
