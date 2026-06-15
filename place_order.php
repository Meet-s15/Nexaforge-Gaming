<?php
require_once "config/db.php";
require_once "config/activity_logger.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

$is_simulated = false;
if (isset($_SESSION['payment_status']) && $_SESSION['payment_status'] === 'Paid' && isset($_SESSION['checkout_data'])) {
    $full_name = trim($_SESSION['checkout_data']['full_name'] ?? '');
    $phone = trim($_SESSION['checkout_data']['phone'] ?? '');
    $address = trim($_SESSION['checkout_data']['address'] ?? '');
    $payment_method = trim($_SESSION['payment_method'] ?? 'Credit/Debit Card');
    $is_simulated = true;
    
    // Clear simulation flags
    unset($_SESSION['payment_status']);
    unset($_SESSION['checkout_data']);
    unset($_SESSION['payment_method']);
} else {
    $full_name = trim($_POST["full_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $payment_method = trim($_POST["payment_method"] ?? "Cash on Delivery");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" || $is_simulated) {
    if ($full_name === "" || $phone === "" || $address === "") {
        $error = "Please fill all required fields.";
    } else {
        $cartStmt = $conn->prepare("
            SELECT cart.quantity, items.*
            FROM cart
            JOIN items ON cart.item_id = items.id
            WHERE cart.user_id=?
        ");
        $cartStmt->bind_param("i", $user_id);
        $cartStmt->execute();
        $cartRes = $cartStmt->get_result();

        if ($cartRes->num_rows === 0) {
            header("Location: cart.php");
            exit;
        }

        $items = [];
        $total = 0;
        $gst_rate = 0.18; // 18% GST

        while ($row = $cartRes->fetch_assoc()) {
            $items[] = $row;
            $total += ($row["price"] * $row["quantity"]);
        }
        $gst_amount = $total * $gst_rate;
        $grand_total = $total + $gst_amount;

        $conn->begin_transaction();

        try {
            $insOrder = $conn->prepare("
                INSERT INTO orders (user_id, full_name, phone, address, payment_method, total_amount, gst_amount, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $insOrder->bind_param("issssdd", $user_id, $full_name, $phone, $address, $payment_method, $grand_total, $gst_amount);
            $insOrder->execute();

            $order_id = $conn->insert_id;

            $insItem = $conn->prepare("
                INSERT INTO order_items (order_id, item_id, item_name, price, quantity)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($items as $row) {
                $itemId = (int)$row["id"];
                $itemName = $row["name"];
                $price = (float)$row["price"];
                $qty = (int)$row["quantity"];

                $insItem->bind_param("iisdi", $order_id, $itemId, $itemName, $price, $qty);
                $insItem->execute();
            }

            $delCart = $conn->prepare("DELETE FROM cart WHERE user_id=?");
            $delCart->bind_param("i", $user_id);
            $delCart->execute();

            $conn->commit();

            // Log order activity
            logActivity($conn, $user_id, 'order_placed', "Placed order #{$order_id} with total ₹{$grand_total}", 'place_order.php');

            header("Location: order_success.php");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Order failed: " . $e->getMessage();
        }
    }
}

$page_title = "Checkout";
include "includes/header.php";
?>

<style>
.checkout-container { max-width: 800px; margin: 40px auto; padding: 20px; }
.checkout-form { background: var(--bg-card); border: 2px solid var(--line); border-radius: 20px; padding: 40px; }
.form-group { margin-bottom: 25px; }
.form-label { display: block; color: var(--accent); font-weight: 600; margin-bottom: 10px; }
.form-input { width: 100%; background: var(--bg-dark); border: 2px solid var(--line); color: #fff; padding: 15px; border-radius: 10px; font-size: 16px; }
.form-input:focus { outline: none; border-color: var(--primary); }
.form-select { width: 100%; background: var(--bg-dark); border: 2px solid var(--line); color: #fff; padding: 15px; border-radius: 10px; font-size: 16px; cursor: pointer; }
.btn-submit { background: linear-gradient(135deg, var(--primary), var(--accent)); color: #06111c; padding: 20px 40px; border: none; border-radius: 15px; font-weight: 700; font-size: 18px; cursor: pointer; transition: all 0.3s ease; }
.btn-submit:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(34,197,94,0.4); }
.error { background: rgba(239,68,68,0.2); color: var(--danger); padding: 15px; border-radius: 10px; margin-bottom: 20px; }
</style>

<div class="checkout-container">
    <h1 style="color: var(--primary); text-align: center; margin-bottom: 40px;">Checkout</h1>
    
    <?php if (isset($error)): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>
    
    <form method="post" class="checkout-form">
        <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" value="<?= e($full_name) ?>" class="form-input" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="text" name="phone" value="<?= e($phone) ?>" class="form-input" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Delivery Address</label>
            <textarea name="address" class="form-input" rows="4" required><?= e($address) ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-select">
                <option value="Cash on Delivery">Cash on Delivery</option>
                <option value="Online Payment (Demo)">Online Payment (Demo)</option>
            </select>
        </div>
        
        <button type="submit" class="btn-submit">Place Order</button>
    </form>
</div>

<?php include "includes/footer.php"; ?>