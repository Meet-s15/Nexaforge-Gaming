<?php
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Handle order details view
$order_details = null;
$order_items = [];
if (isset($_GET['order_id'])) {
    $order_id = (int)$_GET['order_id'];
    $order_details = $conn->query("
        SELECT o.*, u.username, u.email
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = $order_id AND o.user_id = $user_id
    ")->fetch_assoc();
    
    if ($order_details) {
        $order_items = $conn->query("
            SELECT oi.*, i.name, i.image, i.category
            FROM order_items oi
            LEFT JOIN items i ON oi.item_id = i.id
            WHERE oi.order_id = $order_id
        ");
    }
}

// Get user's orders with items
$orders = $conn->query("
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           SUM(oi.quantity * oi.price) as total_amount
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = $user_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
");

// Get user's tournament registrations
$registrations = $conn->query("
    SELECT tr.*, t.name as tournament_name, t.game, t.start_date, t.status as tournament_status
    FROM tournament_registrations tr
    LEFT JOIN tournaments t ON tr.tournament_id = t.id
    WHERE tr.user_id = $user_id
    ORDER BY tr.registration_date DESC
");

$page_title = "My Orders & Registrations";
include 'includes/header.php';
?>

<style>
.orders-container { max-width: 1200px; margin: 40px auto; padding: 20px; }
.orders-header { text-align: center; margin-bottom: 50px; }
.orders-title { font-size: 48px; font-weight: 900; background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 20px; }
.orders-subtitle { color: var(--muted); font-size: 18px; }
.tab-container { margin-bottom: 40px; }
.tab-buttons { display: flex; gap: 15px; justify-content: center; margin-bottom: 30px; }
.tab-btn { background: var(--bg-dark); border: 2px solid var(--line); color: var(--muted); padding: 15px 30px; border-radius: 15px; cursor: pointer; transition: all 0.3s ease; font-weight: 600; }
.tab-btn.active { background: var(--primary); color: #06111c; border-color: var(--primary); }
.tab-content { display: none; }
.tab-content.active { display: block; }
.order-card { background: linear-gradient(135deg, rgba(34,197,94,0.08), rgba(6,182,212,0.04)); border: 2px solid var(--line); border-radius: 24px; overflow: hidden; transition: all 0.4s ease; margin-bottom: 25px; }
.order-card:hover { transform: translateY(-10px); border-color: var(--primary); box-shadow: 0 30px 60px rgba(34,197,94,0.3); }
.order-header { background: var(--bg-card); padding: 25px; border-bottom: 1px solid var(--line); }
.order-info { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
.order-id { font-size: 24px; font-weight: 900; color: #fff; }
.order-date { color: var(--muted); }
.order-status { padding: 10px 20px; border-radius: 20px; font-size: 14px; font-weight: 700; text-transform: uppercase; }
.status-pending { background: rgba(245,158,11,0.2); color: #f59e0b; }
.status-processing { background: rgba(6,182,212,0.2); color: #06b6d4; }
.status-shipped { background: rgba(34,197,94,0.2); color: #22c55e; }
.status-delivered { background: rgba(16,185,129,0.2); color: #10b981; }
.status-cancelled { background: rgba(239,68,68,0.2); color: #ef4444; }
.order-details { padding: 25px; }
.delivery-info { background: var(--bg-dark); padding: 20px; border-radius: 15px; margin-bottom: 25px; }
.delivery-info h4 { color: var(--primary); margin-bottom: 15px; }
.delivery-info p { color: var(--muted); margin: 8px 0; }
.order-total { background: linear-gradient(135deg, var(--primary), var(--accent)); padding: 20px; border-radius: 15px; text-align: center; }
.total-amount { font-size: 32px; font-weight: 900; color: #06111c; }
.total-label { color: #06111c; font-weight: 600; margin-top: 5px; }
.registration-card { background: linear-gradient(135deg, rgba(34,197,94,0.08), rgba(6,182,212,0.04)); border: 2px solid var(--line); border-radius: 24px; overflow: hidden; transition: all 0.4s ease; margin-bottom: 25px; }
.registration-card:hover { transform: translateY(-10px); border-color: var(--primary); box-shadow: 0 30px 60px rgba(34,197,94,0.3); }
.registration-header { background: var(--bg-card); padding: 25px; border-bottom: 1px solid var(--line); }
.registration-info { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
.registration-title { font-size: 24px; font-weight: 900; color: #fff; }
.registration-date { color: var(--muted); }
.registration-status { padding: 10px 20px; border-radius: 20px; font-size: 14px; font-weight: 700; text-transform: uppercase; }
.status-registered { background: rgba(245,158,11,0.2); color: #f59e0b; }
.status-confirmed { background: rgba(34,197,94,0.2); color: #22c55e; }
.status-cancelled { background: rgba(239,68,68,0.2); color: #ef4444; }
.registration-details { padding: 25px; }
.tournament-info { background: var(--bg-dark); padding: 20px; border-radius: 15px; margin-bottom: 25px; }
.tournament-info h4 { color: var(--primary); margin-bottom: 15px; }
.tournament-info p { color: var(--muted); margin: 8px 0; }
.empty-state { text-align: center; padding: 80px 20px; color: var(--muted); }
.empty-state h3 { font-size: 32px; margin-bottom: 20px; color: var(--accent); }
.btn-primary { background: linear-gradient(135deg, var(--primary), var(--accent)); color: #06111c; padding: 15px 30px; border-radius: 15px; text-decoration: none; font-weight: 700; transition: all 0.3s ease; display: inline-block; }
.btn-primary:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(34,197,94,0.4); }
.items-grid { display: grid; gap: 15px; }
.item-card { background: var(--bg-dark); border: 1px solid var(--line); padding: 20px; border-radius: 15px; display: flex; align-items: center; gap: 20px; transition: all 0.3s ease; }
.item-card:hover { border-color: var(--primary); transform: translateY(-3px); }
.item-image { flex-shrink: 0; }
.item-info { flex: 1; }
.item-name { font-weight: 700; color: #fff; margin-bottom: 5px; }
.item-category { color: var(--accent); font-size: 14px; margin-bottom: 5px; }
.item-price { color: var(--muted); font-size: 14px; }
.item-total { font-weight: 900; color: var(--primary); font-size: 18px; }
.timeline { position: relative; padding-left: 30px; }
.timeline-item { position: relative; margin-bottom: 30px; }
.timeline-dot { width: 16px; height: 16px; background: var(--primary); border-radius: 50%; position: absolute; left: -30px; top: 5px; }
.timeline-content { background: var(--bg-dark); padding: 15px; border-radius: 10px; border: 1px solid var(--line); }
.timeline-title { font-weight: 700; color: #fff; margin-bottom: 5px; }
.timeline-date { color: var(--muted); font-size: 14px; }
.timeline-item.completed .timeline-dot { background: var(--primary); }
.timeline-item.completed .timeline-content { border-color: var(--primary); }
</style>

<div class="orders-container">
    <div class="orders-header">
        <?php if ($order_details): ?>
            <a href="user_orders.php" style="color: var(--primary); text-decoration: none; margin-bottom: 20px; display: inline-block;">
                &larr; Back to All Orders
            </a>
        <?php endif; ?>
        <h1 class="orders-title"><?= $order_details ? 'Order Details' : 'My Orders & Registrations' ?></h1>
        <p class="orders-subtitle"><?= $order_details ? 'Complete order information and tracking' : 'Track your orders and tournament registrations' ?></p>
    </div>

    <div class="tab-container">
        <div class="tab-buttons">
            <button class="tab-btn active" onclick="showTab('orders')">Orders (<?= $orders->num_rows ?>)</button>
            <button class="tab-btn" onclick="showTab('registrations')">Tournament Registrations (<?= $registrations->num_rows ?>)</button>
        </div>

        <!-- Order Details View (if order_id is set) -->
        <?php if ($order_details): ?>
            <div class="order-details-view">
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <div class="order-id">Order #<?= $order_details['id'] ?></div>
                            <div class="order-date"><?= date('M j, Y H:i', strtotime($order_details['created_at'])) ?></div>
                        </div>
                        <div class="order-status status-<?= strtolower($order_details['status']) ?>">
                            <?= $order_details['status'] ?>
                        </div>
                    </div>
                    
                    <div class="order-details">
                        <div class="delivery-info">
                            <h4>Delivery Information</h4>
                            <p><strong>Name:</strong> <?= e($order_details['full_name']) ?></p>
                            <p><strong>Phone:</strong> <?= e($order_details['phone']) ?></p>
                            <p><strong>Address:</strong> <?= e($order_details['address']) ?></p>
                            <p><strong>Payment Method:</strong> <?= $order_details['payment_method'] ?></p>
                        </div>
                        
                        <div class="order-total">
                            <div class="total-amount">Rs. <?= number_format($order_details['total_amount'], 2) ?></div>
                            <div class="total-label">Total Amount</div>
                        </div>
                    </div>
                </div>
                
                <div class="section-card" style="margin-top: 20px;">
                    <h3 style="color: var(--primary); margin-bottom: 20px;">Order Items</h3>
                    <div class="items-grid">
                        <?php while ($item = $order_items->fetch_assoc()): ?>
                            <div class="item-card">
                                <div class="item-image">
                                    <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 10px;">
                                </div>
                                <div class="item-info">
                                    <div class="item-name"><?= e($item['name']) ?></div>
                                    <div class="item-category"><?= e($item['category']) ?></div>
                                    <div class="item-price">Rs. <?= number_format($item['price'], 2) ?> x <?= $item['quantity'] ?></div>
                                </div>
                                <div class="item-total">
                                    Rs. <?= number_format($item['price'] * $item['quantity'], 2) ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                
                <div class="order-timeline" style="margin-top: 30px;">
                    <h3 style="color: var(--primary); margin-bottom: 20px;">Order Timeline</h3>
                    <div class="timeline">
                        <div class="timeline-item completed">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <div class="timeline-title">Order Placed</div>
                                <div class="timeline-date"><?= date('M j, Y H:i', strtotime($order_details['created_at'])) ?></div>
                            </div>
                        </div>
                        <?php if ($order_details['status'] != 'Pending'): ?>
                        <div class="timeline-item completed">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <div class="timeline-title">Processing</div>
                                <div class="timeline-date">Order is being processed</div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($order_details['status'] == 'Shipped' || $order_details['status'] == 'Delivered'): ?>
                        <div class="timeline-item completed">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <div class="timeline-title">Shipped</div>
                                <div class="timeline-date">Order has been shipped</div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($order_details['status'] == 'Delivered'): ?>
                        <div class="timeline-item completed">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <div class="timeline-title">Delivered</div>
                                <div class="timeline-date">Order delivered successfully</div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
        <!-- Orders List View -->
        <div id="orders-tab" class="tab-content active">
            <?php if ($orders->num_rows > 0): ?>
                <?php while ($order = $orders->fetch_assoc()): ?>
                    <div class="order-card" style="cursor: pointer;" onclick="window.location='user_orders.php?order_id=<?= $order['id'] ?>'">
                        <div class="order-header">
                            <div>
                                <div class="order-id">Order #<?= $order['id'] ?></div>
                                <div class="order-date"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></div>
                            </div>
                            <div class="order-status status-<?= strtolower($order['status']) ?>">
                                <?= $order['status'] ?>
                            </div>
                        </div>
                        
                        <div class="order-details">
                            <div class="delivery-info">
                                <h4>Order Information</h4>
                                <p><strong>Items:</strong> <?= $order['item_count'] ?></p>
                                <p><strong>Payment Method:</strong> <?= $order['payment_method'] ?></p>
                                <p><strong>Order Date:</strong> <?= date('M j, Y H:i', strtotime($order['created_at'])) ?></p>
                            </div>
                            
                            <div class="order-total">
                                <div class="total-amount">Rs. <?= number_format($order['total_amount'], 2) ?></div>
                                <div class="total-label">Total Amount</div>
                            </div>
                        </div>
                        
                        <div style="text-align: center; margin-top: 15px;">
                            <span style="color: var(--accent); font-size: 14px;">Click to view details &rarr;</span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No Orders Yet</h3>
                    <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
                    <a href="catalog.php?type=game" class="btn-primary" style="margin-top: 30px;">Start Shopping</a>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Tournament Registrations Tab -->
        <div id="registrations-tab" class="tab-content">
            <?php if ($registrations->num_rows > 0): ?>
                <?php while ($reg = $registrations->fetch_assoc()): ?>
                    <div class="registration-card">
                        <div class="registration-header">
                            <div class="registration-info">
                                <div>
                                    <div class="registration-title"><?= e($reg['tournament_name']) ?></div>
                                    <div class="registration-date">Registered: <?= date('M j, Y H:i', strtotime($reg['registration_date'])) ?></div>
                                </div>
                                <div class="registration-status status-<?= strtolower($reg['status']) ?>">
                                    <?= $reg['status'] ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="registration-details">
                            <div class="tournament-info">
                                <h4>Tournament Details</h4>
                                <p><strong>Game:</strong> <?= e($reg['game']) ?></p>
                                <p><strong>Start Date:</strong> <?= date('M j, Y', strtotime($reg['start_date'])) ?></p>
                                <p><strong>Tournament Status:</strong> <?= $reg['tournament_status'] ?></p>
                                <p><strong>Registration Date:</strong> <?= date('M j, Y H:i', strtotime($reg['registration_date'])) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No Tournament Registrations</h3>
                    <p>You haven't registered for any tournaments yet. Check out available tournaments!</p>
                    <a href="tournaments.php" class="btn-primary" style="margin-top: 30px;">View Tournaments</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName + '-tab').classList.add('active');
    
    // Add active class to clicked button
    event.target.classList.add('active');
}
</script>

<?php include 'includes/footer.php'; ?>
