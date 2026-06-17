<?php
require_once '../php/config.php';
requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId    = (int)$_POST['item_id'];
    $productId = (int)$_POST['product_id'];
    $action    = sanitize($_POST['action']);

    if ($action === 'dismiss') {
        $db->query("UPDATE flagged_items SET status='dismissed' WHERE id=$itemId");
        $db->query("UPDATE products SET status='available' WHERE id=$productId");
        setFlash('success', 'Report dismissed. Listing restored.');
    } elseif ($action === 'remove') {
        $db->query("UPDATE flagged_items SET status='reviewed' WHERE id=$itemId");
        $db->query("UPDATE products SET status='flagged' WHERE id=$productId");
        setFlash('success', 'Listing removed from marketplace.');
    }
    header('Location: moderation.php');
    exit();
}

$flagged = $db->query(
    "SELECT f.*, p.title, p.image, p.price, u.name AS seller_name
    FROM flagged_items f
    OIN products p ON f.product_id = p.id
    OIN users u ON p.seller_id = u.id
    HERE f.status = 'pending'
    ORDER BY f.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$flash = getFlash();
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderation - TownshipTrade Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/admin.css" rel="stylesheet"
</head>
<body>
<div class="d-flex">
    <?php include 'sidebar.php'; ?>
    <div class="flex-grow-1 p-4 bg-light">

        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <h4 class="mb-4"><i class="fas fa-flag me-2 text-danger"></i>Content Moderation</h4>

        <?php if (empty($flagged)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h5>All clear!</h5>
                <p class="text-muted">No items need moderation at this time.</p>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($flagged as $item): ?>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm border-start border-danger border-3">
                        <div class="card-body">
                            <div class="d-flex gap-3 mb-3">
                                <img src="../uploads/<?= htmlspecialchars($item['image'] ?? 'default-product.jpg') ?>"
                                    width="70" height="70"
                                    style="border-radius:8px;object-fit:cover;"
                                    alt="<?= htmlspecialchars($item['title']) ?>">
                                <div>
                                    <div class="fw-bold"><?= htmlspecialchars($item['title']) ?></div>
                                    <div class="text-muted small">
                                        Seller: <?= htmlspecialchars($item['seller_name']) ?>
                                    </div>
                                    <div class="text-success fw-bold">
                                        R <?= number_format($item['price'], 2) ?>
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-warning py-2 small mb-3">
                                <strong>Report Reason:</strong>
                                <?= htmlspecialchars($item['reason'] ?? 'No reason provided') ?>
                            </div>
                            <div class="d-flex gap-2">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="item_id"    value="<?= $item['id'] ?>">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <input type="hidden" name="action"     value="dismiss">
                                    <button class="btn btn-outline-success btn-sm">
                                        <i class="fas fa-check me-1"></i>Dismiss Report
                                    </button>
                                </form>
                                <form method="POST" class="d-inline"
                                    onsubmit="return confirm('Remove this listing?')">
                                    <input type="hidden" name="item_id"    value="<?= $item['id'] ?>">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <input type="hidden" name="action"     value="remove">
                                    <button class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash me-1"></i>Remove Listing
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>