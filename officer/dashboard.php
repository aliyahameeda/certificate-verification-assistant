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
    WHERE ta.officer_id = ?
    ORDER BY t.scheduled_date ASC, t.id
");
$stmt->execute([$officer_id]);
$assignedTasks = $stmt->fetchAll();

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
            <input type="date" id="route_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
        </div>
        <button type="button" class="btn btn-primary" id="calcFullRouteBtn">Calculate Full Route</button>
    </div>
    <div class="task-metrics" style="margin-top:0.75rem;">
        <div class="metric"><span class="label">Total Distance</span><span class="value" data-full-distance>—</span></div>
        <div class="metric"><span class="label">Total Petrol</span><span class="value" data-full-petrol>—</span></div>
        <div class="metric"><span class="label">Total Cost</span><span class="value" data-full-cost>—</span></div>
    </div>
    <div class="text-muted" style="margin-top:0.5rem;" data-full-msg></div>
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
                        $isDone = ($status === 'verified' || $status === 'completed');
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

                            <button class="calcBtn" data-task-id="<?= $t['id'] ?>">
                                Calculate Distance & Cost
                            </button>

                            <?php if (!$isDone): ?>
                                <a href="verify.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-primary">Mark result</a>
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
        const distEl = document.querySelector('[data-full-distance]');
        const petrolEl = document.querySelector('[data-full-petrol]');
        const costEl = document.querySelector('[data-full-cost]');
        const msgEl = document.querySelector('[data-full-msg]');

        if (!date) {
            alert('Select a date first');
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
                } else {
                    if (msgEl) msgEl.textContent = '';
                    alert(data.message || 'Failed to calculate route');
                    console.log(data);
                }
            })
            .catch(err => {
                if (msgEl) msgEl.textContent = '';
                alert('Network error. Check console.');
                console.error(err);
            });
    });

    document.querySelectorAll('.calcBtn').forEach(button => {
        button.addEventListener('click', function () {
            const taskId = this.getAttribute('data-task-id');
            const clickedCard = document.querySelector(`[data-task-id='${taskId}']`);
            const dayCard = clickedCard?.closest('[data-scheduled-date]');
            if (!dayCard) return;

            const date = dayCard.getAttribute('data-scheduled-date');
            const cardsWrap = dayCard.querySelector('.task-cards');
            const returnLegBox = dayCard.querySelector('[data-return-leg]');

            // single source of truth: ORS optimized route + segments from calculate-multi-distance.php
            fetch('calculate-multi-distance.php?scheduled_date=' + encodeURIComponent(date))
                .then(res => res.json())
                .then(data => {
                    if (!data?.ok) {
                        alert(data?.message || 'Failed to calculate route');
                        console.log(data);
                        return;
                    }

                    const segments = Array.isArray(data.segments) ? data.segments : [];
                    const orderTaskIds = Array.isArray(data.route_order_task_ids) ? data.route_order_task_ids : [];

                    // Reorder task cards in UI according to optimized order (task_id is reliable even if names duplicate)
                    if (cardsWrap && orderTaskIds.length) {
                        const cardById = new Map(
                            Array.from(cardsWrap.querySelectorAll('.task-card')).map(c => [String(c.getAttribute('data-task-id')), c])
                        );
                        for (const id of orderTaskIds) {
                            const card = cardById.get(String(id));
                            if (card) cardsWrap.appendChild(card);
                        }
                    }

                    const orderedCards = cardsWrap ? Array.from(cardsWrap.querySelectorAll('.task-card')) : [];
                    const perTaskSegments = segments.slice(0, orderedCards.length);
                    const finalSegment = segments[orderedCards.length] || null;

                    // Assign each segment to its corresponding task card
                    for (let i = 0; i < orderedCards.length; i++) {
                        const card = orderedCards[i];
                        const seg = perTaskSegments[i] || null;
                        const msgEl = card.querySelector('[data-msg]');

                        if (!seg) {
                            card.querySelector('[data-leg-label]').textContent = '—';
                            card.querySelector('[data-distance]').textContent = '—';
                            card.querySelector('[data-petrol]').textContent = '—';
                            card.querySelector('[data-cost]').textContent = '—';
                            if (msgEl) msgEl.textContent = 'Missing route segment data.';
                            continue;
                        }

                        card.querySelector('[data-leg-label]').textContent = seg.from + ' → ' + seg.to;
                        card.querySelector('[data-distance]').textContent = seg.distance_km + ' km';
                        card.querySelector('[data-petrol]').textContent = seg.petrol + ' L';
                        card.querySelector('[data-cost]').textContent = '₹' + seg.cost;
                        if (msgEl) msgEl.textContent = '';
                    }

                    // Final leg: Last Institution -> Officer Base
                    if (returnLegBox) {
                        if (finalSegment) {
                            returnLegBox.hidden = false;
                            returnLegBox.querySelector('[data-return-label]').textContent = finalSegment.from + ' → ' + finalSegment.to;
                            returnLegBox.querySelector('[data-return-distance]').textContent = finalSegment.distance_km + ' km';
                            returnLegBox.querySelector('[data-return-petrol]').textContent = finalSegment.petrol + ' L';
                            returnLegBox.querySelector('[data-return-cost]').textContent = '₹' + finalSegment.cost;
                        } else {
                            returnLegBox.hidden = true;
                        }
                    }
                })
                .catch(err => {
                    alert('Network error. Check console.');
                    console.error(err);
                });
        });
    });
    </script>
<?php endif; ?>

<?php if (empty($assignedTasks)): ?>
<div class="card">
    <p class="empty-state">You have no assigned verification tasks. Contact admin for assignments.</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
