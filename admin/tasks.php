<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'All Tasks - ' . APP_NAME;

$stmt = $pdo->query("
    SELECT t.id, t.certificate_ref, t.scheduled_date, t.status, t.created_at,
           i.name AS institution_name, i.address,
           u.full_name AS officer_name
    FROM tasks t
    JOIN institutions i ON i.id = t.institution_id
    LEFT JOIN task_assignments ta ON ta.task_id = t.id
    LEFT JOIN users u ON u.id = ta.officer_id
    ORDER BY t.scheduled_date DESC, t.created_at DESC
");
$tasks = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">All verification tasks</h1>

<div class="card">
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
                <?php if (empty($tasks)): ?>
                    <tr><td colspan="6" class="empty-state">No tasks yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($tasks as $t): ?>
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
