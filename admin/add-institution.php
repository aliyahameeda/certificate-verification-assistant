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
    $latitudeIn = trim($_POST['latitude'] ?? '');
    $longitudeIn = trim($_POST['longitude'] ?? '');

    if (empty($name) || empty($address) || empty($district)) {
        $error = 'Institution name, address and district are required.';
    } elseif (!in_array($district, $districts, true)) {
        $error = 'Please select a valid district.';
    } else {
        $latitude = ($latitudeIn !== '' && is_numeric($latitudeIn)) ? (float)$latitudeIn : null;
        $longitude = ($longitudeIn !== '' && is_numeric($longitudeIn)) ? (float)$longitudeIn : null;

        if ($latitude === null || $longitude === null) {
            $error = 'Please fetch or enter valid latitude and longitude.';
        } else {
        $stmt = $pdo->prepare('INSERT INTO institutions (name, address, district, latitude, longitude) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $address, $district, $latitude, $longitude]);
        $success = 'Institution added successfully.';
        $_POST = [];
        }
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
            <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
                <input type="text" name="name" id="institution_name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" style="flex:1; min-width:220px;">
                <button type="button" class="btn btn-outline" onclick="getCoords()">Get Coordinates</button>
            </div>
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

        <div class="form-group">
            <label for="latitude">Latitude</label>
            <input type="text" name="latitude" id="latitude" placeholder="Latitude" value="<?= htmlspecialchars($_POST['latitude'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="longitude">Longitude</label>
            <input type="text" name="longitude" id="longitude" placeholder="Longitude" value="<?= htmlspecialchars($_POST['longitude'] ?? '') ?>">
        </div>

        <button type="submit" class="btn btn-primary">Save Institution</button>
        <a href="dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<script>
function getCoords() {
    let name = document.getElementById("institution_name").value;
    let address = document.getElementById("address").value;

    if (!address) {
        alert("Enter address first");
        return;
    }

    fetch('get-coordinates.php?name=' + encodeURIComponent(name) + '&address=' + encodeURIComponent(address))
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                document.getElementById('latitude').value = data.lat;
                document.getElementById('longitude').value = data.lng;
            } else {
                alert(data.message);
            }
        })
        .catch(() => alert("Failed to fetch coordinates"));
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
