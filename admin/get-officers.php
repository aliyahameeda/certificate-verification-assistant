<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

include __DIR__ . '/../config/database.php';

$institution_id = isset($_GET['institution_id']) ? (int)$_GET['institution_id'] : 0;

if (!$institution_id) {
    echo json_encode(["officers" => [], "message" => "Invalid institution"]);
    exit;
}

/**
 * STEP 1: Get district
 */
$stmt = $pdo->prepare("SELECT district FROM institutions WHERE id = ?");
$stmt->execute([$institution_id]);
$institution = $stmt->fetch();

if (!$institution) {
    echo json_encode(["officers" => [], "message" => "Institution not found"]);
    exit;
}

$district = $institution['district'];

/**
 * STEP 2: Get officers
 */
$stmt = $pdo->prepare("
    SELECT id, full_name, username
    FROM users
    WHERE district = ? AND role = 'officer'
");
$stmt->execute([$district]);
$officers = $stmt->fetchAll();

if (!$officers) {
    echo json_encode(["officers" => [], "message" => "No officers found"]);
    exit;
}

/**
 * STEP 3: Count tasks
 */
$taskCounts = [];

foreach ($officers as $o) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tasks WHERE officer_id = ?");
    $stmt->execute([$o['id']]);
    $row = $stmt->fetch();
    $taskCounts[$o['id']] = (int)$row['total'];

    // Also store completed and failed separately for fairness check
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tasks WHERE officer_id = ? AND status IN ('completed','verified')");
    $stmt->execute([$o['id']]);
    $completedCounts[$o['id']] = (int)$stmt->fetch()['total'];
}
/**
 * STEP 4: Prepare input for ML
 */
$input = [];

foreach ($officers as $o) {
    $completed = $completedCounts[$o['id']];

   // Real pending tasks
   $stmt = $pdo->prepare("
   SELECT COUNT(*) as total FROM tasks 
   WHERE officer_id = ? AND status = 'assigned'
");
$stmt->execute([$o['id']]);
$pending = (int)$stmt->fetch()['total'];

// Real failed tasks
$stmt = $pdo->prepare("
   SELECT COUNT(*) as total FROM tasks 
   WHERE officer_id = ? AND status = 'failed'
");
$stmt->execute([$o['id']]);
$failed = (int)$stmt->fetch()['total'];

    // Real avg distance from travel_logs
    $stmt = $pdo->prepare("
        SELECT AVG(distance_km) as avg_dist FROM travel_logs 
        WHERE officer_id = ?
    ");
    $stmt->execute([$o['id']]);
    $row = $stmt->fetch();
    $avg_distance = $row['avg_dist'] ? (float)$row['avg_dist'] : 5;

    $input[] = [
        "officer_id"      => $o['id'],
        "pending_tasks"   => $pending,
        "completed_tasks" => $completed,
        "failed_tasks"    => $failed,
        "avg_distance"    => $avg_distance
    ];
}

$inputFile = __DIR__ . "/../officer-ai-model/input.json";
file_put_contents($inputFile, json_encode($input));

/**
 * STEP 5: Call Python model
 */
$command = "\"C:\\Users\\hp\\AppData\\Local\\Programs\\Python\\Python313\\python.exe\" " . __DIR__ . "/../officer-ai-model/predict_all.py " . $inputFile;
$output = shell_exec($command);

$results = json_decode($output, true);

/**
 * STEP 6: Map scores
 */
$scoreMap = [];

if (is_array($results)) {
    foreach ($results as $r) {
        $scoreMap[$r['officer_id']] = $r['score'];
    }
}

/**
 * STEP 7: Attach scores
 */
foreach ($officers as &$o) {
    $o['ai_score'] = $scoreMap[$o['id']] ?? 0;
}
unset($o);

/**
 * STEP 8: Sort by ML score
 */
usort($officers, function($a, $b) {
    return $b['ai_score'] <=> $a['ai_score'];
});

/**
 * STEP 9: Fairness override
 */
$recommended_id = null;
$reason = "";

foreach ($officers as $o) {
    if (($taskCounts[$o['id']] ?? 0) == 0) {
        $recommended_id = $o['id'];
        $reason = "fairness_override_new_officer";
        break;
    }
}

/**
 * STEP 10: Final selection
 */
foreach ($officers as &$o) {
    $o['ai_recommended'] = 0;
}

if ($recommended_id !== null) {
    // fairness wins
    foreach ($officers as &$o) {
        if ($o['id'] == $recommended_id) {
            $o['ai_recommended'] = 1;
            break;
        }
    }
} else {
    // ML wins
    if (count($officers) > 0) {
        $officers[0]['ai_recommended'] = 1;
        $reason = "ml_model_prediction";
    }
}
unset($o);

/**
 * FINAL OUTPUT
 */
echo json_encode([
    "officers" => $officers,
    "reason" => $reason
]);