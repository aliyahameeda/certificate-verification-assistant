<?php
$currentPage = basename($_SERVER['PHP_SELF']);
if (!defined('APP_NAME')) require_once __DIR__ . '/../config/config.php';
$current = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <?= $extraHead ?? '' ?>
</head>
<body>
    <header class="main-header">
        <div class="header-inner">
            <?php
                $isAdmin = ($current['role'] === 'admin');
                $isOfficer = ($current['role'] === 'officer');
                $isApplicant = ($current['role'] === 'applicant');
                $dashboardUrl = match($current['role']) {
                    'admin' => APP_URL . '/admin/dashboard.php',
                    'officer' => APP_URL . '/officer/dashboard.php',
                    'applicant' => APP_URL . '/applicant/dashboard.php',
                    default => APP_URL . '/index.php',
                };
            ?>
            <a href="<?= $dashboardUrl ?>" class="brand">
                <span class="brand-logo">
                    <img src="<?= APP_URL ?>/assets/images/logo.jpg" alt="Logo">
                </span>
                <span class="brand-title">
                    <span class="brand-title-main">Certificate Verification Assistant</span>
                    <span class="brand-title-sub"><?= htmlspecialchars(ucfirst($current['role'])) ?> Portal</span>
                </span>
            </a>

            <nav class="main-nav" aria-label="Main navigation">
                <button class="nav-toggle" type="button" aria-label="Toggle navigation">
                    ☰
                </button>
                <ul class="nav-links">
                <?php if ($isAdmin): ?>
    <li><a href="<?= APP_URL ?>/admin/dashboard.php">Dashboard</a></li>
    <li><a href="<?= APP_URL ?>/admin/institutions.php">Issuing Authorities</a></li>
    <li><a href="<?= APP_URL ?>/admin/all-submissions.php">All Submissions</a></li>
<?php elseif ($isOfficer): ?>
    <?php if ($currentPage != 'index.php' && $currentPage != 'register.php'): ?>
        <li><a href="<?= APP_URL ?>/officer/dashboard.php">Dashboard</a></li>
        <li><a href="<?= APP_URL ?>/officer/set-base-location.php">Set Base Location</a></li>
    <?php endif; ?>
<?php elseif ($isApplicant): ?>
    <?php if ($currentPage != 'index.php' && $currentPage != 'register.php'): ?>
        <li><a href="<?= APP_URL ?>/applicant/dashboard.php">Dashboard</a></li>
        <li><a href="<?= APP_URL ?>/applicant/submit-certificate.php">Submit Certificate</a></li>
    <?php endif; ?>
<?php endif; ?>
<?php if (empty($hideHomeLink)): ?>
    <li><a href="<?= APP_URL ?>/home.php">Home</a></li>
<?php endif; ?>
                    <li>
                        <span class="user-info">
                            <?= htmlspecialchars($current['full_name']) ?> (<?= ucfirst($current['role']) ?>)
                        </span>
                    </li>
                    <li>
                        <a href="<?= APP_URL ?>/logout.php" class="btn btn-outline">Logout</a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>
    <main class="main-content">
