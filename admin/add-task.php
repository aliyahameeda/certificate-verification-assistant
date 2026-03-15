<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Add Verification Task - ' . APP_NAME;
$error = '';
$success = '';

$institutions = $pdo->query('SELECT id, name, address FROM institutions ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $certificate_ref = trim($_POST['certificate_ref'] ?? '');
    $institution_id = (int)($_POST['institution_id'] ?? 0);
    $scheduled_date = trim($_POST['scheduled_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    if (empty($certificate_ref) || !$institution_id || empty($scheduled_date)) {
        $error = 'Certificate reference, institution and scheduled date are required.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO tasks (certificate_ref, institution_id, scheduled_date, notes, created_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$certificate_ref, $institution_id, $scheduled_date, $notes ?: null, $_SESSION['user_id']]);
        $success = 'Task created successfully.';
        header('Location: dashboard.php?added=1');
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Add Verification Task</h1>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card">
    <form method="post">
        <div class="form-group">
            <label for="certificate_ref">Certificate reference *</label>
            <input type="text" id="certificate_ref" name="certificate_ref" required value="<?= htmlspecialchars($_POST['certificate_ref'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="institution_id">Institution *</label>
            <select id="institution_id" name="institution_id" required>
                <option value="">Select institution</option>
                <?php foreach ($institutions as $i): ?>
                    <option value="<?= (int)$i['id'] ?>" <?= (isset($_POST['institution_id']) && (int)$_POST['institution_id'] === (int)$i['id']) ? 'selected' : '' ?>><?= htmlspecialchars($i['name']) ?> — <?= htmlspecialchars($i['address']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="scheduled_date">Scheduled date *</label>
            <input type="date" id="scheduled_date" name="scheduled_date" required value="<?= htmlspecialchars($_POST['scheduled_date'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Create Task</button>
        <a href="dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
