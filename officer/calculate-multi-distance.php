<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireOfficer();

header('Content-Type: application/json');

function distance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);

    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earthRadius * $c;
}

function jsonOut(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (!defined('ORS_API_KEY') || empty(ORS_API_KEY)) {
    jsonOut([
        'ok' => false,
        'message' => 'API key missing. Define ORS_API_KEY in config.php'
    ], 500);
}

$officer_id = (int)($_SESSION['user_id'] ?? 0);
$scheduled_date = trim((string)($_POST['scheduled_date'] ?? $_GET['scheduled_date'] ?? ''));

if (!$officer_id) {
    jsonOut(['ok' => false, 'message' => 'Unauthorized'], 401);
}
if ($scheduled_date === '') {
    jsonOut(['ok' => false, 'message' => 'Scheduled date required'], 400);
}

// Officer base coords
$stmtBase = $pdo->prepare('SELECT base_latitude, base_longitude FROM users WHERE id = ? LIMIT 1');
$stmtBase->execute([$officer_id]);
$baseRow = $stmtBase->fetch();
if (!$baseRow) {
    jsonOut(['ok' => false, 'message' => 'Officer not found'], 404);
}
if ($baseRow['base_latitude'] === null || $baseRow['base_longitude'] === null) {
    jsonOut(['ok' => false, 'message' => 'Your base location is not set.'], 400);
}

$baseLat = (float)$baseRow['base_latitude'];
$baseLng = (float)$baseRow['base_longitude'];

// Institutions for that date (assigned tasks)
$stmt = $pdo->prepare("
    SELECT
    MIN(t.id) AS task_id,
    i.id AS institution_id,
    i.name AS institution_name,
    i.latitude AS inst_latitude,
    i.longitude AS inst_longitude
    FROM task_assignments ta
    JOIN tasks t ON t.id = ta.task_id
    JOIN institutions i ON i.id = t.institution_id
    WHERE ta.officer_id = ?
AND t.scheduled_date = ?
GROUP BY i.id
 
");
$stmt->execute([$officer_id, $scheduled_date]);
$rows = $stmt->fetchAll();

$optimized = [];

$currentLat = $baseLat;
$currentLng = $baseLng;

$remaining = $rows;

while (!empty($remaining)) {
    $nearestIndex = 0;
    $nearestDist = PHP_FLOAT_MAX;

    foreach ($remaining as $index => $r) {
        $dist = distance(
            $currentLat, $currentLng,
            (float)$r['inst_latitude'],
            (float)$r['inst_longitude']
        );

        if ($dist < $nearestDist) {
            $nearestDist = $dist;
            $nearestIndex = $index;
        }
    }

    $optimized[] = $remaining[$nearestIndex];

    $currentLat = (float)$remaining[$nearestIndex]['inst_latitude'];
    $currentLng = (float)$remaining[$nearestIndex]['inst_longitude'];

    unset($remaining[$nearestIndex]);
    $remaining = array_values($remaining);
}

if (empty($rows)) {
    jsonOut(['ok' => false, 'message' => 'No tasks for selected date'], 404);
}

foreach ($optimized as $r) {
    if ($r['inst_latitude'] === null || $r['inst_longitude'] === null) {
        jsonOut(['ok' => false, 'message' => 'Institution coordinates are missing for one or more tasks.'], 400);
    }
}

// ORS Optimization payload: 1 vehicle, N jobs

$coords = [];
$labels = [];
$routeOrderTaskIds = [];
$routeOrder = [];

// start from base
$coords[] = [$baseLng, $baseLat];
$labels[] = 'Officer Base';

// optimized route
foreach ($optimized as $r) {
    $coords[] = [
        (float)$r['inst_longitude'],
        (float)$r['inst_latitude']
    ];
    $labels[] = (string)$r['institution_name'];
    $routeOrderTaskIds[] = (int)$r['task_id'];
    $routeOrder[] = (string)$r['institution_name'];
}

// return to base (optional but recommended)
$coords[] = [$baseLng, $baseLat];
$labels[] = 'Officer Base';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://api.openrouteservice.org/v2/directions/driving-car',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: ' . ORS_API_KEY,
        'Content-Type: application/json'
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'coordinates' => $coords
    ]),
]);

$response = curl_exec($ch);
if (curl_errno($ch)) {
    jsonOut(['ok' => false, 'message' => 'Routing API failed'], 500);
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode < 200 || $httpCode >= 300) {
    if ($httpCode === 429) {
        jsonOut(['ok' => false, 'message' => 'Route calculation limit reached. Please try again in a minute.'], 429);
    }
    jsonOut(['ok' => false, 'message' => 'Routing API error (HTTP ' . $httpCode . '). Please try again.'], 500);
}

$data = json_decode($response, true);
if (!is_array($data)) {
    jsonOut(['ok' => false, 'message' => 'Invalid API response', 'response' => $response], 500);
}

$orsSegments = $data['routes'][0]['segments'] ?? null;
if (!is_array($orsSegments) || empty($orsSegments)) {
    jsonOut([
        'ok' => false,
        'message' => 'Invalid API response (segments missing)',
        'debug' => $data
    ], 500);
}

// Each ORS segment corresponds to one leg between consecutive input coordinates.
$segments = [];
$sumMeters = 0.0;

for ($i = 0; $i < count($orsSegments); $i++) {
    $segDistM = $orsSegments[$i]['distance'] ?? null;
    if ($segDistM === null) {
        jsonOut([
            'ok' => false,
            'message' => 'Invalid API response (segment distance missing)',
            'debug' => $data
        ], 500);
    }

    $segKm = ((float)$segDistM) / 1000.0;
    $petrol = $segKm / 15.0;
    $cost = $petrol * 100.0;

    $segments[] = [
        'from' => $labels[$i] ?? 'From',
        'to' => $labels[$i + 1] ?? 'To',
        'distance_km' => round($segKm, 2),
        'petrol' => round($petrol, 2),
        'cost' => round($cost, 2),
    ];

    $sumMeters += (float)$segDistM;
}

// Make totals consistent with segments (sum(segments) == total)
$distanceKm = $sumMeters / 1000.0;
$petrolTotal = $distanceKm / 15.0;
$costTotal = $petrolTotal * 100.0;

jsonOut([
    'ok' => true,
    'distance_km' => round($distanceKm, 2),
    'petrol' => round($petrolTotal, 2),
    'cost' => round($costTotal, 2),
    'segments' => $segments,
    'route_order' => $routeOrder,
    'route_order_task_ids' => $routeOrderTaskIds,
]);

