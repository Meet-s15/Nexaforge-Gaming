<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$page_title = "Payment Simulation";
include 'includes/header.php';

// Get cart total
$stmt = $conn->prepare("
    SELECT cart.quantity, items.*
    FROM cart
    JOIN items ON cart.item_id = items.id
    WHERE cart.user_id=?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cartRes = $stmt->get_result();

if ($cartRes->num_rows === 0) {
    header("Location: cart.php");
    exit;
}

$total = 0;
$items = [];
$gst_rate = 0.18;

while ($row = $cartRes->fetch_assoc()) {
    $rowTotal = $row['price'] * $row['quantity'];
    $total += $rowTotal;
    $items[] = $row;
}
$gst_amount = $total * $gst_rate;
$grand_total = $total + $gst_amount;

// Handle payment processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    $card_number = $_POST['card_number'];
    $card_name = $_POST['card_name'];
    $expiry = $_POST['expiry'];
    $cvv = $_POST['cvv'];
    
    // Simulate payment processing
    $payment_success = true;
    $error = '';
    
    // Basic validation
    if (strlen($card_number) !== 16 || !is_numeric($card_number)) {
        $payment_success = false;
        $error = 'Invalid card number';
    } elseif (strlen($cvv) !== 3 || !is_numeric($cvv)) {
        $payment_success = false;
        $error = 'Invalid CVV';
    }
    
    if ($payment_success) {
        // Simulate processing delay
        sleep(2);
        
        // Store payment info in session for order placement
        $_SESSION['payment_method'] = 'Credit/Debit Card';
        $_SESSION['payment_status'] = 'Paid';
        $_SESSION['transaction_id'] = 'TXN' . time() . rand(1000, 9999);
        
        header("Location: place_order.php");
        exit;
    }
}
?>

<section class="section">
  <div class="section-title">
    <h2>Payment Simulation</h2>
    <a class="small" href="checkout.php">Back to Checkout</a>
  </div>

  <div class="payment-layout-grid" style="margin-top: 20px;">
    <!-- Order Summary -->
    <div class="form-card">
      <h3>Order Summary</h3>
      <div class="table-wrap">
        <table>
          <tr>
            <th>Item</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Subtotal</th>
          </tr>
          <?php foreach($items as $it): ?>
            <tr>
              <td><?= e($it['name']) ?></td>
              <td><?= (int)$it['quantity'] ?></td>
              <td>₹<?= number_format($it['price'], 2) ?></td>
              <td>₹<?= number_format($it['price'] * $it['quantity'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
      <div style="margin-top:14px">
        <h3>Subtotal: ₹<?= number_format($total, 2) ?></h3>
        <p class="small">GST (18%): ₹<?= number_format($gst_amount, 2) ?></p>
        <h2 style="color:var(--primary)">Grand Total: ₹<?= number_format($grand_total, 2) ?></h2>
      </div>
    </div>

    <!-- Payment Form -->
    <div class="form-card">
      <h3>Payment Details</h3>
      
      <?php if (isset($error)): ?>
        <div class="alert error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label>Card Number</label>
          <input type="text" name="card_number" placeholder="1234 5678 9012 3456" maxlength="16" required 
                 style="letter-spacing: 2px; font-size: 18px;">
          <small class="small">Use any 16-digit number for simulation</small>
        </div>

        <div class="form-group">
          <label>Cardholder Name</label>
          <input type="text" name="card_name" placeholder="JOHN DOE" required>
        </div>

        <div class="form-row">
          <div>
            <label>Expiry Date</label>
            <input type="text" name="expiry" placeholder="MM/YY" maxlength="5" required>
          </div>
          <div>
            <label>CVV</label>
            <input type="password" name="cvv" placeholder="123" maxlength="3" required>
          </div>
        </div>

        <div class="form-group">
          <label>Payment Method</label>
          <select name="payment_type" required>
            <option value="credit">Credit Card</option>
            <option value="debit">Debit Card</option>
            <option value="netbanking">Net Banking</option>
          </select>
        </div>

        <div style="margin-top: 20px; padding: 15px; background: rgba(34, 197, 94, 0.1); border: 1px solid var(--primary); border-radius: 10px;">
          <p style="color: var(--primary); font-size: 14px;">
            <strong>🔒 Secure Payment Simulation</strong><br>
            This is a demo payment gateway. No actual charges will be made.
          </p>
        </div>

        <button type="submit" name="process_payment" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
          Pay ₹<?= number_format($grand_total, 2) ?>
        </button>
      </form>

      <div style="margin-top: 20px; text-align: center;">
        <p class="small" style="color: var(--text-muted);">
          <img src="https://img.icons8.com/color/48/visa.png" alt="Visa" style="width: 40px; vertical-align: middle; margin: 0 5px;">
          <img src="https://img.icons8.com/color/48/mastercard.png" alt="Mastercard" style="width: 40px; vertical-align: middle; margin: 0 5px;">
          <img src="https://img.icons8.com/color/48/rupay.png" alt="RuPay" style="width: 40px; vertical-align: middle; margin: 0 5px;">
        </p>
      </div>
    </div>
  </div>
</section>

<style>
.form-card {
  background: var(--bg-card);
  border: 2px solid var(--line);
  border-radius: 20px;
  padding: 30px;
}
.form-group {
  margin-bottom: 20px;
}
.form-group label {
  display: block;
  color: var(--accent);
  font-weight: 600;
  margin-bottom: 8px;
}
.form-group input, .form-group select {
  width: 100%;
  background: var(--bg-dark);
  border: 2px solid var(--line);
  color: #fff;
  padding: 12px;
  border-radius: 10px;
  font-size: 16px;
}
.form-group input:focus, .form-group select:focus {
  outline: none;
  border-color: var(--primary);
}
.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 15px;
}
</style>

<?php include 'includes/footer.php'; ?>
