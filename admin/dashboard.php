<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Admin Dashboard - ' . APP_NAME;

// Stats
$stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'pending'");
$pending = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'assigned'");
$assigned = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('in_progress','verified')");
$inProgress = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'verified'");
$verified = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM institutions");
$institutions = $stmt->fetchColumn();

// Recent tasks with institution and assignment
$stmt = $pdo->query("
    SELECT t.id, t.certificate_ref, t.scheduled_date, t.status, t.created_at,
           i.name AS institution_name, i.address,
           u.full_name AS officer_name
    FROM tasks t
    JOIN institutions i ON i.id = t.institution_id
    LEFT JOIN task_assignments ta ON ta.task_id = t.id
    LEFT JOIN users u ON u.id = ta.officer_id
    ORDER BY t.created_at DESC
    LIMIT 20
");
$recentTasks = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Admin Dashboard</h1>

<div class="grid-3">
    <div class="stat-card">
        <div class="value"><?= (int)$pending ?></div>
        <div class="label">Pending</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= (int)$assigned ?></div>
        <div class="label">Assigned</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= (int)$inProgress ?></div>
        <div class="label">In Progress / Verified</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= (int)$verified ?></div>
        <div class="label">Completed (Verified)</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= (int)$institutions ?></div>
        <div class="label">Institutions</div>
    </div>
</div>

<div class="card">
    <h2>Quick actions</h2>
    <div class="actions">
        <a href="add-institution.php" class="btn btn-primary">Add Institution</a>
        <a href="add-task.php" class="btn btn-primary">Add Verification Task</a>
        <a href="institutions.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);">View Institutions</a>
        <a href="tasks.php" class="btn btn-outline" style="color:var(--primary);border-color:var(--primary);">View All Tasks</a>
    </div>
</div>

<div class="card">
    <h2>Recent verification tasks</h2>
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
                    <tr><td colspan="6" class="empty-state">No tasks yet. Add a task and assign to an officer.</td></tr>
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
