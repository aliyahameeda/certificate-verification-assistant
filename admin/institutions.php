<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$pageTitle = 'Institutions - ' . APP_NAME;
$institutions = $pdo->query('SELECT id, name, address, latitude, longitude FROM institutions ORDER BY name')->fetchAll();
$hideHomeLink = true;
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="page-title">Institutions</h1>

<div class="card">
    <p><a href="add-institution.php" class="btn btn-primary">Add Institution</a></p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Coordinates</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($institutions)): ?>
                    <tr><td colspan="3" class="empty-state">No institutions. Add one to create verification tasks.</td></tr>
                <?php else: ?>
                    <?php foreach ($institutions as $i): ?>
                        <tr>
                            <td><?= htmlspecialchars($i['name']) ?></td>
                            <td><?= htmlspecialchars($i['address']) ?></td>
                            <td><?= $i['latitude'] && $i['longitude'] ? htmlspecialchars($i['latitude'] . ', ' . $i['longitude']) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
