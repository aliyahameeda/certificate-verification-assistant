<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

$name = $_GET['name'] ?? '';
$address = $_GET['address'] ?? '';

$query = trim($name . ', ' . $address);

if (!$query) {
    echo json_encode(['ok' => false, 'message' => 'No location provided']);
    exit;
}

$url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($query);

$options = [
    "http" => [
        "header" => "User-Agent: certificate-app\r\n"
    ]
];

$context = stream_context_create($options);
$response = file_get_contents($url, false, $context);

$data = json_decode($response, true);

if (empty($data)) {
    echo json_encode(['ok' => false, 'message' => 'Location not found']);
    exit;
}

echo json_encode([
    'ok' => true,
    'lat' => $data[0]['lat'],
    'lng' => $data[0]['lon']
]);
