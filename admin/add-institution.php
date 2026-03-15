<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Add Institution - ' . APP_NAME;
$error = '';
$success = '';

$districts = [
    'Thiruvananthapuram',
    'Kollam',
    'Pathanamthitta',
    'Alappuzha',
    'Kottayam',
    'Idukki',
    'Ernakulam',
    'Thrissur',
    'Palakkad',
    'Malappuram',
    'Kozhikode',
    'Wayanad',
    'Kannur',
    'Kasaragod',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $latitude = trim($_POST['latitude'] ?? '') ?: null;
    $longitude = trim($_POST['longitude'] ?? '') ?: null;
    if (empty($name) || empty($address) || empty($district)) {
        $error = 'Institution name, address and district are required.';
    } elseif (!in_array($district, $districts, true)) {
        $error = 'Please select a valid district.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO institutions (name, address, district, latitude, longitude) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $address, $district, $latitude, $longitude]);
        $success = 'Institution added successfully.';
        $_POST = [];
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Add Institution</h1>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
    <form method="post">
        <div class="form-group">
            <label for="name">Institution name *</label>
            <input type="text" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="address">Address / Location *</label>
            <textarea id="address" name="address" rows="2" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label for="district">District *</label>
            <select id="district" name="district" required>
                <option value="">Select district</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?= htmlspecialchars($d) ?>" <?= (($_POST['district'] ?? '') === $d) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label for="latitude">Latitude (optional)</label>
                <input type="text" id="latitude" name="latitude" placeholder="e.g. 6.5244" value="<?= htmlspecialchars($_POST['latitude'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="longitude">Longitude (optional)</label>
                <input type="text" id="longitude" name="longitude" placeholder="e.g. 3.3792" value="<?= htmlspecialchars($_POST['longitude'] ?? '') ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Save Institution</button>
        <a href="dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
