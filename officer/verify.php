<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireOfficer();

$task_id = (int)($_GET['id'] ?? 0);
$officer_id = (int)$_SESSION['user_id'];

if (!$task_id) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT t.id, t.certificate_ref, t.status, i.name AS institution_name
    FROM task_assignments ta
    JOIN tasks t ON t.id = ta.task_id
    JOIN institutions i ON i.id = t.institution_id
    WHERE ta.officer_id = ? AND t.id = ?
");
$stmt->execute([$officer_id, $task_id]);
$task = $stmt->fetch();
if (!$task) {
    header('Location: dashboard.php');
    exit;
}
if (in_array($task['status'], ['completed', 'verified'], true)) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $_POST['result'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');
    if (!in_array($result, ['verified_genuine', 'verified_fraud'], true)) {
        $error = 'Please select a verification result.';
    } else {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO verification_results (task_id, officer_id, result, remarks) VALUES (?, ?, ?, ?)')->execute([$task_id, $officer_id, $result, $remarks ?: null]);
            $pdo->prepare("UPDATE tasks SET status = 'completed' WHERE id = ?")->execute([$task_id]);
            $pdo->commit();
            header('Location: dashboard.php?verified=1');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Could not save result. Please try again.';
        }
    }
}

$pageTitle = 'Mark verification result - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Mark verification result</h1>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card">
    <p><strong>Certificate:</strong> <?= htmlspecialchars($task['certificate_ref']) ?></p>
    <p><strong>Institution:</strong> <?= htmlspecialchars($task['institution_name']) ?></p>

    <form method="post" style="margin-top:1rem;">
        <div class="form-group">
            <label>Result *</label>
            <div>
                <label style="display:inline-flex;align-items:center;gap:0.5rem;margin-right:1rem;">
                    <input type="radio" name="result" value="verified_genuine" required> Verified Genuine
                </label>
                <label style="display:inline-flex;align-items:center;gap:0.5rem;">
                    <input type="radio" name="result" value="verified_fraud"> Verified Fraud
                </label>
            </div>
        </div>
        <div class="form-group">
            <label for="remarks">Remarks</label>
            <textarea id="remarks" name="remarks" rows="3" placeholder="Optional notes..."><?= htmlspecialchars($_POST['remarks'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save result</button>
        <a href="dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
