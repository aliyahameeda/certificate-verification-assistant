<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// Safety: only run from localhost
if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1') {
    die("Access denied.");
}

echo "<pre>";

// Get all tasks that have no travel_log entry yet
$stmt = $pdo->query("
    SELECT 
        t.id AS task_id,
        t.officer_id,
        u.base_latitude,
        u.base_longitude,
        i.latitude AS inst_lat,
        i.longitude AS inst_lng,
        i.name AS institution_name
    FROM tasks t
    JOIN users u ON u.id = t.officer_id
    JOIN institutions i ON i.id = t.institution_id
    WHERE t.officer_id IS NOT NULL
      AND u.base_latitude IS NOT NULL
      AND u.base_longitude IS NOT NULL
      AND i.latitude IS NOT NULL
      AND i.longitude IS NOT NULL
      AND t.id NOT IN (SELECT task_id FROM travel_logs)
");

$tasks = $stmt->fetchAll();

echo "Found " . count($tasks) . " tasks to backfill.\n\n";

$success = 0;
$failed  = 0;

foreach ($tasks as $task) {
    $startLng = (float)$task['base_longitude'];
    $startLat = (float)$task['base_latitude'];
    $endLng   = (float)$task['inst_lng'];
    $endLat   = (float)$task['inst_lat'];

    // Call ORS API
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://api.openrouteservice.org/v2/directions/driving-car",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            "Authorization: " . ORS_API_KEY,
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS     => json_encode([
            "coordinates" => [
                [$startLng, $startLat],
                [$endLng,   $endLat]
            ]
        ])
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo "❌ Task {$task['task_id']} ({$task['institution_name']}) — ORS failed (HTTP $httpCode), using Haversine fallback\n";

        // Haversine fallback
        $dLat = deg2rad($endLat - $startLat);
        $dLon = deg2rad($endLng - $startLng);
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($startLat)) * cos(deg2rad($endLat)) *
             sin($dLon/2) * sin($dLon/2);
        $distanceKm = 6371 * 2 * atan2(sqrt($a), sqrt(1-$a));
    } else {
        $data = json_decode($response, true);
        if (!isset($data['routes'][0]['summary']['distance'])) {
            echo "❌ Task {$task['task_id']} — Bad ORS response, skipping\n";
            $failed++;
            continue;
        }
        $distanceKm = $data['routes'][0]['summary']['distance'] / 1000;
    }

    $petrolUsed = round($distanceKm / 15.0, 2);
    $cost       = round($petrolUsed * 100.0, 2);
    $distanceKm = round($distanceKm, 2);

    // Insert into travel_logs
    $ins = $pdo->prepare("
        INSERT INTO travel_logs (task_id, officer_id, distance_km, petrol_used, cost, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $ins->execute([
        $task['task_id'],
        $task['officer_id'],
        $distanceKm,
        $petrolUsed,
        $cost
    ]);

    echo "✅ Task {$task['task_id']} ({$task['institution_name']}) — {$distanceKm} km, petrol: {$petrolUsed}L, cost: ₹{$cost}\n";
    $success++;

    // Small delay to avoid ORS rate limiting
    usleep(300000); // 0.3 seconds between calls
}

echo "\n=============================\n";
echo "Done! ✅ $success inserted, ❌ $failed skipped.\n";
echo "</pre>";