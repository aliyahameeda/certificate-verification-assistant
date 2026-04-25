<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireOfficer();

header('Content-Type: application/json');

function jsonOut(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function callDistanceMatrix(float $origLat, float $origLng, float $destLat, float $destLng): array {
    $key = defined('GOOGLE_MAPS_API_KEY') ? GOOGLE_MAPS_API_KEY : '';
    if (!$key || $key === 'YOUR_GOOGLE_MAPS_API_KEY') {
        return [null, 'Google Maps API key is not configured.'];
    }

    $orig = $origLat . ',' . $origLng;
    $dest = $destLat . ',' . $destLng;
    $url = 'https://maps.googleapis.com/maps/api/distancematrix/json'
        . '?origins=' . urlencode($orig)
        . '&destinations=' . urlencode($dest)
        . '&mode=driving'
        . '&units=metric'
        . '&key=' . urlencode($key);

    $body = null;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
    } else {
        $body = @file_get_contents($url);
    }

    if (!$body) {
        return [null, 'Unable to contact Distance Matrix service.'];
    }

    $json = json_decode($body, true);
    if (!is_array($json) || ($json['status'] ?? '') !== 'OK') {
        $status = $json['status'] ?? 'UNKNOWN';
        return [null, 'Distance Matrix failed (' . $status . ').'];
    }

    $element = $json['rows'][0]['elements'][0] ?? null;
    if (!is_array($element) || ($element['status'] ?? '') !== 'OK') {
        $status = is_array($element) ? ($element['status'] ?? 'UNKNOWN') : 'UNKNOWN';
        return [null, 'No route found (' . $status . ').'];
    }

    $meters = $element['distance']['value'] ?? null;
    if (!is_numeric($meters)) {
        return [null, 'Distance Matrix returned invalid distance.'];
    }

    $km = ((float)$meters) / 1000.0;
    return [$km, ''];
}

$task_id = (int)($_POST['task_id'] ?? $_GET['task_id'] ?? 0);
if (!$task_id) {
    jsonOut(['ok' => false, 'message' => 'Invalid task.'], 400);
}

$officer_id = (int)$_SESSION['user_id'];

// Get officer base + institution coords + certificate info
$stmt = $pdo->prepare("
    SELECT
        u.base_latitude, u.base_longitude,
        t.id AS task_id, t.certificate_ref, t.status, t.certificate_path,
        i.name AS institution_name, i.latitude AS inst_latitude, i.longitude AS inst_longitude
    FROM task_assignments ta
    JOIN tasks t ON t.id = ta.task_id
    JOIN institutions i ON i.id = t.institution_id
    JOIN users u ON u.id = ta.officer_id
    WHERE ta.officer_id = ? AND t.id = ?
    LIMIT 1
");
$stmt->execute([$officer_id, $task_id]);
$row = $stmt->fetch();
if (!$row) {
    jsonOut(['ok' => false, 'message' => 'Task not found or not assigned to you.'], 404);
}

if ($row['base_latitude'] === null || $row['base_longitude'] === null) {
    jsonOut(['ok' => false, 'message' => 'Your base location is not set. Contact admin.'], 400);
}
if ($row['inst_latitude'] === null || $row['inst_longitude'] === null) {
    jsonOut(['ok' => false, 'message' => 'Institution coordinates are missing.'], 400);
}

$origLat = (float)$row['base_latitude'];
$origLng = (float)$row['base_longitude'];
$destLat = (float)$row['inst_latitude'];
$destLng = (float)$row['inst_longitude'];

[$distanceKm, $err] = callDistanceMatrix($origLat, $origLng, $destLat, $destLng);
if ($err) {
    jsonOut(['ok' => false, 'message' => $err], 400);
}

// Requirement formulas
$petrolUsed = $distanceKm / 15.0;
$cost = $petrolUsed * 100.0;

// Store travel log
$ins = $pdo->prepare('INSERT INTO travel_logs (task_id, officer_id, distance_km, petrol_used, cost, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
$ins->execute([
    $task_id,
    $officer_id,
    round($distanceKm, 2),
    round($petrolUsed, 2),
    round($cost, 2),
]);

jsonOut([
    'ok' => true,
    'task_id' => (int)$task_id,
    'distance_km' => round($distanceKm, 2),
    'petrol_used' => round($petrolUsed, 2),
    'cost' => round($cost, 2),
]);
