<?php
require_once 'config.php';
requireLogin();

if (isset($_POST['action']) && $_POST['action'] === 'create_order') {
    $buyer_id      = $_SESSION['user_id'];
    $cart          = json_decode($_POST['cart'], true);
    $payment_method = sanitize($_POST['payment_method']);
    $total         = 0;

    foreach ($cart as $item) {
        $total += (float)$item['price'] * (int)$item['quantity'];
    }

    $db   = getDB();
    $stmt = $db->prepare(
        "INSERT INTO orders (buyer_id, total_amount, status, payment_method)
        VALUES (?, ?, 'escrow', ?)"
    );
    $stmt->bind_param("ids", $buyer_id, $total, $payment_method);

    if ($stmt->execute()) {
        $order_id = $stmt->insert_id;

        foreach ($cart as $item) {
            $product_id = (int)$item['id'];
            $quantity   = (int)$item['quantity'];
            $price      = (float)$item['price'];

            $itemStmt = $db->prepare(
                "INSERT INTO order_items (order_id, product_id, quantity, price)
                VALUES (?, ?, ?, ?)"
            );
            $itemStmt->bind_param("iiid", $order_id, $product_id, $quantity, $price);
            $itemStmt->execute();

            // Mark product as sold (C2C - single item)
            $db->query("UPDATE products SET status='sold' WHERE id=$product_id");
        }

        echo json_encode([
            'status'   => 'success',
            'message'  => 'Order placed! Payment held in escrow.',
            'order_id' => $order_id
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Order creation failed.']);
    }
    $db->close();
    exit();
}


if (isset($_POST['action']) && $_POST['action'] === 'confirm_delivery') {
    $order_id = (int)$_POST['order_id'];
    $buyer_id = $_SESSION['user_id'];
    $db       = getDB();

    $stmt = $db->prepare(
        "UPDATE orders SET status='completed' WHERE id=? AND buyer_id=? AND status='escrow'"
    );
    $stmt->bind_param("ii", $order_id, $buyer_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode([
            'status'  => 'success',
            'message' => 'Delivery confirmed! Payment released to seller.'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Could not confirm delivery.']);
    }
    $db->close();
    exit();
}


if (isset($_GET['action']) && $_GET['action'] === 'get_orders') {
    $user_id = $_SESSION['user_id'];
    $db      = getDB();

    $stmt = $db->prepare(
        "SELECT o.*, COUNT(oi.id) AS item_count
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        WHERE o.buyer_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];

    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    echo json_encode(['status' => 'success', 'data' => $orders]);
    $db->close();
    exit();
}
?>