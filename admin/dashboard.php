<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Admin Dashboard - ' . APP_NAME;

// Assigned: all tasks with an officer assignment (one row per task)
$stmt = $pdo->query('SELECT COUNT(*) FROM task_assignments');
$assigned = (int)$stmt->fetchColumn();

// Completed: verification finished (per task, not gated by daily_completed)
$stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('completed', 'verified')");
$completed = (int)$stmt->fetchColumn();

$stmt = $pdo->query('SELECT COUNT(*) FROM institutions');
$institutions = (int)$stmt->fetchColumn();

// New applicant submissions waiting for admin review
$stmt = $pdo->query("
    SELECT cs.id, cs.applicant_name, cs.certificate_ref, cs.submitted_at,
           i.name AS institution_name, i.district
    FROM certificate_submissions cs
    JOIN institutions i ON i.id = cs.institution_id
    WHERE cs.status = 'submitted'
    ORDER BY cs.submitted_at DESC
");
$pendingSubmissions = $stmt->fetchAll();

// Recent tasks (last 5 days by assignment date)
$stmt = $pdo->query("
    SELECT t.id, t.certificate_ref, t.scheduled_date, t.status, t.created_at,
           i.name AS institution_name, i.address,
           u.full_name AS officer_name
    FROM tasks t
    JOIN institutions i ON i.id = t.institution_id
    LEFT JOIN task_assignments ta ON ta.task_id = t.id
    LEFT JOIN users u ON u.id = ta.officer_id
    WHERE COALESCE(ta.assigned_at, t.created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ORDER BY COALESCE(ta.assigned_at, t.created_at) DESC
    LIMIT 20
");
$recentTasks = $stmt->fetchAll();
$hideHomeLink = true;
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Admin Dashboard</h1>

<div class="grid-3">
    <div class="stat-card">
        <div class="value"><?= $assigned ?></div>
        <div class="label">Assigned</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= $completed ?></div>
        <div class="label">Completed</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= $institutions ?></div>
        <div class="label">Issuing Authority</div>
    </div>
</div>

<?php if (!empty($pendingSubmissions)): ?>
<div class="card" style="border-left: 4px solid #e67e22; margin-bottom:1.5rem;">
    <h2 style="color:#e67e22;">⏳ Pending Applicant Submissions (<?= count($pendingSubmissions) ?>)</h2>
    <p class="text-muted" style="margin-top:0;">These certificates were submitted by applicants and need your review.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Certificate Ref</th>
                    <th>Institution</th>
                    <th>Submitted On</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingSubmissions as $ps): ?>
                <tr>
                    <td><?= htmlspecialchars($ps['applicant_name']) ?></td>
                    <td><?= htmlspecialchars($ps['certificate_ref']) ?></td>
                    <td><?= htmlspecialchars($ps['institution_name']) ?>, <?= htmlspecialchars($ps['district']) ?></td>
                    <td><?= date('d M Y, h:i A', strtotime($ps['submitted_at'])) ?></td>
                    <td>
                        <a href="review-submission.php?id=<?= (int)$ps['id'] ?>"
                           class="btn btn-sm btn-primary">Review &amp; Assign</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h2>Quick actions</h2>
    <div class="actions">
    <a href="add-institution.php" class="btn btn-primary">Add Issuing Authority</a>
    <a href="institutions.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);">View Institutions</a>
    <a href="reports.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);">Reports</a>
</div>
</div>

<div class="card">
    <h2>Recent verification tasks</h2>
    <p class="text-muted" style="margin-top:0;">Showing tasks from the last 30 days.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Certificate Ref</th>
                    <th>Institution</th>
                    <th>Scheduled Date</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentTasks)): ?>
                    <tr><td colspan="6" class="empty-state">No tasks in the last 5 days. Add a task and assign to an officer.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentTasks as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['certificate_ref']) ?></td>
                            <td><?= htmlspecialchars($t['institution_name']) ?></td>
                            <td><?= htmlspecialchars($t['scheduled_date']) ?></td>
                            <td><?= htmlspecialchars($t['officer_name'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= str_replace('_', '-', $t['status']) ?>"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span></td>
                            <td>
                                <?php if ($t['status'] === 'pending'): ?>
                                    <a href="assign-task.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-primary">Assign</a>
                                <?php endif; ?>
                                <a href="task-detail.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline" style="color:var(--primary);border-color:var(--primary);">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
