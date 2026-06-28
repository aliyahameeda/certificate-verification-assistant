<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireApplicant();

$pageTitle = 'Submit Certificate - ' . APP_NAME;
$error = '';
$success = '';

$institutions = $pdo->query('SELECT id, name, address, district FROM institutions ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicant_name = trim($_POST['applicant_name'] ?? '');
    $certificate_ref = trim($_POST['certificate_ref'] ?? '');
    $institution_id = (int)($_POST['institution_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    $certificate_type = trim($_POST['certificate_type'] ?? '');
    if ($applicant_name === '' || $certificate_ref === '' || $certificate_type === '' || !$institution_id) {
        $error = 'Please fill in all required fields.';
    } elseif (!isset($_FILES['certificate_file']) || $_FILES['certificate_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload your certificate file.';
    } else {
        $file = $_FILES['certificate_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];

        if (!in_array($ext, $allowed)) {
            $error = 'Only PDF, JPG, PNG files are allowed.';
        } elseif ($file['size'] > 10 * 1024 * 1024) {
            $error = 'File size must be under 10MB.';
        } else {
            $uploadDir = __DIR__ . '/uploads/';
            $filename = 'cert-' . $_SESSION['user_id'] . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetPath = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $relativePath = 'applicant/uploads/' . $filename;
                $stmt = $pdo->prepare('INSERT INTO certificate_submissions 
                (applicant_id, applicant_name, certificate_ref, certificate_type, institution_id, file_path, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $_SESSION['user_id'],
                $applicant_name,
                $certificate_ref,
                $certificate_type,
                $institution_id,
                $relativePath,
                $notes ?: null
            ]);
                $success = 'Certificate submitted successfully. You can track the status from your dashboard.';
            } else {
                $error = 'Failed to upload file. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Submit Certificate for Verification</h1>



<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div style="background:rgba(249,115,22,0.06); border:1px solid rgba(249,115,22,0.2); border-radius:12px; padding:1rem 1.25rem; margin-bottom:1.5rem; display:flex; gap:0.75rem; align-items:flex-start;">
    <span style="font-size:1.5rem;">📋</span>
    <div>
        <div style="font-weight:600; margin-bottom:0.25rem;">Before you submit</div>
        <div style="color:var(--text-muted); font-size:0.9rem;">Make sure your certificate is clear and readable. Accepted formats: PDF, JPG, PNG (max 10MB). Your application will be reviewed by our admin and assigned to a verification officer.</div>
    </div>
</div>

<div class="card">
    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
        <label for="applicant_name">👤 Your full name *</label>
            <input type="text" id="applicant_name" name="applicant_name" required
                value="<?= htmlspecialchars($_POST['applicant_name'] ?? $current['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
        <label for="certificate_type">🏷️ Certificate type *</label>
    <select id="certificate_type" name="certificate_type" required>
        <option value="">Select certificate type</option>
        <option value="Employment Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Employment Certificate') ? 'selected' : '' ?>>Employment Certificate</option>
        <option value="Education Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Education Certificate') ? 'selected' : '' ?>>Education Certificate</option>
        <option value="Experience Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Experience Certificate') ? 'selected' : '' ?>>Experience Certificate</option>
        <option value="Good Standing Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Good Standing Certificate') ? 'selected' : '' ?>>Good Standing Certificate</option>
        <option value="Medical Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Medical Certificate') ? 'selected' : '' ?>>Medical Certificate</option>
        <option value="Police Clearance Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Police Clearance Certificate') ? 'selected' : '' ?>>Police Clearance Certificate</option>
        <option value="Other" <?= (($_POST['certificate_type'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
    </select>
</div>
<div class="form-group">
<label for="certificate_ref">🔢 Certificate reference number *</label>
    <input type="text" id="certificate_ref" name="certificate_ref" required
        placeholder="e.g. CERT-2024-001"
        value="<?= htmlspecialchars($_POST['certificate_ref'] ?? '') ?>">
</div>
        <div class="form-group">
        <label for="institution_id">🏛️ Issuing institution *</label>
            <select id="institution_id" name="institution_id" required>
                <option value="">Select institution</option>
                <?php foreach ($institutions as $i): ?>
                    <option value="<?= (int)$i['id'] ?>"
                        <?= ((int)($_POST['institution_id'] ?? 0) === (int)$i['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($i['name']) ?> — <?= htmlspecialchars($i['district']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
        <label for="certificate_file">📎 Upload certificate (PDF/JPG/PNG, max 10MB) *</label>
            <input type="file" id="certificate_file" name="certificate_file" required accept=".pdf,.jpg,.jpeg,.png">
        </div>
        <div class="form-group">
        <label for="notes">📝 Additional notes</label>
            <textarea id="notes" name="notes" rows="3"
                placeholder="Any additional information..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>
        <div style="margin-top:1.5rem; padding-top:1.5rem; border-top:1px solid var(--border);">
    <button type="submit" class="btn btn-primary" style="padding:0.75rem 2rem; font-size:1rem;">
        Submit for Verification →
    </button>
    <a href="dashboard.php" class="btn btn-outline"
        style="color:var(--primary);border-color:var(--primary);margin-left:0.75rem;">
        Cancel
    </a>
    <p style="margin-top:0.75rem; color:var(--text-muted); font-size:0.85rem;">
        🔒 Your certificate will be handled securely and only shared with the assigned verification officer.
    </p>
</div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>