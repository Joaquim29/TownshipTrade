<?php
require_once '../php/config.php';
requireAdmin();

$db = getDB();

$totalUsers    = $db->query("SELECT COUNT(*) AS c FROM users WHERE role != 'super_admin'")->fetch_assoc()['c'];
$activeListings = $db->query("SELECT COUNT(*) AS c FROM products WHERE status='available'")->fetch_assoc()['c'];
$monthlyTx     = $db->query("SELECT COUNT(*) AS c FROM orders WHERE MONTH(created_at)=MONTH(NOW())")->fetch_assoc()['c'];
$flaggedItems  = $db->query("SELECT COUNT(*) AS c FROM flagged_items WHERE status='pending'")->fetch_assoc()['c'];

$flash = getFlash();
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TownshipTrade</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/admin.css" rel="stylesheet">
  
</head>
<body>

<div class="d-flex">
    <nav class="admin-sidebar bg-dark text-white p-3" style="min-height:100vh;width:220px;">
        <div class="text-center mb-4">
            <i class="fas fa-store fa-2x text-warning"></i>
            <h6 class="mt-2 text-warning">TownshipTrade.com.za</h6>
            <span class="badge bg-danger"><?= htmlspecialchars($_SESSION['user_role']) ?></span>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link text-white active">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="users.php" class="nav-link text-white">
                    <i class="fas fa-users me-2"></i>User Management
                </a>
            </li>
            <li class="nav-item">
                <a href="listings.php" class="nav-link text-white">
                    <i class="fas fa-list me-2"></i>Listings
                </a>
            </li>
            <li class="nav-item">
                <a href="moderation.php" class="nav-link text-white">
                    <i class="fas fa-flag me-2"></i>Moderation
                    <?php if ($flaggedItems > 0): ?>
                        <span class="badge bg-danger"><?= $flaggedItems ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="reports.php" class="nav-link text-white">
                    <i class="fas fa-chart-bar me-2"></i>Reports
                </a>
            </li>
            <li class="nav-item mt-3">
                <a href="../php/auth.php?action=logout" class="nav-link text-danger">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </li>
        </ul>
    </nav>

    <div class="flex-grow-1 p-4 bg-light">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4><i class="fas fa-th-large me-2"></i>Dashboard Overview</h4>
            <span class="text-muted">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></span>
        </div>

        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-3">
                    <i class="fas fa-users fa-2x text-primary mb-2"></i>
                    <h3 class="fw-bold"><?= $totalUsers ?></h3>
                    <p class="text-muted mb-0">Total Users</p>
                    <small class="text-success">today</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-3">
                    <i class="fas fa-th fa-2x text-success mb-2"></i>
                    <h3 class="fw-bold"><?= $activeListings ?></h3>
                    <p class="text-muted mb-0">Active Listings</p>
                    <small class="text-success">today</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-3">
                    <i class="fas fa-exchange-alt fa-2x text-warning mb-2"></i>
                    <h3 class="fw-bold">R<?= $monthlyTx ?></h3>
                    <p class="text-muted mb-0">Transactions (Month)</p>
                    <small class="text-muted">0</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center p-3">
                    <i class="fas fa-flag fa-2x text-danger mb-2"></i>
                    <h3 class="fw-bold"><?= $flaggedItems ?></h3>
                    <p class="text-muted mb-0">Flagged Items</p>
                    <small class="text-danger">Needs Review</small>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        <i class="fas fa-clock me-2 text-primary"></i>Recent Users
                    </div>
                    <div class="card-body p-0">
                        <a href="users.php" class="btn btn-primary m-3">
                            <i class="fas fa-users me-2"></i>Manage Users
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        <i class="fas fa-exclamation-triangle me-2 text-danger"></i>Flagged Items
                    </div>
                    <div class="card-body">
                        <?php if ($flaggedItems > 0): ?>
                            <div class="alert alert-warning">
                                <?= $flaggedItems ?> item(s) require moderation.
                            </div>
                            <a href="moderation.php" class="btn btn-danger">
                                <i class="fas fa-flag me-2"></i>Review Now
                            </a>
                        <?php else: ?>
                            <p class="text-success"><i class="fas fa-check-circle me-2"></i>No items flagged.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>