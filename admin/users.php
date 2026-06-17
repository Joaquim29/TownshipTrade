<?php
require_once '../php/config.php';
requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_POST['user_id'];
    $action = sanitize($_POST['action']);

    if ($action === 'suspend') {
        $db->query("UPDATE users SET status='suspended' WHERE id=$userId");
        setFlash('success', 'User suspended successfully.');
    } elseif ($action === 'activate') {
        $db->query("UPDATE users SET status='active' WHERE id=$userId");
        setFlash('success', 'User activated successfully.');
    } elseif ($action === 'delete') {
        $db->query("DELETE FROM users WHERE id=$userId AND role != 'super_admin'");
        setFlash('success', 'User deleted successfully.');
    } elseif ($action === 'update_role') {
        $role = sanitize($_POST['role']);
        $allowed = ['buyer','seller','moderator','admin'];
        if (in_array($role, $allowed)) {
            $stmt = $db->prepare("UPDATE users SET role=? WHERE id=?");
            $stmt->bind_param("si", $role, $userId);
            $stmt->execute();
            setFlash('success', 'User role updated.');
        }
    }
    header('Location: users.php');
    exit();
}

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$sql    = "SELECT * FROM users WHERE role != 'super_admin'";
if (!empty($search)) {
    $sql .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
}
$sql  .= " ORDER BY created_at DESC";
$users = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
$flash = getFlash();
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - TownshipTrade Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../css/admin.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="flex-grow-1 p-4 bg-light">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>
                        alert-dismissible fade show">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><i class="fas fa-users me-2"></i>User Management</h4>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus me-1"></i>Add User
            </button>
        </div>

        <form method="GET" class="mb-3">
            <div class="input-group" style="max-width:350px;">
                <input type="text" name="search" class="form-control"
                    placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-outline-secondary" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>#ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No users found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?= str_pad($user['id'], 3, '0', STR_PAD_LEFT) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-circle">
                                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                            </div>
                                            <?= htmlspecialchars($user['name']) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <?php
                                        $roleBadge = match($user['role']) {
                                            'seller'    => 'bg-success',
                                            'buyer'     => 'bg-primary',
                                            'moderator' => 'bg-info',
                                            'admin'     => 'bg-warning text-dark',
                                            default     => 'bg-secondary'
                                        };
                                        ?>
                                        <span class="badge <?= $roleBadge ?>">
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $user['status']==='active' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= ucfirst($user['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('Y-m-d', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            
                                            < class="btn btn-sm btn-outline-warning"
                                                    onclick="editRole(<?= $user['id'] ?>, '<?= $user['role'] ?>')"
                                                    title="Edit Role">
                                                <i class="fas fa-edit"></i>
                                                </button>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <input type="hidden" name="action"
                                                    value="<?= $user['status']==='active' ? 'suspend' : 'activate' ?>">
                                                <button class="btn btn-sm btn-outline-<?= $user['status']==='active' ? 'secondary' : 'success' ?>"
                                                        title="<?= $user['status']==='active' ? 'Suspend' : 'Activate' ?>">
                                                    <i class="fas fa-<?= $user['status']==='active' ? 'ban' : 'check' ?>"></i>
                                                    <button>
                                            <form method="POST" class="d-inline"
                                                onsubmit="return confirm('Delete this user?')">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 text-muted small">
                    Showing <?= count($users) ?> of 1,000 users
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update_role">
                <input type="hidden" name="user_id" id="editUserId">
                <div class="modal-header">
                    <h5 class="modal-title">Update User Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <select name="role" id="editUserRole" class="form-select">
                        <option value="buyer">Buyer</option>
                        <option value="seller">Seller</option>
                        <option value="moderator">Moderator</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update Role</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editRole(userId, currentRole) {
    document.getElementById('editUserId').value = userId;
    document.getElementById('editUserRole').value = currentRole;
    new bootstrap.Modal(document.getElementById('editRoleModal')).show();
}
</script>
</body>
</html>