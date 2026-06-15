<?php
require_once 'config/db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin-login.php");
    exit;
}

// Handle order status update
if (isset($_POST['update_order_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $order_id);
    $stmt->execute();
    
    header("Location: admin_panel_new.php?updated=1");
    exit;
}

// Handle tournament registration approval
if (isset($_POST['approve_registration'])) {
    $reg_id = (int)$_POST['reg_id'];
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE tournament_registrations SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $reg_id);
    $stmt->execute();
    
    header("Location: admin_panel_new.php?approved=1");
    exit;
}

// Handle subscription plan update
if (isset($_POST['update_subscription'])) {
    $user_id = (int)$_POST['user_id'];
    $plan_type = $_POST['plan_type'];
    $plan_expiry = $_POST['plan_expiry'];
    $subscription_status = $_POST['subscription_status'];
    
    $stmt = $conn->prepare("UPDATE users SET plan_type = ?, plan_expiry = ?, subscription_status = ? WHERE id = ?");
    $stmt->bind_param("sssi", $plan_type, $plan_expiry, $subscription_status, $user_id);
    $stmt->execute();
    
    header("Location: admin_panel_new.php?subscription_updated=1");
    exit;
}

// Handle Add Item
if (isset($_POST['add_item'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $category = trim($_POST['category']);
    $platform = trim($_POST['platform']);
    $item_type = $_POST['item_type'];
    
    // File upload logic
    $imagePath = 'assets/images/default.jpg'; // default placeholder
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $uploadDir = 'assets/images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $fileName = basename($_FILES['image']['name']);
        // Sanitize filename to prevent issues
        $fileName = preg_replace('/[^a-zA-Z0-9.\-_]/', '', $fileName);
        $targetPath = $uploadDir . time() . '_' . $fileName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $imagePath = $targetPath; // Path relative to root
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO items (name, description, price, stock, category, platform, image, item_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdissss", $name, $description, $price, $stock, $category, $platform, $imagePath, $item_type);
    $stmt->execute();
    
    header("Location: admin_panel_new.php?added=1");
    exit;
}

// Handle Delete Item
if (isset($_POST['delete_item'])) {
    $item_id = (int)$_POST['item_id'];
    $stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    header("Location: admin_panel_new.php?deleted=1");
    exit;
}

// Get dashboard stats
$total_games = $conn->query("SELECT COUNT(*) as count FROM items WHERE item_type='game'")->fetch_assoc()['count'];
$total_products = $conn->query("SELECT COUNT(*) as count FROM items WHERE item_type='product'")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$total_tournaments = $conn->query("SELECT COUNT(*) as count FROM tournaments")->fetch_assoc()['count'];
$total_registrations = $conn->query("SELECT COUNT(*) as count FROM tournament_registrations")->fetch_assoc()['count'];

// Get all inventory items
$inventory_items = $conn->query("SELECT * FROM items ORDER BY id DESC");

// Get pending orders
$pending_orders = $conn->query("
    SELECT o.*, u.username, u.email 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.status = 'Pending'
    ORDER BY o.created_at DESC
");

// Get recent user registrations
$recent_registrations = $conn->query("
    SELECT tr.*, t.name as tournament_name, t.game 
    FROM tournament_registrations tr
    LEFT JOIN tournaments t ON tr.tournament_id = t.id
    ORDER BY tr.registration_date DESC
");

// Get all orders with items
$all_orders = $conn->query("
    SELECT o.*, u.username, u.email,
           COUNT(oi.id) as item_count,
           SUM(oi.quantity * oi.price) as total_amount
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
");

// Get users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10");

// Get all users with subscription info for subscription management
$all_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

// Get recent user activities
$recent_activities = $conn->query("
    SELECT ua.*, u.name, u.email
    FROM user_activity ua
    LEFT JOIN users u ON ua.user_id = u.id
    ORDER BY ua.created_at DESC
    LIMIT 50
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ROG Admin Panel - NexaForge</title>
    <!-- Use existing styles and ROG overrides -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/rog_style.css">
    <style>
        .admin-container { max-width: 1400px; margin: 40px auto; padding: 20px; }
        
        /* Nav Admin specific styling using ROG theme */
        .nav-admin {
            background: rgba(15,17,21,0.9);
            border-bottom: 2px solid var(--rog-red);
            padding: 20px 0;
            margin-bottom: 30px;
            backdrop-filter: blur(10px);
        }
        .nav-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .brand-admin { font-family: var(--font-heading); font-size: 30px; font-weight: 900; color: #fff; text-decoration: none; text-shadow: 0 0 10px rgba(255,0,51,0.5); }
        .brand-admin span { color: var(--rog-red); }
        .nav-actions { display: flex; gap: 20px; align-items: center; }
        .welcome-text { color: var(--rog-text-muted); font-weight: 600; font-size: 16px; font-family: var(--font-heading); text-transform: uppercase;}
        
        .header-title { font-size: 48px; font-weight: 900; color: #fff; text-align: center; margin-bottom: 10px; text-shadow: 0 0 20px rgba(255,0,51,0.4); }
        .header-subtitle { text-align: center; color: var(--rog-red); font-family: var(--font-heading); margin-bottom: 40px; font-size: 18px; text-transform: uppercase; letter-spacing: 2px;}
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 50px; }
        .stat-card { text-align: center; padding: 30px; }
        .stat-number { font-size: 48px; font-weight: 900; color: var(--rog-red); font-family: var(--font-heading); margin-bottom: 8px; text-shadow: 0 0 15px rgba(255,0,51,0.5); }
        .stat-label { color: #fff; font-size: 14px; font-weight: 600; letter-spacing: 1px; font-family: var(--font-heading); text-transform: uppercase; }
        
        .section-card { padding: 40px; margin-bottom: 30px; }
        .section-title { color: var(--rog-red); font-size: 28px; margin-bottom: 30px; text-align: left; border-bottom: 2px solid rgba(255,0,51,0.3); padding-bottom: 10px; }
        
        .tab-container { margin-bottom: 30px; }
        .tab-buttons { display: flex; gap: 15px; justify-content: center; margin-bottom: 40px; flex-wrap: wrap; }
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeUp 0.5s ease-out; }
        
        .order-card, .data-row { padding: 25px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;}
        .order-id, .data-name { font-size: 20px; font-weight: 900; color: #fff; font-family: var(--font-heading); }
        .order-customer, .data-meta { color: var(--rog-text-muted); margin-top: 5px; font-size: 14px; }
        .order-amount, .data-amount { font-size: 24px; font-weight: 900; color: var(--rog-red); font-family: var(--font-heading); }
        
        .order-status { padding: 8px 15px; border-radius: 0; font-size: 12px; font-weight: 700; text-transform: uppercase; font-family: var(--font-heading); clip-path: polygon(5px 0, 100% 0, 100% calc(100% - 5px), calc(100% - 5px) 100%, 0 100%, 0 5px); }
        .status-pending { background: rgba(255,170,0,0.2); color: #ffaa00; border: 1px solid #ffaa00; }
        .status-processing { background: rgba(0,255,255,0.2); color: #00ffff; border: 1px solid #00ffff; }
        .status-shipped { background: rgba(0,255,0,0.2); color: #00ff00; border: 1px solid #00ff00; }
        .status-delivered { background: rgba(0,200,255,0.2); color: #00c8ff; border: 1px solid #00c8ff; }
        .status-cancelled { background: rgba(255,0,51,0.2); color: var(--rog-red); border: 1px solid var(--rog-red); }
        
        .form-select, .form-input, .form-textarea { 
            background: rgba(0,0,0,0.5); 
            border: 1px solid rgba(255,0,51,0.5); 
            color: #fff; 
            padding: 12px 15px; 
            border-radius: 0; 
            font-size: 14px; 
            font-family: var(--font-body);
            width: 100%;
        }
        .form-select:focus, .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--rog-red);
            box-shadow: 0 0 10px rgba(255,0,51,0.3);
        }
        
        .alert { padding: 15px; border-radius: 0; margin-bottom: 20px; text-align: center; font-weight: 700; font-family: var(--font-heading); border-left: 4px solid #00ff00; }
        .alert-success { background: rgba(0,255,0,0.1); color: #00ff00; }
        .alert-danger { background: rgba(255,0,51,0.1); color: var(--rog-red); border-left-color: var(--rog-red); }
        
        .empty-state { text-align: center; padding: 60px 20px; color: var(--rog-text-muted); }
        .empty-state h3 { font-size: 28px; margin-bottom: 20px; color: #fff; font-family: var(--font-heading); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: var(--rog-text-muted); text-transform: uppercase; font-size: 12px; letter-spacing: 1px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        /* Inventory Item layout */
        .inventory-item { display: flex; align-items: center; gap: 20px; }
        .inventory-img { width: 80px; height: 80px; object-fit: cover; border: 1px solid rgba(255,0,51,0.3); }
        
    </style>
</head>
<body>
    <nav class="nav-admin">
        <div class="nav-content">
            <a href="admin_panel_new.php" class="brand-admin">NEXAFORGE <span>COMMAND</span></a>
            <div class="nav-actions">
                <span class="welcome-text">ADMIN: <?= e($_SESSION['admin_name']) ?></span>
                <a href="admin_panel_new.php?logout=1" class="rog-btn">LOGOUT</a>
            </div>
        </div>
    </nav>

    <div class="admin-container">
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">SYSTEM UPDATE: Order status updated successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['approved'])): ?>
            <div class="alert alert-success">SYSTEM UPDATE: Tournament registration updated successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['added'])): ?>
            <div class="alert alert-success">SYSTEM UPDATE: New item added to inventory successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-danger">SYSTEM ALERT: Item permanently deleted from database.</div>
        <?php endif; ?>
        <?php if (isset($_GET['subscription_updated'])): ?>
            <div class="alert alert-success">SYSTEM UPDATE: User subscription updated successfully!</div>
        <?php endif; ?>

        <h1 class="header-title">COMMAND CENTER</h1>
        <p class="header-subtitle">Global System Overview & Management</p>

        <!-- Dashboard Stats -->
        <div class="stats-grid">
            <div class="stat-card rog-card">
                <div class="stat-number"><?= $total_games ?></div>
                <div class="stat-label">TOTAL GAMES</div>
            </div>
            <div class="stat-card rog-card">
                <div class="stat-number"><?= $total_products ?></div>
                <div class="stat-label">GEAR / PRODUCTS</div>
            </div>
            <div class="stat-card rog-card">
                <div class="stat-number"><?= $total_users ?></div>
                <div class="stat-label">ACTIVE USERS</div>
            </div>
            <div class="stat-card rog-card">
                <div class="stat-number"><?= $total_orders ?></div>
                <div class="stat-label">LIFETIME ORDERS</div>
            </div>
            <div class="stat-card rog-card">
                <div class="stat-number"><?= $total_tournaments ?></div>
                <div class="stat-label">TOURNAMENTS</div>
            </div>
            <div class="stat-card rog-card">
                <div class="stat-number"><?= $total_registrations ?></div>
                <div class="stat-label">ESPORTS REG.</div>
            </div>
        </div>

        <!-- Tab Navigation -->
        <div class="tab-container">
            <div class="tab-buttons">
                <button class="rog-btn active" onclick="showTab('inventory', this)">INVENTORY (<?= $inventory_items->num_rows ?>)</button>
                <button class="rog-btn" onclick="showTab('pending-orders', this)">PENDING ORDERS (<?= $pending_orders->num_rows ?>)</button>
                <button class="rog-btn" onclick="showTab('all-orders', this)">ALL ORDERS (<?= $all_orders->num_rows ?>)</button>
                <button class="rog-btn" onclick="showTab('registrations', this)">REGISTRATIONS (<?= $recent_registrations->num_rows ?>)</button>
                <button class="rog-btn" onclick="showTab('subscriptions', this)">SUBSCRIPTIONS (<?= $all_users->num_rows ?>)</button>
                <button class="rog-btn" onclick="showTab('activity', this)">ACTIVITY LOG (<?= $recent_activities->num_rows ?>)</button>
                <button class="rog-btn" onclick="showTab('users', this)">USERS (<?= $users->num_rows ?>)</button>
            </div>

            <!-- INVENTORY TAB (NEW) -->
            <div id="inventory-tab" class="tab-content active">
                <div class="section-card rog-card">
                    <h3 class="section-title">ADD NEW ITEM TO DATABASE</h3>
                    <form method="post" enctype="multipart/form-data">
                        <div class="grid-2">
                            <div class="form-group">
                                <label>Item Name</label>
                                <input type="text" name="name" class="form-input" required placeholder="e.g. Cyberpunk 2077">
                            </div>
                            <div class="form-group">
                                <label>Item Type</label>
                                <select name="item_type" class="form-select" required>
                                    <option value="game">Video Game</option>
                                    <option value="product">Gaming Gear/Product</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Category</label>
                                <input type="text" name="category" class="form-input" required placeholder="e.g. RPG, Headset, Mouse...">
                            </div>
                            <div class="form-group">
                                <label>Platform</label>
                                <input type="text" name="platform" class="form-input" required placeholder="e.g. PC, PS5, Universal...">
                            </div>
                            <div class="form-group">
                                <label>Price (₹)</label>
                                <input type="number" step="0.01" name="price" class="form-input" required placeholder="0.00">
                            </div>
                            <div class="form-group">
                                <label>Stock Quantity</label>
                                <input type="number" name="stock" class="form-input" required placeholder="100">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Product Image (Upload File)</label>
                            <input type="file" name="image" class="form-input" accept="image/*" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-textarea" rows="4" required placeholder="Enter item details..."></textarea>
                        </div>
                        <button type="submit" name="add_item" class="rog-btn rog-btn-primary">DEploY TO CATALOG</button>
                    </form>
                </div>

                <div class="section-card rog-card">
                    <h3 class="section-title">CURRENT INVENTORY</h3>
                    <?php if ($inventory_items->num_rows > 0): ?>
                        <div class="data-grid">
                            <?php while ($item = $inventory_items->fetch_assoc()): ?>
                                <div class="data-row rog-card">
                                    <div class="inventory-item">
                                        <img src="<?= e($item['image']) ?>" alt="" class="inventory-img">
                                        <div>
                                            <div class="data-name"><?= e($item['name']) ?></div>
                                            <div class="data-meta">Type: <?= strtoupper($item['item_type']) ?> | Platform: <?= e($item['platform']) ?> | Stock: <?= $item['stock'] ?></div>
                                            <div class="data-amount" style="font-size: 18px; margin-top: 5px;">₹<?= number_format($item['price'], 2) ?></div>
                                        </div>
                                    </div>
                                    <form method="post" onsubmit="return confirm('WARNING: Are you sure you want to permanently delete this item?');">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <button type="submit" name="delete_item" class="rog-btn" style="border-color: var(--rog-red); color: var(--rog-red);">DELETE</button>
                                    </form>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>DATABASE EMPTY</h3>
                            <p>No items found in the inventory system.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pending Orders Tab -->
            <div id="pending-orders-tab" class="tab-content">
                <div class="section-card rog-card">
                    <h3 class="section-title">PENDING ORDERS AWAITING ACTION</h3>
                    
                    <?php if ($pending_orders->num_rows > 0): ?>
                        <div class="data-grid">
                            <?php while ($order = $pending_orders->fetch_assoc()): ?>
                                <div class="order-card rog-card">
                                    <div>
                                        <div class="order-id">ORDER #<?= $order['id'] ?></div>
                                        <div class="order-customer">CUSTOMER: <?= e($order['username'] ?? 'Guest') ?></div>
                                        <div class="order-customer">EMAIL: <?= e($order['email'] ?? '') ?></div>
                                        <div class="order-customer">DATE: <?= date('M j, Y H:i', strtotime($order['created_at'])) ?></div>
                                        <div class="order-amount" style="margin-top: 10px;">Rs. <?= number_format($order['total_amount'], 2) ?></div>
                                    </div>
                                    
                                    <form method="post" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                                        <div class="order-status status-pending">PENDING</div>
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                        <select name="status" class="form-select" style="width: auto;">
                                            <option value="Processing">PROCESSING</option>
                                            <option value="Shipped">SHIPPED</option>
                                            <option value="Delivered">DELIVERED</option>
                                            <option value="Cancelled">CANCELLED</option>
                                        </select>
                                        <button type="submit" name="update_order_status" class="rog-btn rog-btn-primary">UPDATE</button>
                                    </form>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>NO ACTION REQUIRED</h3>
                            <p>All orders have been processed.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- All Orders Tab -->
            <div id="all-orders-tab" class="tab-content">
                <div class="section-card rog-card">
                    <h3 class="section-title">LIFETIME ORDER ARCHIVE</h3>
                    
                    <div class="data-grid">
                        <?php while ($order = $all_orders->fetch_assoc()): ?>
                            <div class="data-row rog-card">
                                <div>
                                    <div class="data-name">ORDER #<?= $order['id'] ?></div>
                                    <div class="data-meta">CUSTOMER: <?= e($order['username'] ?? 'Guest') ?> | EMAIL: <?= e($order['email'] ?? '') ?></div>
                                    <div class="data-meta"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?> - <?= $order['item_count'] ?> items</div>
                                </div>
                                <div style="text-align: right;">
                                    <div class="data-amount">Rs. <?= number_format($order['total_amount'], 2) ?></div>
                                    <div class="order-status status-<?= strtolower($order['status']) ?>" style="display: inline-block; margin-top: 5px;"><?= $order['status'] ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Registrations Tab -->
            <div id="registrations-tab" class="tab-content">
                <div class="section-card rog-card">
                    <h3 class="section-title">ESPORTS REGISTRATIONS</h3>
                    
                    <?php if ($recent_registrations->num_rows > 0): ?>
                        <div class="data-grid">
                            <?php while ($reg = $recent_registrations->fetch_assoc()): ?>
                                <div class="data-row rog-card">
                                    <div>
                                        <div class="data-name"><?= e($reg['tournament_name'] ?? 'Unknown Tournament') ?></div>
                                        <div class="data-meta">USER: <?= e($reg['username']) ?> | EMAIL: <?= e($reg['email']) ?></div>
                                        <div class="data-meta">REGISTERED: <?= date('M j, Y H:i', strtotime($reg['registration_date'])) ?></div>
                                    </div>
                                    
                                    <form method="post" style="display: flex; gap: 15px; align-items: center;">
                                        <div class="order-status status-<?= strtolower($reg['status']) ?>"><?= $reg['status'] ?></div>
                                        <input type="hidden" name="reg_id" value="<?= $reg['id'] ?>">
                                        <select name="status" class="form-select" style="width: auto;">
                                            <option value="Confirmed">CONFIRM</option>
                                        </select>
                                        <button type="submit" name="approve_registration" class="rog-btn rog-btn-primary">UPDATE</button>
                                    </form>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>NO REGISTRATIONS</h3>
                            <p>No active users in tournament queue.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Subscriptions Tab -->
            <div id="subscriptions-tab" class="tab-content">
                <div class="section-card rog-card">
                    <h3 class="section-title">USER SUBSCRIPTION MANAGEMENT</h3>
                    
                    <?php if ($all_users->num_rows > 0): ?>
                        <div class="data-grid">
                            <?php while ($user = $all_users->fetch_assoc()): ?>
                                <div class="data-row rog-card">
                                    <div>
                                        <div class="data-name"><?= e($user['name']) ?></div>
                                        <div class="data-meta">EMAIL: <?= e($user['email']) ?></div>
                                        <div class="data-meta">CURRENT PLAN: <span style="color: var(--rog-red); font-weight: 700;"><?= strtoupper($user['plan_type'] ?? 'FREE') ?></span></div>
                                        <div class="data-meta">STATUS: <?= strtoupper($user['subscription_status'] ?? 'ACTIVE') ?></div>
                                        <?php if (!empty($user['plan_expiry'])): ?>
                                            <div class="data-meta">EXPIRES: <?= date('M j, Y', strtotime($user['plan_expiry'])) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <form method="post" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <select name="plan_type" class="form-select" style="width: auto;">
                                            <option value="free" <?= ($user['plan_type'] ?? 'free') === 'free' ? 'selected' : '' ?>>FREE</option>
                                            <option value="basic" <?= ($user['plan_type'] ?? 'free') === 'basic' ? 'selected' : '' ?>>BASIC</option>
                                            <option value="premium" <?= ($user['plan_type'] ?? 'free') === 'premium' ? 'selected' : '' ?>>PREMIUM</option>
                                        </select>
                                        <input type="date" name="plan_expiry" class="form-input" style="width: auto;" value="<?= $user['plan_expiry'] ?? '' ?>" placeholder="Expiry Date">
                                        <select name="subscription_status" class="form-select" style="width: auto;">
                                            <option value="active" <?= ($user['subscription_status'] ?? 'active') === 'active' ? 'selected' : '' ?>>ACTIVE</option>
                                            <option value="expired" <?= ($user['subscription_status'] ?? 'active') === 'expired' ? 'selected' : '' ?>>EXPIRED</option>
                                            <option value="cancelled" <?= ($user['subscription_status'] ?? 'active') === 'cancelled' ? 'selected' : '' ?>>CANCELLED</option>
                                        </select>
                                        <button type="submit" name="update_subscription" class="rog-btn rog-btn-primary">UPDATE</button>
                                    </form>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>NO USERS</h3>
                            <p>No users found in the system.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Activity Log Tab -->
            <div id="activity-tab" class="tab-content">
                <div class="section-card rog-card">
                    <h3 class="section-title">USER ACTIVITY LOG</h3>
                    
                    <?php if ($recent_activities->num_rows > 0): ?>
                        <div class="data-grid">
                            <?php while ($activity = $recent_activities->fetch_assoc()): ?>
                                <div class="data-row rog-card">
                                    <div>
                                        <div class="data-name"><?= e($activity['name'] ?? 'Unknown User') ?></div>
                                        <div class="data-meta">EMAIL: <?= e($activity['email'] ?? 'N/A') ?></div>
                                        <div class="data-meta">ACTIVITY: <span style="color: var(--rog-red); font-weight: 700;"><?= strtoupper($activity['activity_type']) ?></span></div>
                                        <div class="data-meta"><?= e($activity['activity_description']) ?></div>
                                        <div class="data-meta">TIME: <?= date('M j, Y H:i:s', strtotime($activity['created_at'])) ?></div>
                                        <div class="data-meta">IP: <?= e($activity['ip_address']) ?></div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>NO ACTIVITY</h3>
                            <p>No user activities recorded yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Users Tab -->
            <div id="users-tab" class="tab-content">
                <div class="section-card rog-card">
                    <h3 class="section-title">SYSTEM USERS</h3>
                    
                    <div class="data-grid">
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <div class="data-row rog-card">
                                <div>
                                    <div class="data-name">USER: <?= e($user['username']) ?></div>
                                    <div class="data-meta">EMAIL: <?= e($user['email']) ?></div>
                                    <div class="data-meta">ACCESS GRANTED: <?= date('M j, Y', strtotime($user['created_at'])) ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName, btn) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-buttons .rog-btn').forEach(b => {
                b.style.borderColor = 'var(--rog-red)';
                b.style.color = '#fff';
                b.style.background = 'transparent';
            });
            
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Highlight active button
            btn.style.background = 'var(--rog-red)';
            btn.style.color = '#000';
            btn.style.boxShadow = '0 0 15px rgba(255,0,51,0.5)';
        }
        
        // Initialize active button state on load
        document.querySelector('.tab-buttons .rog-btn.active').style.background = 'var(--rog-red)';
        document.querySelector('.tab-buttons .rog-btn.active').style.color = '#000';
        document.querySelector('.tab-buttons .rog-btn.active').style.boxShadow = '0 0 15px rgba(255,0,51,0.5)';
    </script>
</body>
</html>
