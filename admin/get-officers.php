<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

$institution_id = (int)($_GET['institution_id'] ?? 0);
if (!$institution_id) {
    echo json_encode([
        'officers' => [],
        'fallback' => false,
        'message' => 'Invalid institution selected.'
    ]);
    exit;
}

$districtStmt = $pdo->prepare('SELECT district FROM institutions WHERE id = ?');
$districtStmt->execute([$institution_id]);
$district = $districtStmt->fetchColumn();

if ($district === false) {
    echo json_encode([
        'officers' => [],
        'fallback' => false,
        'message' => 'Institution not found.'
    ]);
    exit;
}

$officerStmt = $pdo->prepare("SELECT id, full_name, username FROM users WHERE role = 'officer' AND district = ? ORDER BY full_name");
$officerStmt->execute([$district]);
$officers = $officerStmt->fetchAll();

$fallback = false;
$message = '';
if (empty($officers)) {
    $officers = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'officer' ORDER BY full_name")->fetchAll();
    $fallback = true;
    $message = 'No officers found in this district, showing all available officers';
}

echo json_encode([
    'officers' => $officers,
    'fallback' => $fallback,
    'message' => $message
]);
