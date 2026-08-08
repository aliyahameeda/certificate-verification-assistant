<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireApplicant();

$pageTitle = 'Submit Certificate - ' . APP_NAME;
$error = '';
$success = '';

// Same district list used in admin/add-institution.php, kept identical so
// institutions added here match the format admin adds them in.
$districts = [
    'Thiruvananthapuram', 'Kollam', 'Pathanamthitta', 'Alappuzha', 'Kottayam',
    'Idukki', 'Ernakulam', 'Thrissur', 'Palakkad', 'Malappuram',
    'Kozhikode', 'Wayanad', 'Kannur', 'Kasaragod',
];

$institutions = $pdo->query('SELECT id, name, address, district FROM institutions ORDER BY name')->fetchAll();

/**
 * Geocode a name/address into [lat, lng] using the same Nominatim lookup
 * strategy as admin/get-coordinates.php, so newly added institutions get
 * coordinates in exactly the same way admin-added ones do.
 */
function geocodeInstitution(string $name, string $address): ?array {
    $options = ["http" => ["header" => "User-Agent: certificate-app\r\n"]];
    $context = stream_context_create($options);

    $queries = [];
    if ($name !== '' && $address !== '') $queries[] = $name . ", " . $address;
    if ($address !== '') $queries[] = $address;
    if ($name !== '') $queries[] = $name;

    foreach ($queries as $q) {
        $url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" . urlencode($q);
        $response = @file_get_contents($url, false, $context);
        $data = ($response !== false) ? json_decode($response, true) : [];
        if (!empty($data)) {
            return [(float)$data[0]['lat'], (float)$data[0]['lon']];
        }
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicant_name = trim($_POST['applicant_name'] ?? '');
    $institution_choice = trim($_POST['institution_id'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $isNewInstitution = ($institution_choice === 'other');
    $institution_id = $isNewInstitution ? 0 : (int)$institution_choice;

    $new_institution_name = trim($_POST['new_institution_name'] ?? '');
    $new_institution_address = trim($_POST['new_institution_address'] ?? '');
    $new_institution_district = trim($_POST['new_institution_district'] ?? '');

    $certificate_type = trim($_POST['certificate_type'] ?? '');

    if ($applicant_name === '' || $certificate_type === ''
        || (!$isNewInstitution && !$institution_id)) {
        $error = 'Please fill in all required fields.';
    } elseif ($isNewInstitution && ($new_institution_name === '' || $new_institution_address === '' || $new_institution_district === '')) {
        $error = 'Please enter the new institution\'s name, address and district.';
    } elseif ($isNewInstitution && !in_array($new_institution_district, $districts, true)) {
        $error = 'Please select a valid district for the new institution.';
    } elseif (!isset($_FILES['certificate_file']) || $_FILES['certificate_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload your certificate file.';
    } elseif ($isNewInstitution && ($coords = geocodeInstitution($new_institution_name, $new_institution_address)) === null) {
        $error = 'Could not locate that institution on the map. Please refine the name/address (e.g. add city or landmark) and try again.';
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

                // If applicant picked "Other", add the institution first, in the
                // exact same format/columns admin/add-institution.php uses,
                // so it behaves identically for task assignment & distance calc.
                if ($isNewInstitution) {
                    [$lat, $lng] = $coords;
                    $instStmt = $pdo->prepare('INSERT INTO institutions (name, address, district, latitude, longitude) VALUES (?, ?, ?, ?, ?)');
                    $instStmt->execute([$new_institution_name, $new_institution_address, $new_institution_district, $lat, $lng]);
                    $institution_id = (int)$pdo->lastInsertId();
                }

                $relativePath = 'applicant/uploads/' . $filename;
                $stmt = $pdo->prepare('INSERT INTO certificate_submissions 
                (applicant_id, applicant_name, certificate_type, institution_id, file_path, notes) 
                VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $_SESSION['user_id'],
                $applicant_name,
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
        <option value="Good Standing Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Good Standing Certificate') ? 'selected' : '' ?>>Good Standing Certificate</option>
        <option value="Medical Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Medical Certificate') ? 'selected' : '' ?>>Medical Certificate</option>
        <option value="Police Clearance Certificate" <?= (($_POST['certificate_type'] ?? '') === 'Police Clearance Certificate') ? 'selected' : '' ?>>Police Clearance Certificate</option>
        <option value="Other" <?= (($_POST['certificate_type'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
    </select>
</div>
        <div class="form-group">
        <label for="institution_id">🏛️ Issuing institution *</label>
            <select id="institution_id" name="institution_id" required onchange="toggleNewInstitutionFields(this.value)">
                <option value="">Select institution</option>
                <?php foreach ($institutions as $i): ?>
                    <option value="<?= (int)$i['id'] ?>"
                        <?= ((($_POST['institution_id'] ?? '') !== 'other') && (int)($_POST['institution_id'] ?? 0) === (int)$i['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($i['name']) ?> — <?= htmlspecialchars($i['district']) ?>
                    </option>
                <?php endforeach; ?>
                <option value="other" <?= (($_POST['institution_id'] ?? '') === 'other') ? 'selected' : '' ?>>
                    ➕ My institution is not listed
                </option>
            </select>
        </div>

        <div id="new-institution-box" style="display:<?= (($_POST['institution_id'] ?? '') === 'other') ? 'block' : 'none' ?>; background:rgba(59,130,246,0.06); border:1px solid rgba(59,130,246,0.2); border-radius:12px; padding:1rem 1.25rem; margin:0 0 1.25rem;">
            <div style="font-weight:600; margin-bottom:0.75rem;">🏛️ New institution details</div>
            <div style="color:var(--text-muted); font-size:0.85rem; margin-bottom:0.75rem;">
                Enter this exactly as you would expect it listed (full official name and full address) — it will be added to the institution list in the same format admin uses, and its location will be looked up automatically.
            </div>
            <div class="form-group">
                <label for="new_institution_name">Institution name</label>
                <input type="text" id="new_institution_name" name="new_institution_name"
                    placeholder="e.g. St. Xavier's College"
                    value="<?= htmlspecialchars($_POST['new_institution_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="new_institution_address">Address / Location</label>
                <textarea id="new_institution_address" name="new_institution_address" rows="2"
                    placeholder="e.g. MG Road, Ernakulam, Kerala"><?= htmlspecialchars($_POST['new_institution_address'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label for="new_institution_district">District</label>
                <select id="new_institution_district" name="new_institution_district">
                    <option value="">Select district</option>
                    <?php foreach ($districts as $d): ?>
                        <option value="<?= htmlspecialchars($d) ?>" <?= (($_POST['new_institution_district'] ?? '') === $d) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <script>
        function toggleNewInstitutionFields(value) {
            var box = document.getElementById('new-institution-box');
            var name = document.getElementById('new_institution_name');
            var address = document.getElementById('new_institution_address');
            var district = document.getElementById('new_institution_district');
            var showBox = (value === 'other');
            box.style.display = showBox ? 'block' : 'none';
            name.required = showBox;
            address.required = showBox;
            district.required = showBox;
        }
        toggleNewInstitutionFields(document.getElementById('institution_id').value);
        </script>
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