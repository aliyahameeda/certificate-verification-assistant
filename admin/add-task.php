<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

// Tasks are now created from applicant submissions only
header('Location: dashboard.php?info=Tasks are created from applicant submissions.');
exit;

$pageTitle = 'Add Verification Task - ' . APP_NAME;
$error = '';
$success = '';

$institutions = $pdo->query('SELECT id, name, address, district FROM institutions ORDER BY name')->fetchAll();
$selectedOfficerId = (int)($_POST['officer_id'] ?? 0);

function storeCertificateUpload(array $file): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return [false, null, 'Invalid upload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, null, 'Upload failed. Please try again.'];
    }
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return [false, null, 'Upload failed.'];
    }

    $maxBytes = 10 * 1024 * 1024; // 10MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return [false, null, 'Certificate file is too large (max 10MB).'];
    }

    $originalName = $file['name'] ?? 'certificate';
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowed, true)) {
        return [false, null, 'Unsupported file type. Upload PDF/JPG/PNG.'];
    }

    $uploadDir = __DIR__ . '/../uploads/certificates';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
        return [false, null, 'Unable to create upload directory.'];
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', pathinfo($originalName, PATHINFO_FILENAME));
    $safeBase = trim($safeBase, '-') ?: 'certificate';
    $filename = $safeBase . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return [false, null, 'Failed to save uploaded file.'];
    }

    $relativePath = 'uploads/certificates/' . $filename;
    return [true, $relativePath, ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $certificate_ref = trim($_POST['certificate_ref'] ?? '');
    $institution_id = (int)($_POST['institution_id'] ?? 0);
    $officer_id = (int)($_POST['officer_id'] ?? 0);
    $scheduled_date = trim($_POST['scheduled_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    if (empty($certificate_ref) || !$institution_id || empty($scheduled_date)) {
        $error = 'Certificate reference, institution and scheduled date are required.';
    }
    elseif ($scheduled_date < date('Y-m-d')) {
        $error = 'Scheduled date cannot be in the past.';
    }
    elseif (!isset($_FILES['certificate_file'])) {
        $error = 'Please upload the certificate file.';
    } else {
        [$ok, $certificatePath, $uploadError] = storeCertificateUpload($_FILES['certificate_file']);
        if (!$ok) {
            $error = $uploadError;
        }
    }

    if ($error === '') {
        $taskStatus = $officer_id ? 'assigned' : 'pending';
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO tasks (certificate_ref, institution_id, scheduled_date, notes, created_by, status, certificate_path) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$certificate_ref, $institution_id, $scheduled_date, $notes ?: null, $_SESSION['user_id'], $taskStatus, $certificatePath]);
        $task_id = (int)$pdo->lastInsertId();
        if ($officer_id) {
            $assignStmt = $pdo->prepare('INSERT INTO task_assignments (task_id, officer_id) VALUES (?, ?)');
            $assignStmt->execute([$task_id, $officer_id]);
        }
        $pdo->commit();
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
    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="certificate_ref">Certificate reference *</label>
            <input type="text" id="certificate_ref" name="certificate_ref" required value="<?= htmlspecialchars($_POST['certificate_ref'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="certificate_file">Certificate file (PDF/JPG/PNG) *</label>
            <input type="file" id="certificate_file" name="certificate_file" required>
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
        <div id="officer-notice" class="alert" style="display:none;"></div>
        <div class="form-group">
            <label for="officer_id">Assign officer (optional)</label>
            <select id="officer_id" name="officer_id">
                <option value="">Select officer</option>
            </select>
        </div>
        <div class="form-group">
            <label for="scheduled_date">Scheduled date *</label>
            <input type="date" id="scheduled_date" name="scheduled_date" required 
       min="<?= date('Y-m-d') ?>"
       value="<?= htmlspecialchars($_POST['scheduled_date'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Create Task</button>
        <a href="dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<script>
(function() {
    const institutionSelect = document.getElementById('institution_id');
    const officerSelect = document.getElementById('officer_id');
    const notice = document.getElementById('officer-notice');
    const selectedOfficerId = <?= (int)$selectedOfficerId ?>;

    function resetOfficers() {
        officerSelect.innerHTML = '<option value="">Select officer</option>';
    }

    function setNotice(message) {
        if (!message) {
            notice.style.display = 'none';
            notice.textContent = '';
            return;
        }
        notice.textContent = message;
        notice.style.display = 'block';
    }

    function loadOfficers(institutionId) {
        resetOfficers();
        setNotice('');
        if (!institutionId) {
            return;
        }

        fetch('get-officers.php?institution_id=' + encodeURIComponent(institutionId), {
            headers: { 'Accept': 'application/json' }
        })
        .then(response => response.json())
        .then(data => {
            console.log(data);
            if (data.message) {
                setNotice(data.message);
            }

            (data.officers || []).forEach(officer => {
                const option = document.createElement('option');
                option.value = officer.id;
                let label = officer.full_name + ' (' + officer.username + ')';

if (officer.ai_recommended == 1) {
    label += ' AI Recommended';
}

option.textContent = label;
                const matchPosted = selectedOfficerId && Number(officer.id) === selectedOfficerId;
                const selectAiDefault = !selectedOfficerId && Number(officer.ai_recommended) === 1;
                if (matchPosted || selectAiDefault) {
                    option.selected = true;
                }
                officerSelect.appendChild(option);
            });
        })
        .catch(() => {
            setNotice('Unable to load officers right now.');
        });
    }

    institutionSelect.addEventListener('change', function() {
        loadOfficers(this.value);
    });

    if (institutionSelect.value) {
        loadOfficers(institutionSelect.value);
    }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
