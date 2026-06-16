<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

/**
 * Python executable: override with PYTHON_EXE environment variable if needed.
 */
function getPythonExecutable(): string {
    $env = getenv('PYTHON_EXE');
    if ($env !== false && $env !== '') {
        return $env;
    }
    return 'C:\\Users\\hp\\AppData\\Local\\Programs\\Python\\Python313\\python.exe';
}

/**
 * Batch prediction: one process, JSON via temp file. Returns officer_id => score, or null on failure.
 *
 * @param list<array{officer_id:int,pending_tasks:int,completed_tasks:int,avg_distance:float}> $officersData
 * @return array<int,float>|null
 */
function runBatchOfficerPredictions(array $officersData): ?array {
    if ($officersData === []) {
        return [];
    }

    $script = realpath(__DIR__ . '/../officer-ai-model/predict_all.py');
    if ($script === false || !is_file($script)) {
        return null;
    }

    $tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'officers_ai_' . bin2hex(random_bytes(8)) . '.json';
    if (file_put_contents($tempFile, json_encode($officersData)) === false) {
        return null;
    }

    $python = getPythonExecutable();
    $command = escapeshellarg($python) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($tempFile);
    $stderrSink = (PHP_OS_FAMILY === 'Windows') ? ' 2>nul' : ' 2>/dev/null';
    $output = shell_exec($command . $stderrSink);

    if (file_exists($tempFile)) {
        @unlink($tempFile);
    }

    if ($output === null || $output === '') {
        return null;
    }

    $output = trim($output);
    $scores = json_decode($output, true);
    if (!is_array($scores)) {
        return null;
    }

    $scoreMap = [];
    foreach ($scores as $s) {
        if (!isset($s['officer_id'])) {
            continue;
        }
        $scoreMap[(int)$s['officer_id']] = isset($s['score']) ? (float)$s['score'] : 0.0;
    }

    return $scoreMap;
}

/**
 * Haversine distance (KM)
 */
function distance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
        cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
        sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}

/**
 * @return array{0:int,1:int,2:float} pending, completed, avg_distance_km
 */
function computeOfficerTaskMetrics(PDO $pdo, array $officer): array {
    $officer_id = (int)$officer['id'];

    $stmt = $pdo->prepare("
        SELECT t.status, i.latitude, i.longitude
        FROM task_assignments ta
        JOIN tasks t ON t.id = ta.task_id
        JOIN institutions i ON i.id = t.institution_id
        WHERE ta.officer_id = ?
    ");
    $stmt->execute([$officer_id]);
    $tasks = $stmt->fetchAll();

    $pending = 0;
    $completed = 0;

    $baseLat = (float)$officer['base_latitude'];
    $baseLng = (float)$officer['base_longitude'];

    $totalDistance = 0;
    $count = 0;

    $prevLat = $baseLat;
    $prevLng = $baseLng;

    foreach ($tasks as $t) {
        if ($t['status'] === 'assigned') {
            $pending++;
        }
        if ($t['status'] === 'completed') {
            $completed++;
        }

        if (!empty($t['latitude']) && !empty($t['longitude'])) {
            $lat = (float)$t['latitude'];
            $lng = (float)$t['longitude'];

            $totalDistance += distance($prevLat, $prevLng, $lat, $lng);

            $prevLat = $lat;
            $prevLng = $lng;
            $count++;
        }
    }

    $avgDistance = ($count > 0) ? ($totalDistance / $count) : 0.0;

    return [$pending, $completed, $avgDistance];
}

/**
 * @param list<array<string,mixed>> $officers
 * @return list<array<string,mixed>>
 */
function buildEnhancedOfficersWithScores(PDO $pdo, array $officers): array {
    $officersData = [];
    foreach ($officers as $officer) {
        [$pending, $completed, $avgDistance] = computeOfficerTaskMetrics($pdo, $officer);
        $officersData[] = [
            'officer' => $officer,
            'pending' => $pending,
            'completed' => $completed,
            'avg_distance' => $avgDistance,
        ];
    }

    $payload = [];
    foreach ($officersData as $row) {
        $total = $row['pending'] + $row['completed'];
        $completion_rate = ($total > 0) ? ($row['completed'] / $total) : 0;
        
        $payload[] = [
            'officer_id' => (int)$row['officer']['id'],
            'pending_tasks' => (int)$row['pending'],
            'completed_tasks' => (int)$row['completed'],
            'avg_distance' => (float)$row['avg_distance'],
            'completion_rate' => (float)$completion_rate
        ];
    }

    $scoreMap = runBatchOfficerPredictions($payload);
    $haveScores = false;
    if ($scoreMap !== null && $payload !== []) {
        $haveScores = true;
        foreach ($payload as $p) {
            if (!array_key_exists((int)$p['officer_id'], $scoreMap)) {
                $haveScores = false;
                break;
            }
        }
    }

    $enhanced = [];
    foreach ($officersData as $row) {
        $oid = (int)$row['officer']['id'];
        $officer = $row['officer'];
        $officer['ai_score'] = $haveScores && array_key_exists($oid, $scoreMap) ? $scoreMap[$oid] : 0.0;
        $officer['ai_recommended'] = 0;
      
        $enhanced[] = $officer;
    }

    if ($haveScores) {
        usort($enhanced, static function ($a, $b) {
            return ($b['ai_score'] ?? 0) <=> ($a['ai_score'] ?? 0);
        });

        if ($enhanced !== []) {
            $enhanced[0]['ai_recommended'] = 1;
        }
    }

    return $enhanced;
}

header('Content-Type: application/json');

$institution_id = (int)($_GET['institution_id'] ?? 0);
if (!$institution_id) {
    echo json_encode([
        'officers' => [],
        'fallback' => false,
        'message' => 'Invalid institution selected.',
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
        'message' => 'Institution not found.',
    ]);
    exit;
}

$officerStmt = $pdo->prepare("SELECT id, full_name, username, base_latitude, base_longitude FROM users WHERE role = 'officer' AND district = ? ORDER BY full_name");
$officerStmt->execute([$district]);
$officers = $officerStmt->fetchAll();

$fallback = false;
$message = '';

if ($officers === []) {
    echo json_encode([
        'officers' => [],
        'fallback' => false,
        'message' => 'No officers available in this district.',
    ]);
    exit;
}

if ($officers === []) {
    echo json_encode([
        'officers' => [],
        'fallback' => $fallback,
        'message' => $message ?: 'No officers available.',
    ]);
    exit;
}

$enhancedOfficers = buildEnhancedOfficersWithScores($pdo, $officers);

echo json_encode([
    'officers' => $enhancedOfficers,
    'fallback' => $fallback,
    'message' => $message,
]);
