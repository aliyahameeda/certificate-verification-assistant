<?php
require_once __DIR__ . '/../config/database.php';

// FUNCTION: distance
function distance($lat1, $lon1, $lat2, $lon2) {
    if (!$lat1 || !$lon1 || !$lat2 || !$lon2) return 0;

    $earth_radius = 6371;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);

    $c = 2 * atan2(sqrt($a), sqrt(1-$a));

    return $earth_radius * $c;
}

// GET OFFICERS
$officers = $pdo->query("
    SELECT id, base_latitude, base_longitude 
    FROM users 
    WHERE role = 'officer'
")->fetchAll();

$bestOfficer = null;

foreach ($officers as $officer) {

    $id = (int)$officer['id'];
    $olat = $officer['base_latitude'];
    $olon = $officer['base_longitude'];

    // pending
    $pending = $pdo->query("
        SELECT COUNT(*) 
        FROM task_assignments ta
        JOIN tasks t ON t.id = ta.task_id
        WHERE ta.officer_id = $id 
        AND t.status = 'assigned'
    ")->fetchColumn();

    // completed
    $completed = $pdo->query("
        SELECT COUNT(*) 
        FROM task_assignments ta
        JOIN tasks t ON t.id = ta.task_id
        WHERE ta.officer_id = $id 
        AND t.status = 'verified'
    ")->fetchColumn();

    $total = $pending + $completed;
    $completion = $total > 0 ? ($completed / $total) * 100 : 0;

    // avg distance
    $rows = $pdo->query("
        SELECT i.latitude, i.longitude
        FROM task_assignments ta
        JOIN tasks t ON t.id = ta.task_id
        JOIN institutions i ON i.id = t.institution_id
        WHERE ta.officer_id = $id
    ")->fetchAll();

    $sum = 0;
    $count = 0;

    foreach ($rows as $r) {
        $d = distance($olat, $olon, $r['latitude'], $r['longitude']);
        if ($d > 0) {
            $sum += $d;
            $count++;
        }
    }

    $avg_distance = $count > 0 ? $sum / $count : 0;

    // 🔥 CALL PYTHON MODEL
    $cmd = "python C:\\Users\\hp\\Desktop\\officer-ai-model\\predict.py $pending $avg_distance $completion";
    $output = shell_exec($cmd);

    $score = (100 - $pending * 10) + ($completion * 0.7) - ($avg_distance * 0.3);

    // store best
    if (!isset($bestScore) || $score > $bestScore) {
        $bestScore = $score;
        $bestOfficer = $id;
    }
}

echo json_encode([
    "best_officer_id" => $bestOfficer
]);