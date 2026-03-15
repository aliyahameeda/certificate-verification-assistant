<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireOfficer();

$officer_id = (int)$_SESSION['user_id'];

// Assigned tasks (all)
$stmt = $pdo->prepare("
    SELECT t.id, t.certificate_ref, t.scheduled_date, t.status,
           i.name AS institution_name, i.address, i.latitude, i.longitude
    FROM task_assignments ta
    JOIN tasks t ON t.id = ta.task_id
    JOIN institutions i ON i.id = t.institution_id
    WHERE ta.officer_id = ?
    ORDER BY t.scheduled_date ASC, t.id
");
$stmt->execute([$officer_id]);
$assignedTasks = $stmt->fetchAll();

// Group by date for day selector
$dates = [];
foreach ($assignedTasks as $t) {
    $dates[$t['scheduled_date']] = ($dates[$t['scheduled_date']] ?? 0) + 1;
}
ksort($dates);

$selected_date = $_GET['date'] ?? (count($dates) ? array_key_first($dates) : date('Y-m-d'));
$tasksForDay = array_filter($assignedTasks, fn($t) => $t['scheduled_date'] === $selected_date);

$pageTitle = 'Officer Dashboard - ' . APP_NAME;
$extraHead = '<script src="https://maps.googleapis.com/maps/api/js?key=' . (defined('GOOGLE_MAPS_API_KEY') ? GOOGLE_MAPS_API_KEY : '') . '&libraries=geometry" async defer></script>';
$extraScripts = '<script src="' . APP_URL . '/assets/js/officer-dashboard.js"></script>';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">My assigned certificates</h1>

<div class="card">
    <h2>Select day</h2>
    <div class="day-selector">
        <label for="day">Visit date:</label>
        <select id="day" name="day">
            <?php foreach ($dates as $d => $count): ?>
                <option value="<?= htmlspecialchars($d) ?>" <?= $d === $selected_date ? 'selected' : '' ?>><?= htmlspecialchars($d) ?> (<?= $count ?> visit<?= $count !== 1 ? 's' : '' ?>)</option>
            <?php endforeach; ?>
            <?php if (empty($dates)): ?>
                <option value="<?= htmlspecialchars(date('Y-m-d')) ?>">No assignments</option>
            <?php endif; ?>
        </select>
    </div>
</div>

<?php if (empty($tasksForDay) && !empty($assignedTasks)): ?>
    <div class="alert alert-info">No visits scheduled for this date. Choose another date from the dropdown.</div>
<?php endif; ?>

<?php if (!empty($tasksForDay)): ?>
<div class="card">
    <h2>Institutions to visit on <?= htmlspecialchars($selected_date) ?></h2>
    <div id="map"></div>
    <div class="travel-summary" id="travel-summary">
        <div class="item">Total distance: <strong id="total-distance">—</strong> km</div>
        <div class="item">Estimated petrol: <strong id="total-petrol">—</strong> L</div>
        <div class="item">Estimated cost: <strong id="total-cost">—</strong></div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Certificate Ref</th>
                    <th>Institution</th>
                    <th>Address</th>
                    <th>Distance</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tasksForDay as $t): ?>
                    <tr data-task-id="<?= (int)$t['id'] ?>" data-lat="<?= htmlspecialchars($t['latitude'] ?? '') ?>" data-lng="<?= htmlspecialchars($t['longitude'] ?? '') ?>" data-address="<?= htmlspecialchars($t['address']) ?>">
                        <td><?= htmlspecialchars($t['certificate_ref']) ?></td>
                        <td><?= htmlspecialchars($t['institution_name']) ?></td>
                        <td><?= htmlspecialchars($t['address']) ?></td>
                        <td class="distance-cell">—</td>
                        <td><span class="badge badge-<?= str_replace('_', '-', $t['status']) ?>"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span></td>
                        <td>
                            <?php if ($t['status'] !== 'verified'): ?>
                                <a href="verify.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-primary">Mark result</a>
                            <?php else: ?>
                                <span class="text-muted">Done</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
window.OFFICER_DATA = {
    tasks: <?= json_encode(array_map(function($t) {
        return [
            'id' => (int)$t['id'],
            'certificate_ref' => $t['certificate_ref'],
            'institution_name' => $t['institution_name'],
            'address' => $t['address'],
            'latitude' => $t['latitude'],
            'longitude' => $t['longitude'],
            'status' => $t['status'],
        ];
    }, $tasksForDay)) ?>,
    apiKey: '<?= htmlspecialchars(GOOGLE_MAPS_API_KEY) ?>',
    petrolPerKm: <?= (float)AVG_FUEL_CONSUMPTION_L_PER_KM ?>,
    costPerKm: <?= (float)PETROL_RATE_PER_KM ?>
};
</script>
<?php endif; ?>

<?php if (empty($assignedTasks)): ?>
<div class="card">
    <p class="empty-state">You have no assigned verification tasks. Contact admin for assignments.</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
