<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
$pageTitle = 'Review Submission - ' . APP_NAME;
$error = '';
$success = '';

$submission_id = (int)($_GET['id'] ?? 0);
if (!$submission_id) {
    header('Location: dashboard.php');
    exit;
}

// Get submission details
$stmt = $pdo->prepare("
    SELECT cs.*, i.name AS institution_name, i.address, i.district,
           u.full_name AS applicant_full_name, u.username AS applicant_username
    FROM certificate_submissions cs
    JOIN institutions i ON i.id = cs.institution_id
    JOIN users u ON u.id = cs.applicant_id
    WHERE cs.id = ?
");
$stmt->execute([$submission_id]);
$submission = $stmt->fetch();

if (!$submission) {
    header('Location: dashboard.php');
    exit;
}

// If already has a task, redirect to that task
if ($submission['task_id']) {
    header('Location: task-detail.php?id=' . $submission['task_id']);
    exit;
}

$selectedOfficerId = (int)($_POST['officer_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $officer_id   = (int)($_POST['officer_id'] ?? 0);
    $scheduled_date = trim($_POST['scheduled_date'] ?? '');

    if (!$officer_id || empty($scheduled_date)) {
        $error = 'Please select an officer and a scheduled date.';
    } elseif ($scheduled_date < date('Y-m-d')) {
        $error = 'Scheduled date cannot be in the past.';
    } else {
        $pdo->beginTransaction();
        try {
            // Create task from submission. certificate_ref starts blank here —
            // it is generated just below, once we have the task's own unique
            // auto-increment id to base it on. Never wait on or trust any
            // applicant-supplied reference number.
            $stmt = $pdo->prepare("
            INSERT INTO tasks 
    (certificate_ref, institution_id, scheduled_date, notes, created_by, status, certificate_path, officer_id)
VALUES ('', ?, ?, ?, ?, 'assigned', ?, ?)
        ");
        $stmt->execute([
            $submission['institution_id'],
            $scheduled_date,
            $submission['notes'],
            $_SESSION['user_id'],
            $submission['file_path'],
            $officer_id,
        ]);
            $task_id = (int)$pdo->lastInsertId();

            // Auto-generate the official certificate reference number from the
            // task's own unique id — this can never collide with another
            // auto-generated ref, since task ids are unique by definition.
            // The uniqueness check below is just an extra safety net in case
            // it ever matches an old, manually-typed reference number.
            $certificate_ref = 'CERT-' . date('Y') . '-' . str_pad((string)$task_id, 4, '0', STR_PAD_LEFT);
            $dupeCheck = $pdo->prepare('SELECT id FROM tasks WHERE certificate_ref = ? AND id != ?');
            $dupeCheck->execute([$certificate_ref, $task_id]);
            if ($dupeCheck->fetch()) {
                $certificate_ref .= '-' . strtoupper(bin2hex(random_bytes(2)));
            }
            $pdo->prepare('UPDATE tasks SET certificate_ref = ? WHERE id = ?')
                ->execute([$certificate_ref, $task_id]);

            // Assign officer
            $pdo->prepare('INSERT INTO task_assignments (task_id, officer_id) VALUES (?, ?)')
                ->execute([$task_id, $officer_id]);

            // Link task back to submission, store the generated reference
            // number there too (for the applicant's own records), and mark
            // as under_review
            $pdo->prepare("
                UPDATE certificate_submissions 
                SET task_id = ?, certificate_ref = ?, status = 'under_review' 
                WHERE id = ?
            ")->execute([$task_id, $certificate_ref, $submission_id]);

            $pdo->commit();
            header('Location: task-detail.php?id=' . $task_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            die("ERROR: " . $e->getMessage());
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Review Applicant Submission</h1>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Submission Details -->
<div class="card" style="margin-bottom:1.5rem;">
    <h2>Submission Details</h2>
    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="padding:0.4rem 0; color:#666; width:200px;">Applicant</td>
            <td style="padding:0.4rem 0; font-weight:600;">
                <?= htmlspecialchars($submission['applicant_name']) ?>
                <span style="color:#888; font-weight:400;">
                    (<?= htmlspecialchars($submission['applicant_username']) ?>)
                </span>
            </td>
        </tr>
        <tr>
    <td style="padding:0.4rem 0; color:#666;">Certificate Type</td>
    <td style="padding:0.4rem 0; font-weight:600;">
        <?= htmlspecialchars($submission['certificate_type']) ?>
    </td>
</tr>
<tr>
    <td style="padding:0.4rem 0; color:#666;">Certificate Ref</td>
    <td style="padding:0.4rem 0; font-weight:600;">
        <?= $submission['certificate_ref'] ? htmlspecialchars($submission['certificate_ref']) : '<span style="color:#999; font-weight:400;">Will be generated once you assign an officer below</span>' ?>
    </td>
</tr>
        <tr>
            <td style="padding:0.4rem 0; color:#666;">Institution</td>
            <td style="padding:0.4rem 0;">
                <?= htmlspecialchars($submission['institution_name']) ?>,
                <?= htmlspecialchars($submission['district']) ?>
            </td>
        </tr>
        <tr>
            <td style="padding:0.4rem 0; color:#666;">Submitted On</td>
            <td style="padding:0.4rem 0;">
                <?= date('d M Y, h:i A', strtotime($submission['submitted_at'])) ?>
            </td>
        </tr>
        <?php if ($submission['notes']): ?>
        <tr>
            <td style="padding:0.4rem 0; color:#666;">Notes</td>
            <td style="padding:0.4rem 0;"><?= htmlspecialchars($submission['notes']) ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td style="padding:0.4rem 0; color:#666;">Certificate File</td>
            <td style="padding:0.4rem 0;">
                <a href="<?= APP_URL . '/' . htmlspecialchars($submission['file_path']) ?>"
                   target="_blank" class="btn btn-sm btn-outline"
                   style="color:var(--primary);border-color:var(--primary);">
                    View Certificate
                </a>
            </td>
        </tr>
    </table>
</div>

<!-- Assign Officer -->
<div class="card">
    <h2>Assign Verification Officer</h2>
    <form method="post">
        <div id="officer-notice" class="alert" style="display:none;"></div>
        <div class="form-group">
            <label for="officer_id">Select officer *</label>
            <select id="officer_id" name="officer_id" required>
                <option value="">Loading officers...</option>
            </select>
        </div>
        <div class="form-group">
            <label for="scheduled_date">Scheduled date *</label>
            <input type="date" id="scheduled_date" name="scheduled_date" required
                   min="<?= date('Y-m-d') ?>"
                   value="<?= htmlspecialchars($_POST['scheduled_date'] ?? date('Y-m-d')) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Create Task &amp; Assign Officer</button>
        <a href="dashboard.php" class="btn btn-outline"
           style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<script>
(function () {
    const institutionId = <?= (int)$submission['institution_id'] ?>;
    const selectedOfficerId = <?= (int)$selectedOfficerId ?>;
    const officerSelect = document.getElementById('officer_id');
    const notice = document.getElementById('officer-notice');

    function setNotice(msg) {
        if (!msg) { notice.style.display = 'none'; return; }
        notice.textContent = msg;
        notice.style.display = 'block';
    }

    fetch('get-officers.php?institution_id=' + institutionId, {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        officerSelect.innerHTML = '<option value="">Select officer</option>';
        if (data.message) setNotice(data.message);
        (data.officers || []).forEach(o => {
            const opt = document.createElement('option');
            opt.value = o.id;
            let label = o.full_name + ' (' + o.username + ')';
            if (o.ai_recommended == 1) label += ' ⭐ AI Recommended';
            opt.textContent = label;
            if ((!selectedOfficerId && o.ai_recommended == 1) ||
                (selectedOfficerId && Number(o.id) === selectedOfficerId)) {
                opt.selected = true;
            }
            officerSelect.appendChild(opt);
        });
    })
    .catch(() => setNotice('Unable to load officers.'));
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>