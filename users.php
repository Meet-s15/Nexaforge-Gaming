<?php
require_once 'config/db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit;
}

// Handle delete user
if (isset($_GET['delete_user'])) {
    $user_id = (int)$_GET['delete_user'];
    $delete_stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $delete_stmt->bind_param("i", $user_id);
    if ($delete_stmt->execute()) {
        header("Location: users.php?deleted=1");
        exit;
    }
}

// Get all users
$users = $conn->query("SELECT id, username, email, created_at FROM users ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - NexaForge Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="nav" style="background: rgba(34,197,94,0.1); border-bottom: 2px solid var(--primary);">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center;">
            <a href="admin-dashboard.php" class="brand" style="color: var(--primary); font-weight: 900;">
                ⚡ NEXAFORGE ADMIN
            </a>
            <div style="display: flex; gap: 20px; align-items: center;">
                <span style="color: #fff;">Manage Users</span>
                <a href="admin-dashboard.php?logout=1" class="btn btn-small" style="background: var(--danger);">Logout</a>
            </div>
        </div>
    </nav>

    <main class="container section" style="margin-top: 40px;">
        <h2 style="color: var(--primary); margin-bottom: 30px;">👥 Manage Users</h2>
        
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert" style="background: var(--primary); color: #06111c; margin-bottom: 20px;">
                User deleted successfully!
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <h3>All Registered Users</h3>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                        <thead>
                            <tr style="background: var(--primary); color: #06111c;">
                                <th style="padding: 12px; text-align: left;">ID</th>
                                <th style="padding: 12px; text-align: left;">Username</th>
                                <th style="padding: 12px; text-align: left;">Email</th>
                                <th style="padding: 12px; text-align: left;">Registered</th>
                                <th style="padding: 12px; text-align: left;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = $users->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid var(--line);">
                                    <td style="padding: 12px;"><?= $user['id'] ?></td>
                                    <td style="padding: 12px; font-weight: 600;"><?= e($user['username']) ?></td>
                                    <td style="padding: 12px;"><?= e($user['email']) ?></td>
                                    <td style="padding: 12px;"><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                    <td style="padding: 12px;">
                                        <a href="users.php?delete_user=<?= $user['id'] ?>" 
                                           class="btn btn-small" 
                                           style="background: var(--danger);"
                                           onclick="return confirm('Are you sure you want to delete this user?')">
                                            🗑️ Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div style="margin-top: 30px;">
            <a href="admin-dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
        </div>
    </main>
</body>
</html>
