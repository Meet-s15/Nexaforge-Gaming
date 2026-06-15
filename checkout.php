<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$page_title = "Checkout";
include 'includes/header.php';

$userStmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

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

$total = 0;
$items = [];
$gst_rate = 0.18; // 18% GST
while ($row = $cartRes->fetch_assoc()) {
    $rowTotal = $row['price'] * $row['quantity'];
    $total += $rowTotal;
    $items[] = $row;
}
$gst_amount = $total * $gst_rate;
$grand_total = $total + $gst_amount;

// Handle payment method selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    if ($_POST['payment_method'] === 'payment_simulation') {
        // Store checkout data in session
        $_SESSION['checkout_data'] = [
            'full_name' => $_POST['full_name'],
            'phone' => $_POST['phone'],
            'address' => $_POST['address']
        ];
        header("Location: payment_simulation.php");
        exit;
    }
}
?>

<section class="section">
  <div class="section-title">
    <h2>Checkout</h2>
  </div>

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

    <form action="place_order.php" method="post" onsubmit="return handleCheckoutSubmit(this);">
      <div class="form-row">
        <div>
          <label>Full Name</label>
          <input type="text" name="full_name" value="<?= e($user['name'] ?? '') ?>" required>
        </div>
        <div>
          <label>Phone</label>
          <input type="text" name="phone" value="<?= e($user['phone'] ?? '') ?>" required>
        </div>
      </div>

      <label>Address</label>
      <textarea name="address" required><?= e($user['address'] ?? '') ?></textarea>

      <label>Payment Method</label>
      <select name="payment_method">
        <option value="Cash on Delivery">Cash on Delivery</option>
        <option value="Online Payment (Demo)">Online Payment (Demo)</option>
        <option value="payment_simulation">Credit/Debit Card (Simulated)</option>
      </select>

      <div style="margin-top:16px">
        <button class="btn btn-primary" type="submit">Place Order</button>
      </div>
    </form>
  </div>
</section>

<script>
function handleCheckoutSubmit(form) {
    const paymentMethod = form.payment_method.value;
    if (paymentMethod === 'payment_simulation') {
        form.action = 'checkout.php';
    }
    return true;
}
</script>

<?php include 'includes/footer.php'; ?>