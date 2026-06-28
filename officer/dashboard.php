<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireOfficer();

$officer_id = (int)$_SESSION['user_id'];

// Base location check (required for distance calculation)
$stmtBase = $pdo->prepare('SELECT base_latitude, base_longitude FROM users WHERE id = ? LIMIT 1');
$stmtBase->execute([$officer_id]);
$baseRow = $stmtBase->fetch() ?: ['base_latitude' => null, 'base_longitude' => null];

// Assigned tasks (all)
$stmt = $pdo->prepare("
    SELECT t.id, t.certificate_ref, t.scheduled_date, t.status, t.certificate_path,
           i.name AS institution_name, i.address, i.latitude, i.longitude
    FROM task_assignments ta
    JOIN tasks t ON t.id = ta.task_id
    JOIN institutions i ON i.id = t.institution_id
    WHERE ta.officer_id = ? AND t.scheduled_date >= CURDATE()
    ORDER BY t.scheduled_date ASC, t.id
");
$stmt->execute([$officer_id]);
$assignedTasks = $stmt->fetchAll();


// Check missed (failed) tasks from past dates
$stmtMissed = $pdo->prepare("
    SELECT COUNT(*) as missed_count
    FROM tasks t
    JOIN task_assignments ta ON ta.task_id = t.id
    WHERE ta.officer_id = ?
    AND t.scheduled_date < CURDATE()
    AND t.status = 'failed'
");
$stmtMissed->execute([$officer_id]);
$missedData = $stmtMissed->fetch();


// Group by scheduled_date (cards)
$tasksByDate = [];
foreach ($assignedTasks as $t) {
    $tasksByDate[$t['scheduled_date']][] = $t;
}
ksort($tasksByDate);

$pageTitle = 'Officer Dashboard - ' . APP_NAME;
$extraScripts = '';
$hideHomeLink = true;
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">My assigned certificates</h1>


<?php if (($missedData['missed_count'] ?? 0) > 0): ?>
    <div class="alert alert-error">
        ⚠️ You have <?= (int)$missedData['missed_count'] ?> missed tasks from previous days.
        This has been reported to admin.
    </div>
<?php endif; ?>


<?php if (($baseRow['base_latitude'] ?? null) === null || ($baseRow['base_longitude'] ?? null) === null): ?>
    <div class="alert alert-error">
        Please set your base location first to calculate distance & cost.
        <a href="<?= APP_URL ?>/officer/set-base-location.php" class="btn btn-outline" style="margin-left:0.5rem;">Set Base Location</a>
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 1rem;">
    <div class="tasks-date-header" style="align-items:center;">
        <h2 style="margin:0;">Full Route (Round Trip)</h2>
        <div class="text-muted">Base → All institutions → Base</div>
    </div>
    <div style="display:flex; gap:0.75rem; align-items:flex-end; flex-wrap:wrap; margin-top:0.75rem;">
        <div class="form-group" style="margin:0; min-width:220px;">
            <label for="route_date">Select date</label>
            <input type="date" id="route_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" min="<?= date('Y-m-d') ?>">
        </div>
        <button type="button" class="btn btn-primary" id="calcFullRouteBtn">Calculate Full Route</button>
    </div>
    <div class="task-metrics" style="margin-top:0.75rem;">
        <div class="metric"><span class="label">Total Distance</span><span class="value" data-full-distance>—</span></div>
        <div class="metric"><span class="label">Total Petrol</span><span class="value" data-full-petrol>—</span></div>
        <div class="metric"><span class="label">Total Cost</span><span class="value" data-full-cost>—</span></div>
    </div>
    <div class="text-muted" style="margin-top:0.5rem;" data-full-msg></div>
    <div id="fullRouteDetails" style="margin-top:0.75rem;"></div>
</div>

<?php if (!empty($tasksByDate)): ?>
    <?php foreach ($tasksByDate as $date => $tasks): ?>
        <div class="card" data-scheduled-date="<?= htmlspecialchars($date) ?>">
            <div class="tasks-date-header">
                <h2><?= htmlspecialchars($date) ?></h2>
                <div class="text-muted"><?= count($tasks) ?> visit<?= count($tasks) !== 1 ? 's' : '' ?></div>
            </div>

            <div class="task-cards">
                <?php foreach ($tasks as $t): ?>
                    <?php
                        $status = $t['status'];
                        $isDone = in_array($status, ['verified', 'completed', 'failed'], true);
                        $statusLabel = ucfirst(str_replace('_', ' ', $status));
                        $statusTone = $isDone ? 'success' : 'warning';
                        $certUrl = $t['certificate_path'] ? (APP_URL . '/' . ltrim($t['certificate_path'], '/')) : '';
                    ?>
                    <div class="task-card"
                         data-task-id="<?= (int)$t['id'] ?>"
                         data-inst-name="<?= htmlspecialchars($t['institution_name']) ?>"
                         data-lat="<?= htmlspecialchars((string)($t['latitude'] ?? '')) ?>"
                         data-lng="<?= htmlspecialchars((string)($t['longitude'] ?? '')) ?>">
                        <div class="task-card-top">
                            <div>
                                <div class="task-inst"><?= htmlspecialchars($t['institution_name']) ?></div>
                                <div class="task-cert">Certificate: <strong><?= htmlspecialchars($t['certificate_ref']) ?></strong></div>
                                <div class="task-address"><?= htmlspecialchars($t['address']) ?></div>
                            </div>
                            <div>
                                <span class="status-pill status-<?= $statusTone ?>"><?= htmlspecialchars($statusLabel) ?></span>
                            </div>
                        </div>

                        <div class="text-muted" style="margin-top:0.5rem;" data-leg-label>—</div>
                        <div class="task-metrics" style="margin-top:0.35rem;">
                            <div class="metric"><span class="label">Distance</span><span class="value" data-distance>—</span></div>
                            <div class="metric"><span class="label">Petrol</span><span class="value" data-petrol>—</span></div>
                            <div class="metric"><span class="label">Cost</span><span class="value" data-cost>—</span></div>
                        </div>
                         
                        


                        <div class="task-actions">
                            <?php if ($certUrl): ?>
                                <a class="btn btn-sm btn-outline" href="<?= htmlspecialchars($certUrl) ?>" target="_blank" rel="noopener">View Certificate</a>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline" type="button" disabled>View Certificate</button>
                            <?php endif; ?>

                

                            <?php if (!$isDone): ?>
                                <a href="verify.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-primary">Mark result</a>
                            <?php elseif ($status === 'failed'): ?>
                                <span class="text-muted">Failed</span>
                            <?php else: ?>
                                <span class="text-muted">Completed</span>
                            <?php endif; ?>
                        </div>
                        <div id="result-<?= $t['id'] ?>"></div>
                        <div class="task-msg text-muted" data-msg></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="card" style="margin-top:0.75rem; padding:0.85rem;" data-return-leg hidden>
                <div class="text-muted" data-return-label>—</div>
                <div class="task-metrics" style="margin-top:0.35rem;">
                    <div class="metric"><span class="label">Distance</span><span class="value" data-return-distance>—</span></div>
                    <div class="metric"><span class="label">Petrol</span><span class="value" data-return-petrol>—</span></div>
                    <div class="metric"><span class="label">Cost</span><span class="value" data-return-cost>—</span></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <script>
    document.getElementById('calcFullRouteBtn')?.addEventListener('click', function () {
        const date = document.getElementById('route_date')?.value;
        document.querySelectorAll('[data-scheduled-date]')
.forEach(card => {

    if (card.dataset.scheduledDate === date) {
        card.style.display = '';
    } else {
        card.style.display = 'none';
    }
});
        const distEl = document.querySelector('[data-full-distance]');
        const petrolEl = document.querySelector('[data-full-petrol]');
        const costEl = document.querySelector('[data-full-cost]');
        const msgEl = document.querySelector('[data-full-msg]');

        if (!date) {
            alert('Select a date first');
            return;
        }
// Check if any task cards exist for selected date
const matchingSection = document.querySelector('[data-scheduled-date="' + date + '"]');
if (!matchingSection) {
    if (msgEl) msgEl.textContent = '';
    alert('No tasks assigned for this date.');
    return;
}
        if (msgEl) msgEl.textContent = 'Calculating optimized round-trip route...';

        fetch('calculate-multi-distance.php?scheduled_date=' + encodeURIComponent(date))
            .then(res => res.json())
           

            .then(data => {
                if (data.ok) {
    if (distEl) distEl.textContent = data.distance_km + ' km';
    if (petrolEl) petrolEl.textContent = data.petrol + ' L';
    if (costEl) costEl.textContent = '₹' + data.cost;
    if (msgEl) msgEl.textContent = '';

    
   // ONLY SHOW SELECTED DATE CARD
document.querySelectorAll('[data-scheduled-date]').forEach(section => {
    if (section.dataset.scheduledDate === date) {
        section.style.display = '';
    } else {
        section.style.display = 'none';
    }
});

const selectedSection = document.querySelector(
    '[data-scheduled-date="' + date + '"]'
);

if (!selectedSection) return;

const cardsContainer = selectedSection.querySelector('.task-cards');

const allCards = Array.from(
    selectedSection.querySelectorAll('.task-card')
);

// RESET
allCards.forEach(card => {
    card.querySelector('[data-distance]').textContent = '—';
    card.querySelector('[data-petrol]').textContent = '—';
    card.querySelector('[data-cost]').textContent = '—';
    card.querySelector('[data-leg-label]').textContent = '—';
});

// MAP TASK ID -> CARD
const cardMap = {};

allCards.forEach(card => {
    cardMap[card.dataset.taskId] = card;
});

// REORDER CARDS USING OPTIMIZED ORDER
data.route_order_task_ids.forEach(taskId => {
    const card = cardMap[taskId];

    if (card) {
        cardsContainer.appendChild(card);
    }
});


// APPLY SEGMENTS CORRECTLY
data.route_order_task_ids.forEach((taskId, index) => {

const card = cardMap[taskId];

if (!card) return;

// segment for this task
// segment[0] = base -> first institution
// segment[1] = first -> second
// etc
const seg = data.segments[index];

if (!seg) return;

card.querySelector('[data-distance]').textContent =
    seg.distance_km + ' km';

card.querySelector('[data-petrol]').textContent =
    seg.petrol + ' L';

card.querySelector('[data-cost]').textContent =
    '₹' + seg.cost;

card.querySelector('[data-leg-label]').textContent =
    seg.from + ' → ' + seg.to;
});

// SHOW RETURN TO BASE
const returnBox = selectedSection.querySelector('[data-return-leg]');

if (returnBox && data.segments.length > 0) {

    const lastSeg = data.segments[data.segments.length - 1];

    returnBox.hidden = false;

    returnBox.querySelector('[data-return-label]').textContent =
        lastSeg.from + ' → ' + lastSeg.to;

    returnBox.querySelector('[data-return-distance]').textContent =
        lastSeg.distance_km + ' km';

    returnBox.querySelector('[data-return-petrol]').textContent =
        lastSeg.petrol + ' L';

    returnBox.querySelector('[data-return-cost]').textContent =
        '₹' + lastSeg.cost;
}
    

} else {
        if (msgEl) msgEl.textContent = '';

        // clear UI if error
        const detailsDiv = document.getElementById('fullRouteDetails');
        if (detailsDiv) detailsDiv.innerHTML = '';

        alert(data.message || 'Failed to calculate route');
    }
})
.catch(err => {
    if (msgEl) msgEl.textContent = '';

    const detailsDiv = document.getElementById('fullRouteDetails');
    if (detailsDiv) detailsDiv.innerHTML = '';

    alert('Network error. Check console.');
    console.error(err);
});
    });

    // DISABLED per-task calculation (replaced by full route logic)
document.querySelectorAll('.calcBtn').forEach(button => {
    button.addEventListener('click', function () {
        alert('Please use "Calculate Full Route" for accurate distance calculation.');
    });
});
<?php endif; ?>
</script>

<!-- End Day Button -->
<div class="card" style="margin-top:1.5rem; border-left: 4px solid #e67e22;">
    <h2 style="margin-top:0;">End My Day</h2>
    <p class="text-muted">Click this when you are done with all your visits for today. Any tasks you did not mark will be recorded as failed.</p>
    <button type="button" class="btn btn-primary" id="endDayBtn" style="background:#e67e22; border-color:#e67e22;">End Day</button>
    <div id="endDayMsg" style="margin-top:0.75rem;"></div>
</div>

<script>
document.getElementById('endDayBtn')?.addEventListener('click', function () {
    if (!confirm('Are you sure you want to end your day? Any unverified tasks for today will be marked as failed.')) {
        return;
    }

    const btn = this;
    btn.disabled = true;
    btn.textContent = 'Processing...';

    fetch('daily-complete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({})
    })
    .then(res => res.json())
    .then(data => {
        const msgEl = document.getElementById('endDayMsg');
        if (data.ok) {
            msgEl.innerHTML = '<div class="alert" style="background:#d4edda; color:#155724; border:1px solid #c3e6cb; padding:0.75rem; border-radius:4px;">✅ ' + data.message + '</div>';
            btn.textContent = 'Day Ended';
        } else {
            msgEl.innerHTML = '<div class="alert alert-error">⚠️ ' + (data.message || 'Something went wrong.') + '</div>';
            btn.disabled = false;
            btn.textContent = 'End Day';
        }
    })
    .catch(err => {
        document.getElementById('endDayMsg').innerHTML = '<div class="alert alert-error">⚠️ Network error. Please try again.</div>';
        btn.disabled = false;
        btn.textContent = 'End Day';
        console.error(err);
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
