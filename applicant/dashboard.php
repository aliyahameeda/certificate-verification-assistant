<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireApplicant();

$pageTitle = 'My Dashboard - ' . APP_NAME;
$applicant_id = (int)$_SESSION['user_id'];

// Get all submissions by this applicant
$stmt = $pdo->prepare("
    SELECT cs.id, cs.applicant_name, cs.certificate_ref, cs.status,
           cs.fraud_reason, cs.submitted_at, cs.updated_at,
           i.name AS institution_name, i.district,
           vr.result AS verification_result, vr.remarks AS officer_remarks
    FROM certificate_submissions cs
    JOIN institutions i ON i.id = cs.institution_id
    LEFT JOIN tasks t ON t.id = cs.task_id
    LEFT JOIN verification_results vr ON vr.task_id = t.id
    WHERE cs.applicant_id = ?
    ORDER BY cs.submitted_at DESC
");
$stmt->execute([$applicant_id]);
$submissions = $stmt->fetchAll();

$hideHomeLink = true;
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">My Certificate Submissions</h1>

<div class="card">
    <div class="actions">
        <a href="submit-certificate.php" class="btn btn-primary">Submit New Certificate</a>
    </div>
</div>

<?php if (empty($submissions)): ?>
    <div class="card">
        <p class="empty-state">You have not submitted any certificates yet.
            <a href="submit-certificate.php" style="color:var(--primary);">Submit your first certificate</a>
        </p>
    </div>
<?php else: ?>
    <?php foreach ($submissions as $s): ?>
        <div class="card" style="margin-bottom:1.5rem;">

            <?php if ($s['status'] === 'verified_genuine'): ?>
            <!-- GENUINE BADGE -->
            <div style="background: linear-gradient(135deg, #1a7f4b 0%, #27ae60 100%);
                        border-radius: 12px; padding: 2rem; text-align: center; margin-bottom: 1.5rem;
                        box-shadow: 0 4px 15px rgba(39,174,96,0.3);">
                <div style="font-size: 3rem; margin-bottom: 0.5rem;">✅</div>
                <div style="color: white; font-size: 1.5rem; font-weight: 700; margin-bottom: 0.25rem;">
                    Site Visit Conducted
                </div>
                <div style="color: #d4f5e2; font-size: 1rem; margin-bottom: 1rem;">
                    SITE VISIT FOR THIS CERTIFICATE HAS BEEN COMPLETED SUCCESSFULLY AND MARKED <strong>GENUINE</strong> by DataFlow
                </div>
                <div style="background: white; border-radius: 8px; padding: 1rem; display: inline-block;
                            min-width: 280px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <div style="color:#1a7f4b; font-size:0.75rem; font-weight:600;
                                letter-spacing:2px; text-transform:uppercase; margin-bottom:0.5rem;">
                        ◆ DataFlow Verification Badge ◆
                    </div>
                    <div style="color:#222; font-size:1rem; font-weight:600;">
                        <?= htmlspecialchars($s['applicant_name']) ?>
                    </div>
                    <div style="color:#555; font-size:0.85rem; margin-top:0.25rem;">
                        <?= htmlspecialchars($s['certificate_ref']) ?>
                    </div>
                    <div style="color:#555; font-size:0.85rem;">
                        <?= htmlspecialchars($s['institution_name']) ?>
                    </div>
                    <div style="margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid #e0e0e0;
                                color:#1a7f4b; font-size:0.8rem; font-weight:600;">
                        ✓ Proceed for further verification stages — <?= date('d M Y', strtotime($s['updated_at'])) ?>
                    </div>
                </div>
            </div>

            <?php elseif ($s['status'] === 'verified_fraud'): ?>
            <!-- FRAUD NOTICE -->
            <div style="background: #fff5f5; border: 2px solid #e74c3c;
                        border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:1rem;">
                    <span style="font-size:2rem;">❌</span>
                    <div>
                        <div style="color:#c0392b; font-size:1.2rem; font-weight:700;">
                            Verification Failed
                        </div>
                        <div style="color:#e74c3c; font-size:0.9rem;">
                            This certificate was marked as <strong>FRAUDULENT</strong>
                        </div>
                    </div>
                </div>
                <?php if ($s['officer_remarks']): ?>
                <div style="background:white; border-radius:8px; padding:1rem;
                            border-left: 4px solid #e74c3c; margin-bottom:1rem;">
                    <div style="font-size:0.8rem; color:#888; margin-bottom:0.25rem;">
                        Reason given by verification officer:
                    </div>
                    <div style="color:#333;">
                        <?= htmlspecialchars($s['officer_remarks']) ?>
                    </div>
                </div>
                <?php endif; ?>
                <div style="background:#fff3cd; border-radius:8px; padding:1rem;">
                    <strong>⚠️ What to do next:</strong><br>
                    Please recheck your certificate details and ensure all information is correct.
                    If you believe this is a mistake, contact the issuing institution directly.
                    You may resubmit after corrections.
                    <div style="margin-top:0.75rem;">
                        <a href="submit-certificate.php" class="btn btn-primary" style="font-size:0.85rem;">
                            Resubmit Certificate
                        </a>
                    </div>
                </div>
            </div>

            <?php endif; ?>
            <!-- PROGRESS INDICATOR -->
<?php
$steps = [
    'submitted'        => 1,
    'under_review'     => 2,
    'verified_genuine' => 3,
    'verified_fraud'   => 3,
];
$currentStep = $steps[$s['status']] ?? 1;
?>
<div style="display:flex; align-items:center; gap:0; margin-bottom:1.5rem;">
    <div style="flex:1; text-align:center; padding:0.65rem; font-weight:600; font-size:0.82rem; cursor:default; border-radius:12px 0 0 12px;
        background:<?= $currentStep >= 1 ? 'var(--primary)' : '#e5e7eb' ?>;
        color:<?= $currentStep >= 1 ? '#fff' : '#9ca3af' ?>;">
        ① Fill Details
    </div>
    <div style="width:0; height:0; border-top:24px solid transparent; border-bottom:24px solid transparent;
        border-left:14px solid <?= $currentStep >= 1 ? 'var(--primary)' : '#e5e7eb' ?>; flex-shrink:0;"></div>
    <div style="flex:1; text-align:center; padding:0.65rem; font-size:0.82rem; font-weight:500; cursor:default;
        background:<?= $currentStep >= 2 ? 'var(--primary)' : '#e5e7eb' ?>;
        color:<?= $currentStep >= 2 ? '#fff' : '#9ca3af' ?>;">
        ② Admin Reviews
    </div>
    <div style="width:0; height:0; border-top:24px solid transparent; border-bottom:24px solid transparent;
        border-left:14px solid <?= $currentStep >= 2 ? 'var(--primary)' : '#e5e7eb' ?>; flex-shrink:0;"></div>
    <div style="flex:1; text-align:center; padding:0.65rem; font-size:0.82rem; font-weight:500; cursor:default; border-radius:0 12px 12px 0;
        background:<?= $currentStep >= 3 ? 'var(--primary)' : '#e5e7eb' ?>;
        color:<?= $currentStep >= 3 ? '#fff' : '#9ca3af' ?>;">
        ③ Get Result
    </div>
</div>
            <!-- SUBMISSION DETAILS -->
            <table style="width:100%; border-collapse:collapse;">
            <tr>
    <td style="padding:0.4rem 0; color:#666; width:180px;">Certificate Type</td>
    <td style="padding:0.4rem 0; font-weight:600;">
        <?= htmlspecialchars($s['certificate_type'] ?? '—') ?>
    </td>
</tr>
<tr>
    <td style="padding:0.4rem 0; color:#666; width:180px;">Certificate Ref</td>
    <td style="padding:0.4rem 0; font-weight:600;">
        <?= $s['certificate_ref'] ? htmlspecialchars($s['certificate_ref']) : '<span style="color:#999; font-weight:400;">Pending admin review</span>' ?>
    </td>
</tr>
                <tr>
                    <td style="padding:0.4rem 0; color:#666;">Institution</td>
                    <td style="padding:0.4rem 0;"><?= htmlspecialchars($s['institution_name']) ?></td>
                </tr>
                <tr>
                    <td style="padding:0.4rem 0; color:#666;">Submitted On</td>
                    <td style="padding:0.4rem 0;">
                        <?= date('d M Y, h:i A', strtotime($s['submitted_at'])) ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0.4rem 0; color:#666;">Status</td>
                    <td style="padding:0.4rem 0;">
                        <?php
                        $statusLabels = [
                            'submitted'       => ['label' => 'Submitted — Awaiting Review',   'color' => '#856404', 'bg' => '#fef3cd'],
                            'under_review'    => ['label' => 'Under Review',                  'color' => '#004085', 'bg' => '#cce5ff'],
                            'verified_genuine'=> ['label' => 'Verified Genuine',              'color' => '#155724', 'bg' => '#d4edda'],
                            'verified_fraud'  => ['label' => 'Verified Fraud',                'color' => '#721c24', 'bg' => '#f8d7da'],
                        ];
                        $st = $statusLabels[$s['status']] ?? ['label' => ucfirst($s['status']), 'color' => '#333', 'bg' => '#eee'];
                        ?>
                        <span style="background:<?= $st['bg'] ?>; color:<?= $st['color'] ?>;
                                     padding:0.2rem 0.6rem; border-radius:4px; font-size:0.85rem; font-weight:500;">
                            <?= $st['label'] ?>
                        </span>
                    </td>
                </tr>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>