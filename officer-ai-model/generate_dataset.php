<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * ORS distance (KM)
 */
function getORSDistance(array $coordinates) {
    $url = "https://api.openrouteservice.org/v2/directions/driving-car";

    $data = [
        "coordinates" => $coordinates
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: " . ORS_API_KEY,
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    curl_close($ch);

    if (!$response) return 0;

    $result = json_decode($response, true);

    if (!isset($result['routes'][0]['summary']['distance'])) return 0;

    return $result['routes'][0]['summary']['distance'] / 1000;
}

/**
 * Haversine fallback
 */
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

/**
 * CREATE CSV
 */
$output = fopen(__DIR__ . '/dataset.csv', 'w');
fputcsv($output, ['officer_id','pending_tasks','completed_tasks','avg_distance','recommended']);

/**
 * GET OFFICERS (PDO)
 */
$stmt = $pdo->query("
    SELECT id, base_latitude, base_longitude
    FROM users
    WHERE role = 'officer'
    AND base_latitude IS NOT NULL
    AND base_longitude IS NOT NULL
");

$officers = $stmt->fetchAll();

foreach ($officers as $officer) {

    $officer_id = $officer['id'];
    $base_lat = (float)$officer['base_latitude'];
    $base_lng = (float)$officer['base_longitude'];

    /**
     * GET TASKS
     */
    $stmtTasks = $pdo->prepare("
        SELECT t.status, i.latitude, i.longitude
        FROM task_assignments ta
        JOIN tasks t ON t.id = ta.task_id
        JOIN institutions i ON i.id = t.institution_id
        WHERE ta.officer_id = ?
    ");

    $stmtTasks->execute([$officer_id]);
    $tasks = $stmtTasks->fetchAll();

    if (empty($tasks)) continue;

    $pending = 0;
    $completed = 0;
    $coordinates = [];
    $taskPoints = [];

    foreach ($tasks as $row) {

        if ($row['status'] === 'assigned') $pending++;
        if ($row['status'] === 'completed') $completed++;

        if (!empty($row['latitude']) && !empty($row['longitude'])) {

            // ORS format → [lng, lat]
            $coordinates[] = [
                (float)$row['longitude'],
                (float)$row['latitude']
            ];

            // fallback format → [lat, lng]
            $taskPoints[] = [
                (float)$row['latitude'],
                (float)$row['longitude']
            ];
        }
    }

    if (empty($taskPoints)) continue;

    // add officer base as first point
    array_unshift($coordinates, [(float)$base_lng, (float)$base_lat]);

    /**
     * TRY ORS
     */
    $totalDistance = getORSDistance($coordinates);

    /**
     * FALLBACK if ORS fails
     */
    if ($totalDistance == 0) {

        $totalDistance = 0;
        $prevLat = $base_lat;
        $prevLng = $base_lng;

        foreach ($taskPoints as $point) {
            $totalDistance += distance($prevLat, $prevLng, $point[0], $point[1]);
            $prevLat = $point[0];
            $prevLng = $point[1];
        }
    }

    $totalTasks = count($taskPoints);
    if ($totalTasks == 0) continue;

    $avg_distance = $totalDistance / $totalTasks;

    /**
     * LABEL
     */
    $score = ($completed * 3) - ($pending * 5) - ($avg_distance * 0.2);
$recommended = ($score > 8) ? 1 : 0;

    fputcsv($output, [
        $officer_id,
        $pending,
        $completed,
        round($avg_distance, 2),
        $recommended
    ]);
}

fclose($output);

echo "✅ dataset.csv generated successfully\n";