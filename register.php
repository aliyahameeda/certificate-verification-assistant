<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? APP_URL . '/admin/dashboard.php' : APP_URL . '/officer/dashboard.php'));
    exit;
}

$error = '';
$success = '';

$roles = [
    'admin' => 'Admin',
    'officer' => 'Verification Officer',
];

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

$districtCenters = [
    'Ernakulam' => ['lat' => 9.9312, 'lng' => 76.2673],
    'Kottayam' => ['lat' => 9.5916, 'lng' => 76.5222],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? 'officer';
    $district = trim($_POST['district'] ?? '');
    $base_latitude = trim($_POST['base_latitude'] ?? '');
    $base_longitude = trim($_POST['base_longitude'] ?? '');

    if ($username === '' || $password === '' || $confirmPassword === '' || $full_name === '' || $role === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!isset($roles[$role])) {
        $error = 'Please select a valid role.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Password and confirm password must match.';
    } elseif ($role === 'officer' && ($district === '' || !in_array($district, $districts, true))) {
        $error = 'Please select a valid district for verification officers.';
    } elseif ($role === 'officer' && ($base_latitude === '' || $base_longitude === '')) {
        $error = 'Please set base latitude and longitude for the officer.';
    } else {
        require_once __DIR__ . '/config/database.php';

        // Enforce single admin rule
        if ($role === 'admin') {
            $adminCheck = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
            $adminCount = (int)$adminCheck->fetchColumn();
            if ($adminCount > 0) {
                $error = 'Admin already exists. Only verification officers can register.';
            }
        }

        if ($error === '') {
            // Ensure username is unique
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'This username is already taken.';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, district, base_latitude, base_longitude) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $username,
                    $password_hash,
                    $full_name,
                    $role,
                    $role === 'officer' ? $district : null,
                    $role === 'officer' ? ($base_latitude !== '' ? $base_latitude : null) : null,
                    $role === 'officer' ? ($base_longitude !== '' ? $base_longitude : null) : null,
                ]);

                $success = 'Registration successful. You can now log in.';
                $_POST = [];
            }
        }
    }
}

$pageTitle = 'Register - ' . APP_NAME;
require_once __DIR__ . '/includes/header.php';
?>

<div class="card auth-card">
    <h1 class="page-title">Create account</h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <div class="form-group">
            <label for="full_name">Full name *</label>
            <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm password *</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        <div class="form-group">
            <label for="role">Role *</label>
            <select id="role" name="role" required>
                <?php foreach ($roles as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value) ?>" <?= (($_POST['role'] ?? 'officer') === $value) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" id="district-group">
            <label for="district">District *</label>
            <select id="district" name="district">
                <option value="">Select district</option>
                <?php foreach ($districts as $d): ?>
                    <option value="<?= htmlspecialchars($d) ?>" <?= (($_POST['district'] ?? '') === $d) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grid-2" id="base-location-group">
            <div class="form-group">
                <label for="base_latitude">Base latitude *</label>
                <input type="text" id="base_latitude" name="base_latitude" placeholder="e.g. 9.9312" value="<?= htmlspecialchars($_POST['base_latitude'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="base_longitude">Base longitude *</label>
                <input type="text" id="base_longitude" name="base_longitude" placeholder="e.g. 76.2673" value="<?= htmlspecialchars($_POST['base_longitude'] ?? '') ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Register</button>
    </form>
    <p class="login-hint">
        Already have an account?
        <a href="<?= APP_URL ?>/index.php" style="color: var(--primary); text-decoration: none;">Sign in</a>
    </p>
</div>

<script>
(function () {
    const roleSelect = document.getElementById('role');
    const districtSelect = document.getElementById('district');
    const baseGroup = document.getElementById('base-location-group');
    const baseLat = document.getElementById('base_latitude');
    const baseLng = document.getElementById('base_longitude');

    const centers = <?= json_encode($districtCenters) ?>;

    function updateVisibility() {
        const isOfficer = roleSelect.value === 'officer';
        baseGroup.style.display = isOfficer ? '' : 'none';
    }

    function setCenterForDistrict() {
        const d = districtSelect.value;
        if (!centers[d]) return;
        if (!baseLat.value) baseLat.value = centers[d].lat;
        if (!baseLng.value) baseLng.value = centers[d].lng;
    }

    roleSelect.addEventListener('change', updateVisibility);
    districtSelect.addEventListener('change', setCenterForDistrict);

    updateVisibility();
    setCenterForDistrict();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
