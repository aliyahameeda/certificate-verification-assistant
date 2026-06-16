<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Reports - ' . APP_NAME;

// Auto-fail tasks whose scheduled date has passed
$pdo->exec("
    UPDATE tasks 
    SET status = 'failed', updated_at = NOW()
    WHERE status = 'assigned' 
      AND scheduled_date < CURDATE()
");

$totalAssigned  = (int)$pdo->query('SELECT COUNT(*) FROM task_assignments')->fetchColumn();
$totalCompleted = (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status IN ('completed', 'verified')")->fetchColumn();
$totalFailed    = (int)$pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'failed'")->fetchColumn();
$genuineCases   = (int)$pdo->query("SELECT COUNT(*) FROM verification_results WHERE result = 'verified_genuine'")->fetchColumn();
$fraudCases     = (int)$pdo->query("SELECT COUNT(*) FROM verification_results WHERE result = 'verified_fraud'")->fetchColumn();

$stmt = $pdo->query("
    SELECT
        u.id AS officer_id,
        u.full_name AS officer_name,
        COALESCE(NULLIF(TRIM(u.district), ''), 'Unassigned') AS district,
        COUNT(ta.task_id) AS total_assigned,
        SUM(CASE WHEN t.status IN ('completed', 'verified') THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN t.status = 'failed' THEN 1 ELSE 0 END) AS failed
    FROM users u
    INNER JOIN task_assignments ta ON ta.officer_id = u.id
    INNER JOIN tasks t ON t.id = ta.task_id
    WHERE u.role = 'officer'
    GROUP BY u.id, u.full_name, u.district
    ORDER BY district ASC, u.full_name ASC
");
$officerRows = $stmt->fetchAll();

$byDistrict = [];
foreach ($officerRows as $row) {
    $byDistrict[$row['district']][] = $row;
}

$hideHomeLink = true;
require_once __DIR__ . '/../includes/header.php';

$inProgress     = max(0, $totalAssigned - $totalCompleted - $totalFailed);
$completionRate = $totalAssigned > 0 ? round(($totalCompleted / $totalAssigned) * 100) : 0;
$failRate       = $totalAssigned > 0 ? round(($totalFailed    / $totalAssigned) * 100) : 0;
$totalVerified  = $genuineCases + $fraudCases;
$fraudPct       = $totalVerified > 0 ? round(($fraudCases / $totalVerified) * 100) : 0;
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Sora:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">

<style>
/*
 * Palette — orange (#f07a20) + warm grays + white only.
 * No blue, green, red, purple anywhere.
 * --or-1: #f07a20  main orange
 * --or-2: #fff3e8  orange tint (backgrounds)
 * --or-3: #fde8cc  orange tint (borders/accents)
 * --g1:   #1a1a1a  near-black (headings, numbers)
 * --g2:   #555     dark gray (body text)
 * --g3:   #999     mid gray (labels, meta)
 * --g4:   #c8c3be  light gray (disabled, failed bars)
 * --g5:   #ede8e3  hairline borders
 * --g6:   #f7f5f2  page surface / stat bg
 * --wh:   #fff     white (cards)
 */

*, *::before, *::after { box-sizing: border-box; }

.rp {
    font-family: 'Inter', sans-serif;
    max-width: 1080px;
    margin: 0 auto;
    padding: 0 0 4rem;
    color: #1a1a1a;
}

/* ── Page header ─────────────────────────────── */
.rp-hdr {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid #ede8e3;
    margin-bottom: 2rem;
}
.rp-title {
    font-family: 'Sora', sans-serif;
    font-size: 22px;
    font-weight: 700;
    letter-spacing: -0.3px;
    color: #1a1a1a;
    margin: 0 0 4px;
}
.rp-sub {
    font-size: 12px;
    color: #999;
    margin: 0;
}
.rp-stamp {
    font-size: 11px;
    color: #999;
    display: flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
}
.rp-stamp i { color: #f07a20; font-size: 14px; }

/* ── KPI strip ───────────────────────────────── */
.kpi-strip {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    border: 1px solid #ede8e3;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 1.75rem;
    background: #ede8e3; /* gap colour */
    gap: 1px;
}
@media (max-width: 680px) {
    .kpi-strip { grid-template-columns: repeat(2, 1fr); }
}
.kpi {
    background: #fff;
    padding: 1.1rem 1rem 0.9rem;
    position: relative;
}
.kpi::after {
    content: '';
    position: absolute;
    bottom: 0; left: 0;
    height: 2px;
    width: var(--bar, 0%);
    background: #f07a20;
}
.kpi-label {
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    color: #c8c3be;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-label i { font-size: 14px; color: #e0dad4; }
.kpi-num {
    font-family: 'Sora', sans-serif;
    font-size: 30px;
    font-weight: 700;
    color: #1a1a1a;
    line-height: 1;
    margin-bottom: 6px;
}
.kpi-sub {
    font-size: 11px;
    color: #c8c3be;
}
.kpi-sub strong { color: #888; font-weight: 600; }

/* ── Charts ──────────────────────────────────── */
.charts-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 1.75rem;
}
@media (max-width: 600px) { .charts-row { grid-template-columns: 1fr; } }
.ch {
    background: #fff;
    border: 1px solid #ede8e3;
    border-radius: 12px;
    padding: 1.2rem 1.2rem 1rem;
}
.ch-title {
    font-size: 13px;
    font-weight: 600;
    color: #1a1a1a;
    margin: 0 0 2px;
}
.ch-sub {
    font-size: 11px;
    color: #c8c3be;
    margin: 0 0 1rem;
}
.ch-leg {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 16px;
    margin-top: 10px;
}
.ch-leg span {
    font-size: 11px;
    color: #999;
    display: flex;
    align-items: center;
    gap: 5px;
}
.leg-sq {
    width: 8px; height: 8px;
    border-radius: 2px;
    flex-shrink: 0;
}

/* ── District divider ────────────────────────── */
.dist-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 2rem 0 0.85rem;
}
.dist-label {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.9px;
    color: #f07a20;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 5px;
}
.dist-label i { font-size: 12px; }
.dist-rule {
    flex: 1;
    height: 1px;
    background: #ede8e3;
}
.dist-ct {
    font-size: 11px;
    color: #c8c3be;
    white-space: nowrap;
}

/* ── Officer card grid ───────────────────────── */
.og {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(255px, 1fr));
    gap: 10px;
}
.oc {
    background: #fff;
    border: 1px solid #ede8e3;
    border-radius: 12px;
    padding: 1rem 1.1rem;
    transition: border-color 0.15s;
}
.oc:hover { border-color: #f07a20; }

.oc-top {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 12px;
}
.oc-av {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: #f7f5f2;
    border: 1px solid #ede8e3;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 700;
    color: #bbb;
    flex-shrink: 0;
}
.oc-name { font-size: 13px; font-weight: 600; color: #1a1a1a; margin: 0; }
.oc-meta { font-size: 11px; color: #bbb; margin: 1px 0 0; }
.oc-badge {
    margin-left: auto;
    font-size: 10px;
    font-weight: 600;
    padding: 2px 9px;
    border-radius: 99px;
    border: 1px solid #ede8e3;
    color: #999;
    background: #f7f5f2;
    white-space: nowrap;
    flex-shrink: 0;
}
/* Only the "Top" badge gets orange — one accent, used sparingly */
.oc-badge.is-top {
    background: #fff3e8;
    color: #c45c00;
    border-color: #fde8cc;
}

.oc-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    margin-bottom: 10px;
}
.oc-stat {
    text-align: center;
    padding: 8px 4px;
    background: #f7f5f2;
    border-radius: 8px;
}
.oc-sv {
    font-family: 'Sora', sans-serif;
    font-size: 18px;
    font-weight: 700;
    color: #1a1a1a;
    line-height: 1;
}
.oc-sl {
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #bbb;
    margin-top: 2px;
}

/* Progress bar */
.pb-hdr {
    display: flex;
    justify-content: space-between;
    font-size: 10px;
    color: #bbb;
    margin-bottom: 4px;
}
.pb-pct { font-weight: 600; }
.pb-bg {
    height: 3px;
    background: #ede8e3;
    border-radius: 99px;
    overflow: hidden;
}
.pb-fill {
    height: 100%;
    border-radius: 99px;
    background: #f07a20;
}
/* Underperformers get a muted bar — still no red */
.pb-fill.is-low { background: #d1ccc8; }

/* ── Empty state ─────────────────────────────── */
.empty-box {
    text-align: center;
    padding: 3rem;
    border: 1px solid #ede8e3;
    border-radius: 12px;
    background: #f7f5f2;
    color: #bbb;
    font-size: 13px;
}
.empty-box i { font-size: 30px; display: block; margin-bottom: 8px; }

/* ── Back link ───────────────────────────────── */
.back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 2rem;
    font-size: 12px;
    font-weight: 500;
    color: #999;
    text-decoration: none;
    transition: color 0.15s;
}
.back-link:hover { color: #f07a20; }
.back-link i { font-size: 14px; }
</style>

<div class="rp">

  <!-- Page header -->
  <div class="rp-hdr">
    <div>
      <h1 class="rp-title">Officer Performance</h1>
      <p class="rp-sub">Task assignment, completion and verification — all districts</p>
    </div>
    <div class="rp-stamp">
      <i class="ti ti-calendar" aria-hidden="true"></i>
      Generated <?= date('d M Y') ?>
    </div>
  </div>

  <!-- KPI strip -->
  <div class="kpi-strip">

    <div class="kpi" style="--bar:100%;">
      <div class="kpi-label">
        Assigned <i class="ti ti-clipboard-list" aria-hidden="true"></i>
      </div>
      <div class="kpi-num"><?= $totalAssigned ?></div>
      <div class="kpi-sub">Total tasks issued</div>
    </div>

    <div class="kpi" style="--bar:<?= $completionRate ?>%;">
      <div class="kpi-label">
        Completed <i class="ti ti-circle-check" aria-hidden="true"></i>
      </div>
      <div class="kpi-num"><?= $totalCompleted ?></div>
      <div class="kpi-sub"><strong><?= $completionRate ?>%</strong> completion rate</div>
    </div>

    <div class="kpi" style="--bar:<?= $failRate ?>%; --bar-color:#c8c3be;">
      <div class="kpi-label">
        Failed <i class="ti ti-alert-circle" aria-hidden="true"></i>
      </div>
      <div class="kpi-num"><?= $totalFailed ?></div>
      <div class="kpi-sub"><strong><?= $failRate ?>%</strong> failure rate</div>
    </div>

    <?php $genuinePct = $totalVerified > 0 ? round(($genuineCases / $totalVerified) * 100) : 0; ?>
    <div class="kpi" style="--bar:<?= $genuinePct ?>%;">
      <div class="kpi-label">
        Genuine <i class="ti ti-shield-check" aria-hidden="true"></i>
      </div>
      <div class="kpi-num"><?= $genuineCases ?></div>
      <div class="kpi-sub">Verified genuine cases</div>
    </div>

    <div class="kpi" style="--bar:<?= $fraudPct ?>%;">
      <div class="kpi-label">
        Fraud <i class="ti ti-shield-exclamation" aria-hidden="true"></i>
      </div>
      <div class="kpi-num"><?= $fraudCases ?></div>
      <div class="kpi-sub"><strong><?= $fraudPct ?>%</strong> of verified</div>
    </div>

  </div>

  <!-- Charts -->
  <div class="charts-row">

    <div class="ch">
      <p class="ch-title">Task breakdown</p>
      <p class="ch-sub">Completion status across all officers</p>
      <div style="position:relative;height:170px;">
        <canvas id="taskDoughnut"
          role="img"
          aria-label="Task breakdown: completed <?= $totalCompleted ?>, failed <?= $totalFailed ?>, in-progress <?= $inProgress ?>">
          Completed: <?= $totalCompleted ?>, Failed: <?= $totalFailed ?>, In-progress: <?= $inProgress ?>.
        </canvas>
      </div>
      <div class="ch-leg">
        <span><span class="leg-sq" style="background:#f07a20;"></span>Completed <?= $totalCompleted ?></span>
        <span><span class="leg-sq" style="background:#d1ccc8;"></span>Failed <?= $totalFailed ?></span>
        <span><span class="leg-sq" style="background:#e8e3de;"></span>In-progress <?= $inProgress ?></span>
      </div>
    </div>

    <div class="ch">
      <p class="ch-title">Verification results</p>
      <p class="ch-sub">Genuine vs fraud across all cases</p>
      <div style="position:relative;height:170px;">
        <canvas id="verificationBar"
          role="img"
          aria-label="Verification: genuine <?= $genuineCases ?>, fraud <?= $fraudCases ?>">
          Genuine: <?= $genuineCases ?>, Fraud: <?= $fraudCases ?>.
        </canvas>
      </div>
    </div>

  </div>

  <!-- Officers by district -->
  <?php if (empty($byDistrict)): ?>
    <div class="empty-box">
      <i class="ti ti-database-off" aria-hidden="true"></i>
      No officer assignment data yet.
    </div>
  <?php else: ?>
    <?php foreach ($byDistrict as $district => $rows): ?>

      <div class="dist-row">
        <span class="dist-label">
          <i class="ti ti-map-pin" aria-hidden="true"></i>
          <?= htmlspecialchars($district) ?>
        </span>
        <div class="dist-rule"></div>
        <span class="dist-ct"><?= count($rows) ?> officer<?= count($rows) !== 1 ? 's' : '' ?></span>
      </div>

      <div class="og">
        <?php foreach ($rows as $r):
          $assigned    = (int)$r['total_assigned'];
          $completed   = (int)$r['completed'];
          $failed      = (int)$r['failed'];
          $successRate = $assigned > 0 ? round(($completed / $assigned) * 100, 1) : 0;
          $isLow       = $successRate < 40 && $assigned > 0;
          $words       = array_filter(explode(' ', trim($r['officer_name'])));
          $initials    = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice($words, 0, 2)));
        ?>
        <div class="oc">
          <div class="oc-top">
            <div class="oc-av"><?= htmlspecialchars($initials) ?></div>
            <div>
              <p class="oc-name"><?= htmlspecialchars($r['officer_name']) ?></p>
              <p class="oc-meta">Field Officer &middot; <?= htmlspecialchars($district) ?></p>
            </div>
            <?php if ($successRate >= 75): ?>
              <span class="oc-badge is-top">Top</span>
            <?php elseif ($isLow): ?>
              <span class="oc-badge">Review</span>
            <?php endif; ?>
          </div>

          <div class="oc-stats">
            <div class="oc-stat">
              <div class="oc-sv"><?= $assigned ?></div>
              <div class="oc-sl">Assigned</div>
            </div>
            <div class="oc-stat">
              <div class="oc-sv"><?= $completed ?></div>
              <div class="oc-sl">Done</div>
            </div>
            <div class="oc-stat">
              <div class="oc-sv"><?= $failed ?></div>
              <div class="oc-sl">Failed</div>
            </div>
          </div>

          <div class="pb-hdr">
            <span>Success rate</span>
            <span class="pb-pct"><?= $successRate ?>%</span>
          </div>
          <div class="pb-bg">
            <div class="pb-fill <?= $isLow ? 'is-low' : '' ?>"
                 style="width:<?= $successRate ?>%;"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    <?php endforeach; ?>
  <?php endif; ?>

  <a href="dashboard.php" class="back-link">
    <i class="ti ti-arrow-left" aria-hidden="true"></i> Back to Dashboard
  </a>

</div><!-- /.rp -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
(function () {
  const completed = <?= (int)$totalCompleted ?>;
  const failed    = <?= (int)$totalFailed ?>;
  const inprog    = <?= (int)$inProgress ?>;

  new Chart(document.getElementById('taskDoughnut'), {
    type: 'doughnut',
    data: {
      labels: ['Completed', 'Failed', 'In-progress'],
      datasets: [{
        data: [completed, failed, inprog],
        backgroundColor: ['#f07a20', '#d1ccc8', '#e8e3de'],
        borderWidth: 0,
        hoverOffset: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '72%',
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed}` } }
      }
    }
  });

  new Chart(document.getElementById('verificationBar'), {
    type: 'bar',
    data: {
      labels: ['Genuine', 'Fraud'],
      datasets: [{
        data: [<?= (int)$genuineCases ?>, <?= (int)$fraudCases ?>],
        backgroundColor: ['#f07a20', '#d1ccc8'],
        borderRadius: 5,
        borderSkipped: false
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { color: '#bbb', font: { size: 11 } } },
        y: {
          grid: { color: '#f0ebe6' },
          ticks: { color: '#bbb', precision: 0, font: { size: 11 } },
          beginAtZero: true
        }
      }
    }
  });
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
