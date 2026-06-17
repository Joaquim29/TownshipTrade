<?php
require_once 'config.php';

if (isset($_GET['action']) && $_GET['action'] === 'get_products') {
    $db       = getDB();
    $category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
    $search   = isset($_GET['search'])   ? sanitize($_GET['search'])   : '';
    $featured = isset($_GET['featured']) ? 1 : 0;

    $sql = "SELECT p.*, u.name AS seller_name, u.township,
                c.name AS category_name,
                COALESCE(AVG(r.rating), 0) AS avg_rating
            FROM products p
            JOIN users u ON p.seller_id = u.id
            JOIN categories c ON p.category_id = c.id
            LEFT JOIN reviews r ON r.seller_id = u.id
            WHERE p.status = 'available'";

    $params = [];
    $types  = '';

    if (!empty($category)) {
        $sql    .= " AND c.slug = ?";
        $params[] = $category;
        $types   .= 's';
    }
    if (!empty($search)) {
        $sql    .= " AND (p.title LIKE ? OR p.description LIKE ?)";
        $like    = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $types   .= 'ss';
    }
    if ($featured) {
        $sql .= " AND p.is_featured = 1";
    }

    $sql .= " GROUP BY p.id ORDER BY p.created_at DESC LIMIT 20";

    $stmt = $db->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result   = $stmt->get_result();
    $products = [];

    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }

    echo json_encode(['status' => 'success', 'data' => $products]);
    $db->close();
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'get_product') {
    $id = (int) $_GET['id'];
    $db = getDB();

    $db->query("UPDATE products SET views = views + 1 WHERE id = $id");

    $stmt = $db->prepare(
        "SELECT p.*, u.name AS seller_name, u.township, u.id AS seller_id,
                c.name AS category_name,
                COALESCE(AVG(r.rating), 0) AS avg_rating,
                COUNT(r.id) AS review_count
        FROM products p
        JOIN users u ON p.seller_id = u.id
        JOIN categories c ON p.category_id = c.id
        LEFT JOIN reviews r ON r.seller_id = u.id
        WHERE p.id = ?
        GROUP BY p.id"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        echo json_encode(['status' => 'success', 'data' => $result->fetch_assoc()]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
    }
    $db->close();
    exit();
}


if (isset($_POST['action']) && $_POST['action'] === 'create_product') {
    requireLogin();

    $title       = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $price       = (float) $_POST['price'];
    $category_id = (int)   $_POST['category_id'];
    $location    = sanitize($_POST['location']);
    $seller_id   = $_SESSION['user_id'];

    // Handle image upload
    $imageName = 'default-product.jpg';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed   = ['jpg','jpeg','png','webp'];
        $ext       = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $imageName = uniqid('prod_') . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . $imageName);
        }
    }

    $errors = [];
    if (empty($title))   $errors[] = 'Title is required.';
    if ($price <= 0)     $errors[] = 'Valid price is required.';
    if ($category_id <= 0) $errors[] = 'Category is required.';

    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare(
            "INSERT INTO products
            (seller_id, category_id, title, description, price, image, location)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "iissdss",
            $seller_id, $category_id, $title,
            $description, $price, $imageName, $location
        );

        if ($stmt->execute()) {
            echo json_encode([
                'status'  => 'success',
                'message' => 'Listing created successfully!',
                'id'      => $stmt->insert_id
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create listing.']);
        }
        $db->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => implode(' ', $errors)]);
    }
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    requireLogin();

    $seller_id   = (int) $_POST['seller_id'];
    $product_id  = (int) $_POST['product_id'];
    $rating      = (int) $_POST['rating'];
    $comment     = sanitize($_POST['comment']);
    $reviewer_id = $_SESSION['user_id'];

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid rating.']);
        exit();
    }

    $db   = getDB();
    $stmt = $db->prepare(
        "INSERT INTO reviews (reviewer_id, seller_id, product_id, rating, comment)
        VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iiiis", $reviewer_id, $seller_id, $product_id, $rating, $comment);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Review submitted!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to submit review.']);
    }
    $db->close();
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'flag_product') {
    requireLogin();

    $product_id  = (int) $_POST['product_id'];
    $reason      = sanitize($_POST['reason']);
    $reported_by = $_SESSION['user_id'];

    $db   = getDB();
    $stmt = $db->prepare(
        "INSERT INTO flagged_items (product_id, reported_by, reason) VALUES (?, ?, ?)"
    );
    $stmt->bind_param("iis", $product_id, $reported_by, $reason);

    if ($stmt->execute()) {
        // Update product status
        $db->query("UPDATE products SET status='flagged' WHERE id=$product_id");
        echo json_encode(['status' => 'success', 'message' => 'Item reported successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to report item.']);
    }
    $db->close();
    exit();
}
?>