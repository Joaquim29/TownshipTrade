<?php

$db2 = getDB();
$flaggedCount = $db2->query("SELECT COUNT(*) AS c FROM flagged_items WHERE status='pending'")
                    ->fetch_assoc()['c'];
$db2->close();
?>
<nav class="admin-sidebar bg-dark text-white p-3" style="min-height:100vh;width:220px;min-width:220px;">
    <div class="text-center mb-4">
        <i class="fas fa-store fa-2x text-warning"></i>
        <h6 class="mt-2 text-warning">TownshipTrade</h6>
        <span class="badge bg-danger"><?= htmlspecialchars($_SESSION['user_role']) ?></span>
    </div>
    <ul class="nav flex-column gap-1">
        <li><a href="dashboard.php" class="nav-link text-white">
            <i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
        <li><a href="users.php" class="nav-link text-white">
            <i class="fas fa-users me-2"></i>User Management</a></li>
        <li><a href="listings.php" class="nav-link text-white">
            <i class="fas fa-list me-2"></i>Listings</a></li>
        <li><a href="moderation.php" class="nav-link text-white">
            <i class="fas fa-flag me-2"></i>Moderation
            <?php if ($flaggedCount > 0): ?>
                <span class="badge bg-danger"><?= $flaggedCount ?></span>
            <?php endif; ?>
        </a></li>
        <li><a href="reports.php" class="nav-link text-white">
            <i class="fas fa-chart-bar me-2"></i>Reports</a></li>
        <li class="mt-3"><a href="../php/auth.php?action=logout" class="nav-link text-danger">
            <i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
    </ul>
</nav>