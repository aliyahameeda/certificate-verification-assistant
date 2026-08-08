<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'All Submissions - ' . APP_NAME;

$stmt = $pdo->query("
    SELECT cs.id, cs.applicant_name, cs.certificate_ref, cs.status,
           cs.submitted_at, cs.updated_at,
           i.name AS institution_name, i.district,
           u.username AS applicant_username,
           cs.task_id
    FROM certificate_submissions cs
    JOIN institutions i ON i.id = cs.institution_id
    JOIN users u ON u.id = cs.applicant_id
    ORDER BY cs.submitted_at DESC
");
$submissions = $stmt->fetchAll();

$hideHomeLink = true;
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">All Certificate Submissions</h1>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Certificate Ref</th>
                    <th>Institution</th>
                    <th>Submitted On</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($submissions)): ?>
                    <tr>
                        <td colspan="6" class="empty-state">No submissions yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($submissions as $s): ?>
                    <?php
                    $statusLabels = [
                        'submitted'        => ['label' => 'Submitted',        'color' => '#856404', 'bg' => '#fef3cd'],
                        'under_review'     => ['label' => 'Under Review',     'color' => '#004085', 'bg' => '#cce5ff'],
                        'verified_genuine' => ['label' => 'Verified Genuine', 'color' => '#155724', 'bg' => '#d4edda'],
                        'verified_fraud'   => ['label' => 'Verified Fraud',   'color' => '#721c24', 'bg' => '#f8d7da'],
                    ];
                    $st = $statusLabels[$s['status']] ?? ['label' => ucfirst($s['status']), 'color' => '#333', 'bg' => '#eee'];
                    ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($s['applicant_name']) ?><br>
                            <small style="color:#888;"><?= htmlspecialchars($s['applicant_username']) ?></small>
                        </td>
                        <td><?= $s['certificate_ref'] ? htmlspecialchars($s['certificate_ref']) : '<span style="color:#999;">—</span>' ?></td>
                        <td><?= htmlspecialchars($s['institution_name']) ?>, <?= htmlspecialchars($s['district']) ?></td>
                        <td><?= date('d M Y', strtotime($s['submitted_at'])) ?></td>
                        <td>
                            <span style="background:<?= $st['bg'] ?>; color:<?= $st['color'] ?>;
                                         padding:0.2rem 0.6rem; border-radius:4px;
                                         font-size:0.85rem; font-weight:500;">
                                <?= $st['label'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($s['status'] === 'submitted'): ?>
                                <a href="review-submission.php?id=<?= (int)$s['id'] ?>"
                                   class="btn btn-sm btn-primary">Review &amp; Assign</a>
                            <?php elseif ($s['task_id']): ?>
                                <a href="task-detail.php?id=<?= (int)$s['task_id'] ?>"
                                   class="btn btn-sm btn-outline"
                                   style="color:var(--primary);border-color:var(--primary);">
                                   View Task
                                </a>
                            <?php else: ?>
                                <span style="color:#888;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>