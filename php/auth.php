<?php
require_once 'config.php';

if (isset($_POST['action']) && $_POST['action'] === 'register') {
    $name     = sanitize($_POST['name']);
    $email    = sanitize($_POST['email']);
    $password = $_POST['password'];
    $phone    = sanitize($_POST['phone']);
    $township = sanitize($_POST['township']);
    $role     = sanitize($_POST['role']) === 'seller' ? 'seller' : 'buyer';

    $errors = [];
    if (empty($name))     $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';

    if (empty($errors)) {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Email already registered.']);
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare(
                "INSERT INTO users (name, email, password, phone, township, role)
                VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "ssssss",
                $name, $email, $hashedPassword, $phone, $township, $role
            );
            if ($stmt->execute()) {
                echo json_encode([
                    'status'  => 'success',
                    'message' => 'Registration successful! Please login.'
                ]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Registration failed.']);
            }
        }
        $db->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => implode(' ', $errors)]);
    }
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $email    = sanitize($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
        exit();
    }

    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT id, name, email, password, role, status, profile_image
        FROM users WHERE email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if ($user['status'] === 'suspended') {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Your account has been suspended. Contact support.'
            ]);
            exit();
        }

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];
            $_SESSION['user_image'] = $user['profile_image'];

            $redirect = in_array($user['role'], ['admin','super_admin','moderator'])
                ? 'admin/dashboard.php'
                : 'index.html';

            echo json_encode([
                'status'   => 'success',
                'message'  => 'Login successful!',
                'redirect' => SITE_URL . '/' . $redirect,
                'role'     => $user['role']
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid credentials.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
    }
    $db->close();
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: ' . SITE_URL . '/login.html');
    exit();
}
?>