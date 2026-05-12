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

if (!defined('ORS_API_KEY') || empty(ORS_API_KEY)) {
    jsonOut([
        'ok' => false,
        'message' => 'API key missing. Define ORS_API_KEY in config.php'
    ], 500);
}

$startLat = (float)$row['base_latitude'];
$startLng = (float)$row['base_longitude'];
$endLat = (float)$row['inst_latitude'];
$endLng = (float)$row['inst_longitude'];

$url = "https://api.openrouteservice.org/v2/directions/driving-car";

$data = [
    "coordinates" => [
        [$startLng, $startLat],
        [$endLng, $endLat]
    ]
];

$options = [
    "http" => [
        "header"  => "Content-Type: application/json\r\nAuthorization: " . ORS_API_KEY . "\r\n",
        "method"  => "POST",
        "content" => json_encode($data),
    ]
];

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => "https://api.openrouteservice.org/v2/directions/driving-car",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Authorization: " . ORS_API_KEY,
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode([
        "coordinates" => [
            [(float)$row['base_longitude'], (float)$row['base_latitude']],
            [(float)$row['inst_longitude'], (float)$row['inst_latitude']]
        ]
    ])
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    jsonOut([
        'ok' => false,
        'message' => 'CURL Error: ' . curl_error($ch)
    ], 500);
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    jsonOut([
        'ok' => false,
        'message' => 'Routing API failed',
        'http_code' => $httpCode,
        'response' => $response
    ], 500);
}

$data = json_decode($response, true);

if (!isset($data['routes'][0]['summary']['distance'])) {
    jsonOut([
        'ok' => false,
        'message' => 'Invalid API response',
        'debug' => $data
    ], 500);
}

$distance_m = $data['routes'][0]['summary']['distance'];
$distanceKm = $distance_m / 1000;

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
