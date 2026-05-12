<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$name = trim((string)($_GET['name'] ?? ''));
$address = trim((string)($_GET['address'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));

$query = '';
if ($name !== '' && $address !== '') {
    $query = $name . ", " . $address;
} elseif ($name !== '') {
    $query = $name;
} elseif ($address !== '') {
    $query = $address;
} elseif ($q !== '') {
    $query = $q;
}

if (!$query) {
    echo json_encode(['ok' => false, 'message' => 'No location provided']);
    exit;
}

$options = [
    "http" => [
        "header" => "User-Agent: certificate-app\r\n"
    ]
];

$context = stream_context_create($options);

// 1️⃣ Try full query
$url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" . urlencode($query);
$response = file_get_contents($url, false, $context);
$data = ($response !== false) ? json_decode($response, true) : [];

// 2️⃣ If failed → try address only
if (empty($data) && $address !== '') {
    $url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" . urlencode($address);
    $response = file_get_contents($url, false, $context);
    $data = ($response !== false) ? json_decode($response, true) : [];
}

// 3️⃣ If still failed → try name only
if (empty($data) && $name !== '') {
    $url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" . urlencode($name);
    $response = file_get_contents($url, false, $context);
    $data = ($response !== false) ? json_decode($response, true) : [];
}

// Final check
if (empty($data)) {
    echo json_encode(['ok' => false, 'message' => 'Location not found']);
    exit;
}

echo json_encode([
    'ok' => true,
    'lat' => $data[0]['lat'],
    'lng' => $data[0]['lon']
]);
