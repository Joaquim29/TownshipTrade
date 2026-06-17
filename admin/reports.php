<?php
require_once '../php/config.php';
requireAdmin();

$db = getDB();

$monthlyStats = $db->query(
    "SELECT DATE_FORMAT(created_at, '%b %Y') AS month,
            COUNT(*) AS total_orders,
            SUM(total_amount) AS revenue
    FROM orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY DATE_FORMAT(created_at, '%Y-%m') ASC"
)->fetch_all(MYSQLI_ASSOC);


$topSellers = $db->query(
    "SELECT u.name, COUNT(p.id) AS listings,
            COALESCE(SUM(oi.price * oi.quantity), 0) AS sales
    FROM users u
    LEFT JOIN products p ON p.seller_id = u.id
    LEFT JOIN order_items oi ON oi.product_id = p.id
    WHERE u.role = 'seller'
    GROUP BY u.id
    ORDER BY sales DESC
    LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);


$categoryStats = $db->query(
    "SELECT c.name, COUNT(p.id) AS total_products
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY total_products DESC"
)->fetch_all(MYSQLI_ASSOC);

$db->close();

$months  = array_column($monthlyStats, 'month');
$revenue = array_column($monthlyStats, 'revenue');
$orders  = array_column($monthlyStats, 'total_orders');
$catNames = array_column($categoryStats, 'name');
$catCounts = array_column($categoryStats, 'total_products');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - TownshipTrade Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/admin.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="flex-grow-1 p-4 bg-light">
        <h4 class="mb-4"><i class="fas fa-chart-bar me-2 text-primary"></i>Reports &amp; Analytics</h4>

        <div class="row g-3 mb-4">
            <!-- Revenue Chart -->
            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        Monthly Revenue (Last 6 Months)
                    </div>
                    <div class="card-body">
                        <canvas id="revenueChart" height="120"></canvas>
                    </div>
                </div>
            </div>

            
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold">Listings by Category</div>
                    <div class="card-body">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Sellers -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">
                <i class="fas fa-trophy me-2 text-warning"></i>Top Sellers
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Seller</th>
                            <th>Total Listings</th>
                            <th>Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topSellers as $i => $seller): ?>
                        <tr>
                            <td>
                                <span class="badge <?= $i === 0 ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                                    #<?= $i + 1 ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($seller['name']) ?></td>
                            <td><?= $seller['listings'] ?></td>
                            <td class="text-success fw-bold">
                                R <?= number_format($seller['sales'], 2) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($topSellers)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No data yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>

new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($months ?: ['No data']) ?>,
        datasets: [{
            label: 'Revenue (R)',
            data:  <?= json_encode(array_map('floatval', $revenue ?: [0])) ?>,
            backgroundColor: 'rgba(26,122,74,0.7)',
            borderColor: '#1a7a4a',
            borderWidth: 1,
            borderRadius: 6
        }, {
            label: 'Orders',
            data:  <?= json_encode(array_map('intval', $orders ?: [0])) ?>,
            backgroundColor: 'rgba(245,166,35,0.7)',
            borderColor: '#f5a623',
            borderWidth: 1,
            borderRadius: 6,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
            y:  { beginAtZero: true, title: { display: true, text: 'Revenue (R)' } },
            y1: {
                beginAtZero: true,
                position: 'right',
                title: { display: true, text: 'Orders' },
                grid: { drawOnChartArea: false }
            }
        }
    }
});

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($catNames) ?>,
        datasets: [{
            data: <?= json_encode(array_map('intval', $catCounts)) ?>,
            backgroundColor: [
                '#1a7a4a','#f5a623','#0d6efd','#dc3545','#6c757d'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 12 } } }
        }
    }
});
</script>
</body>
</html>