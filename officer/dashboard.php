<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireOfficer();

$officer_id = (int)$_SESSION['user_id'];

// Assigned tasks (all)
$stmt = $pdo->prepare("
    SELECT t.id, t.certificate_ref, t.scheduled_date, t.status, t.certificate_path,
           i.name AS institution_name, i.address, i.latitude, i.longitude
    FROM task_assignments ta
    JOIN tasks t ON t.id = ta.task_id
    JOIN institutions i ON i.id = t.institution_id
    WHERE ta.officer_id = ?
    ORDER BY t.scheduled_date ASC, t.id
");
$stmt->execute([$officer_id]);
$assignedTasks = $stmt->fetchAll();

// Group by scheduled_date (cards)
$tasksByDate = [];
foreach ($assignedTasks as $t) {
    $tasksByDate[$t['scheduled_date']][] = $t;
}
ksort($tasksByDate);

$pageTitle = 'Officer Dashboard - ' . APP_NAME;
$extraScripts = '<script src="' . APP_URL . '/assets/js/officer-dashboard.js"></script>';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">My assigned certificates</h1>

<?php if (!empty($tasksByDate)): ?>
    <?php foreach ($tasksByDate as $date => $tasks): ?>
        <div class="card">
            <div class="tasks-date-header">
                <h2><?= htmlspecialchars($date) ?></h2>
                <div class="text-muted"><?= count($tasks) ?> visit<?= count($tasks) !== 1 ? 's' : '' ?></div>
            </div>

            <div class="task-cards">
                <?php foreach ($tasks as $t): ?>
                    <?php
                        $status = $t['status'];
                        $isDone = ($status === 'verified' || $status === 'completed');
                        $statusLabel = ucfirst(str_replace('_', ' ', $status));
                        $statusTone = $isDone ? 'success' : 'warning';
                        $certUrl = $t['certificate_path'] ? (APP_URL . '/' . ltrim($t['certificate_path'], '/')) : '';
                    ?>
                    <div class="task-card" data-task-id="<?= (int)$t['id'] ?>">
                        <div class="task-card-top">
                            <div>
                                <div class="task-inst"><?= htmlspecialchars($t['institution_name']) ?></div>
                                <div class="task-cert">Certificate: <strong><?= htmlspecialchars($t['certificate_ref']) ?></strong></div>
                                <div class="task-address"><?= htmlspecialchars($t['address']) ?></div>
                            </div>
                            <div>
                                <span class="status-pill status-<?= $statusTone ?>"><?= htmlspecialchars($statusLabel) ?></span>
                            </div>
                        </div>

                        <div class="task-metrics">
                            <div class="metric"><span class="label">Distance</span><span class="value" data-distance>—</span></div>
                            <div class="metric"><span class="label">Petrol</span><span class="value" data-petrol>—</span></div>
                            <div class="metric"><span class="label">Cost</span><span class="value" data-cost>—</span></div>
                        </div>

                        <div class="task-actions">
                            <?php if ($certUrl): ?>
                                <a class="btn btn-sm btn-outline" href="<?= htmlspecialchars($certUrl) ?>" target="_blank" rel="noopener">View Certificate</a>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline" type="button" disabled>View Certificate</button>
                            <?php endif; ?>

                            <button class="btn btn-sm btn-primary js-calc-distance" type="button" data-task-id="<?= (int)$t['id'] ?>">Calculate Distance</button>

                            <?php if (!$isDone): ?>
                                <a href="verify.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-primary">Mark result</a>
                            <?php else: ?>
                                <span class="text-muted">Completed</span>
                            <?php endif; ?>
                        </div>
                        <div class="task-msg text-muted" data-msg></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <script>
    window.OFFICER_DASH = {
        calcUrl: '<?= APP_URL ?>/officer/calculate-distance.php'
    };
    </script>
<?php endif; ?>

<?php if (empty($assignedTasks)): ?>
<div class="card">
    <p class="empty-state">You have no assigned verification tasks. Contact admin for assignments.</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
