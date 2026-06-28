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

$stmt = $pdo->prepare('SELECT t.*, i.name AS institution_name, i.district AS institution_district FROM tasks t JOIN institutions i ON i.id = t.institution_id WHERE t.id = ?');
$stmt->execute([$task_id]);
$task = $stmt->fetch();
if (!$task) {
    header('Location: dashboard.php');
    exit;
}
if ($task['status'] !== 'pending') {
    header('Location: task-detail.php?id=' . $task_id);
    exit;
}

$officerNotice = '';
$officerStmt = $pdo->prepare("SELECT id, full_name, username FROM users WHERE role = 'officer' AND district = ? ORDER BY full_name");
$officerStmt->execute([$task['institution_district']]);
$officers = $officerStmt->fetchAll();
if (empty($officers)) {
    $officers = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'officer' ORDER BY full_name")->fetchAll();
    $officerNotice = 'No officers found in this district, showing all available officers';
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $officer_id = (int)($_POST['officer_id'] ?? 0);
    if (!$officer_id) {
        $error = 'Please select an officer.';
    } else {
        $pdo->prepare('INSERT INTO task_assignments (task_id, officer_id) VALUES (?, ?)')->execute([$task_id, $officer_id]);
        $pdo->prepare("
        UPDATE tasks 
        SET status = 'assigned', officer_id = ? 
        WHERE id = ?
    ")->execute([$officer_id, $task_id]);
        header('Location: task-detail.php?id=' . $task_id . '&assigned=1');
        exit;
    }
}

$pageTitle = 'Assign Task - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Assign task to officer</h1>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($officerNotice): ?><div class="alert"><?= htmlspecialchars($officerNotice) ?></div><?php endif; ?>

<div class="card">
    <p><strong>Certificate:</strong> <?= htmlspecialchars($task['certificate_ref']) ?></p>
    <p><strong>Institution:</strong> <?= htmlspecialchars($task['institution_name']) ?></p>
    <p><strong>Scheduled date:</strong> <?= htmlspecialchars($task['scheduled_date']) ?></p>

    <form method="post" style="margin-top:1rem;">
        <div class="form-group">
            <label for="officer_id">Verification officer *</label>
            <select id="officer_id" name="officer_id" required>
                <option value="">Select officer</option>
                <?php foreach ($officers as $o): ?>
                    <option value="<?= (int)$o['id'] ?>"><?= htmlspecialchars($o['full_name']) ?> (<?= htmlspecialchars($o['username']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Assign</button>
        <a href="task-detail.php?id=<?= $task_id ?>" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
