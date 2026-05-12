<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireOfficer();

$user_id = (int)($_SESSION['user_id'] ?? 0);
$success = '';
$error = '';

$stmt = $pdo->prepare('SELECT base_latitude, base_longitude FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user_id]);
$me = $stmt->fetch() ?: ['base_latitude' => null, 'base_longitude' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $latIn = trim($_POST['base_latitude'] ?? '');
    $lngIn = trim($_POST['base_longitude'] ?? '');

    if ($latIn === '' || $lngIn === '' || !is_numeric($latIn) || !is_numeric($lngIn)) {
        $error = 'Please provide valid latitude and longitude.';
    } else {
        $lat = (float)$latIn;
        $lng = (float)$lngIn;

        $stmt = $pdo->prepare("UPDATE users SET base_latitude = ?, base_longitude = ? WHERE id = ?");
        $stmt->execute([$lat, $lng, $user_id]);

        $success = "Base location saved successfully!";
        $me['base_latitude'] = $lat;
        $me['base_longitude'] = $lng;
    }
}

$pageTitle = 'Set Base Location - ' . APP_NAME;
$hideHomeLink = true;
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Set Your Base Location</h1>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="card">
    <div class="form-group">
        <label for="address">Base location (city/place)</label>
        <div style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
            <input type="text" id="address" placeholder="Enter your city (e.g., Bangalore, India)" style="flex:1; min-width:240px;">
            <button type="button" class="btn btn-outline" onclick="getCoords()">Get Coordinates</button>
        </div>
        <div class="text-muted" style="margin-top:0.35rem; font-size:0.85rem;">
            Tip: include state/country for better accuracy.
        </div>
    </div>

    <form method="POST">
        <div class="form-group">
            <label for="latitude">Latitude</label>
            <input type="text" name="base_latitude" id="latitude" placeholder="Latitude" required value="<?= htmlspecialchars((string)($me['base_latitude'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="longitude">Longitude</label>
            <input type="text" name="base_longitude" id="longitude" placeholder="Longitude" required value="<?= htmlspecialchars((string)($me['base_longitude'] ?? '')) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Save Location</button>
        <a href="<?= APP_URL ?>/officer/dashboard.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);margin-left:0.5rem;">Back to Dashboard</a>
    </form>
</div>

<script>
function getCoords() {
    const address = document.getElementById('address').value;

    if (!address) {
        alert("Enter address first");
        return;
    }

    fetch('get-coordinates.php?name=' + encodeURIComponent('') + '&address=' + encodeURIComponent(address))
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

