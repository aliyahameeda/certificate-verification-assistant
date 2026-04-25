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

function geocodeAddress(string $address): array {
    $key = defined('GOOGLE_MAPS_API_KEY') ? GOOGLE_MAPS_API_KEY : '';
    if (!$key || $key === 'YOUR_GOOGLE_MAPS_API_KEY') {
        return [null, null, 'Google Maps API key is not configured.'];
    }

    $url = 'https://maps.googleapis.com/maps/api/geocode/json?address=' . urlencode($address) . '&key=' . urlencode($key);

    $body = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
    } else {
        $body = @file_get_contents($url);
    }

    if (!$body) {
        return [null, null, 'Unable to contact Geocoding service.'];
    }

    $json = json_decode($body, true);
    if (!is_array($json) || ($json['status'] ?? '') !== 'OK') {
        $status = $json['status'] ?? 'UNKNOWN';
        return [null, null, 'Geocoding failed (' . $status . ').'];
    }

    $loc = $json['results'][0]['geometry']['location'] ?? null;
    if (!is_array($loc) || !isset($loc['lat'], $loc['lng'])) {
        return [null, null, 'Geocoding returned no coordinates.'];
    }

    return [(float)$loc['lat'], (float)$loc['lng'], ''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $district = trim($_POST['district'] ?? '');
    if (empty($name) || empty($address) || empty($district)) {
        $error = 'Institution name, address and district are required.';
    } elseif (!in_array($district, $districts, true)) {
        $error = 'Please select a valid district.';
    } else {
        [$latitude, $longitude, $geoError] = geocodeAddress($address . ', ' . $district);
        if ($geoError) {
            $error = $geoError;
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
        <div class="alert alert-info">
            Latitude/Longitude will be auto-detected from the address using Google Maps Geocoding.
        </div>
        <button type="submit" class="btn btn-primary">Save Institution</button>
        <a href="dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
