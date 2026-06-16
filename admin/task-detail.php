<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$task_id = (int)($_GET['id'] ?? 0);
if (!$task_id) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT t.*, i.name AS institution_name, i.address, i.latitude, i.longitude,
           u.full_name AS officer_name, u.username AS officer_username
    FROM tasks t
    JOIN institutions i ON i.id = t.institution_id
    LEFT JOIN task_assignments ta ON ta.task_id = t.id
    LEFT JOIN users u ON u.id = ta.officer_id
    WHERE t.id = ?
");
$stmt->execute([$task_id]);
$task = $stmt->fetch();
if (!$task) {
    header('Location: dashboard.php');
    exit;
}

$result = null;
$dailyCompleted = (int)($task['daily_completed'] ?? 0) === 1;
$canShowVerification = $dailyCompleted && in_array($task['status'], ['completed', 'verified', 'failed'], true);
if ($canShowVerification) {
    $stmt = $pdo->prepare('SELECT result, remarks, verified_at FROM verification_results WHERE task_id = ?');
    $stmt->execute([$task_id]);
    $result = $stmt->fetch();
}

$pageTitle = 'Task #' . $task_id . ' - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<?php if (!empty($_GET['assigned'])): ?>
    <div class="alert alert-success">Task assigned successfully.</div>
<?php endif; ?>

<h1 class="page-title">Task: <?= htmlspecialchars($task['certificate_ref']) ?></h1>

<div class="card">
    <h2>Details</h2>
    <table>
        <tr><th>Certificate reference</th><td><?= htmlspecialchars($task['certificate_ref']) ?></td></tr>
        <tr><th>Institution</th><td><?= htmlspecialchars($task['institution_name']) ?></td></tr>
        <tr><th>Address</th><td><?= htmlspecialchars($task['address']) ?></td></tr>
        <tr><th>Scheduled date</th><td><?= htmlspecialchars($task['scheduled_date']) ?></td></tr>
        <tr><th>Status</th><td><span class="badge badge-<?= str_replace('_', '-', $task['status']) ?>"><?= ucfirst(str_replace('_', ' ', $task['status'])) ?></span></td></tr>
        <tr><th>Assigned to</th><td><?= htmlspecialchars($task['officer_name'] ?? '—') ?><?= $task['officer_username'] ? ' (' . htmlspecialchars($task['officer_username']) . ')' : '' ?></td></tr>
        <?php if ($task['notes']): ?>
            <tr><th>Notes</th><td><?= nl2br(htmlspecialchars($task['notes'])) ?></td></tr>
        <?php endif; ?>
        <?php if ($canShowVerification && $task['status'] === 'failed' && !$result): ?>
            <tr><th>Verification result</th><td><span class="badge badge-fraud">Failed (not completed)</span></td></tr>
        <?php elseif ($result): ?>
            <tr><th>Verification result</th><td><span class="badge badge-<?= $result['result'] === 'verified_genuine' ? 'genuine' : 'fraud' ?>"><?= $result['result'] === 'verified_genuine' ? 'Verified Genuine' : 'Verified Fraud' ?></span></td></tr>
            <tr><th>Remarks</th><td><?= nl2br(htmlspecialchars($result['remarks'] ?? '—')) ?></td></tr>
            <tr><th>Verified at</th><td><?= htmlspecialchars($result['verified_at']) ?></td></tr>
        <?php elseif (in_array($task['status'], ['completed', 'verified', 'failed'], true) && !$dailyCompleted): ?>
            <tr><th>Verification result</th><td class="text-muted">Pending officer daily completion</td></tr>
        <?php endif; ?>
    </table>

    <?php if ($task['status'] === 'pending'): ?>
        <p style="margin-top:1rem;"><a href="assign-task.php?id=<?= $task_id ?>" class="btn btn-primary">Assign to officer</a></p>
    <?php endif; ?>
    <p><a href="dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);">Back to Dashboard</a></p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
