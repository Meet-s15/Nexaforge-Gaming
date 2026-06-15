<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$page_title = "My Cart";
include 'includes/header.php';

$stmt = $conn->prepare("
    SELECT cart.id AS cart_id, cart.quantity, items.*
    FROM cart
    JOIN items ON cart.item_id = items.id
    WHERE cart.user_id=?
    ORDER BY cart.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total = 0;
$gst_rate = 0.18; // 18% GST
?>

<section class="section">
  <div class="section-title">
    <h2>My Cart</h2>
    <a class="small" href="catalog.php?type=game">Continue Shopping</a>
  </div>

  <?php if ($result->num_rows > 0): ?>
    <div class="cart-layout-grid" style="margin-top: 20px;">
      <!-- Cart Items -->
      <div class="form-card">
        <form action="update_cart.php" method="post">
          <div class="cart-items">
            <?php while($row = $result->fetch_assoc()): 
              $sub = $row['price'] * $row['quantity'];
              $total += $sub;
            ?>
            <div class="cart-item" style="display: flex; gap: 20px; padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); align-items: center;">
              <img src="<?= e($row['image']) ?>" alt="" style="width: 100px; height: 100px; object-fit: cover; border-radius: 15px; border: 2px solid rgba(255,255,255,0.1);">
              
              <div style="flex: 1;">
                <h3 style="color: #fff; margin-bottom: 8px; font-size: 18px;"><?= e($row['name']) ?></h3>
                <p style="color: var(--text-muted); margin-bottom: 12px;"><?= e($row['category']) ?> | <?= e(ucfirst($row['item_type'])) ?></p>
                <div style="display: flex; gap: 20px; align-items: center;">
                  <div style="font-size: 24px; font-weight: 700; color: var(--primary);">₹<?= number_format($row['price'], 2) ?></div>
                  <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" onclick="updateQty(<?= (int)$row['cart_id'] ?>, -1)" style="width: 35px; height: 35px; border: 2px solid var(--primary); background: transparent; color: #fff; border-radius: 8px; cursor: pointer; font-size: 18px; font-weight: 700;">-</button>
                    <input type="number" id="qty_<?= (int)$row['cart_id'] ?>" name="qty[<?= (int)$row['cart_id'] ?>]" value="<?= (int)$row['quantity'] ?>" min="1" style="width: 50px; height: 35px; text-align: center; background: var(--bg-dark); border: 2px solid rgba(255,255,255,0.1); color: #fff; border-radius: 8px; font-size: 16px;">
                    <button type="button" onclick="updateQty(<?= (int)$row['cart_id'] ?>, 1)" style="width: 35px; height: 35px; border: 2px solid var(--primary); background: transparent; color: #fff; border-radius: 8px; cursor: pointer; font-size: 18px; font-weight: 700;">+</button>
                  </div>
                </div>
              </div>
              
              <div style="text-align: right;">
                <div style="font-size: 20px; font-weight: 700; color: var(--accent); margin-bottom: 10px;">₹<?= number_format($sub, 2) ?></div>
                <a href="remove_cart.php?id=<?= (int)$row['cart_id'] ?>" onclick="return confirm('Are you sure you want to remove this item?')" style="color: var(--rog-red); text-decoration: none; font-size: 14px; font-weight: 600;">Remove</a>
              </div>
            </div>
            <?php endwhile; ?>
          </div>
          
          <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-outline" style="width: 100%;">Update Cart</button>
          </div>
        </form>
      </div>

      <!-- Order Summary -->
      <div class="form-card" style="height: fit-content; position: sticky; top: 20px;">
        <h3 style="color: #fff; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid rgba(255,255,255,0.1);">Order Summary</h3>
        
        <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
          <span style="color: var(--text-muted);">Subtotal</span>
          <span style="color: #fff; font-weight: 600;">₹<?= number_format($total, 2) ?></span>
        </div>
        
        <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
          <span style="color: var(--text-muted);">GST (18%)</span>
          <span style="color: #fff; font-weight: 600;">₹<?= number_format($total * $gst_rate, 2) ?></span>
        </div>
        
        <div style="display: flex; justify-content: space-between; margin-bottom: 20px; padding-top: 15px; border-top: 2px solid rgba(255,255,255,0.1);">
          <span style="color: #fff; font-weight: 700; font-size: 18px;">Grand Total</span>
          <span style="color: var(--primary); font-weight: 900; font-size: 24px;">₹<?= number_format($total * (1 + $gst_rate), 2) ?></span>
        </div>
        
        <a href="checkout.php" class="btn btn-primary" style="width: 100%; text-align: center; display: block; padding: 15px; font-size: 18px; font-weight: 700;">Proceed to Checkout</a>
        
        <div style="margin-top: 20px; padding: 15px; background: rgba(34, 197, 94, 0.1); border: 1px solid var(--primary); border-radius: 10px;">
          <p style="color: var(--primary); font-size: 14px; text-align: center; margin: 0;">
            <strong>🎮 Free shipping on orders above ₹999</strong>
          </p>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="form-card" style="text-align: center; padding: 60px 20px;">
      <div style="font-size: 80px; margin-bottom: 20px;">🛒</div>
      <h3 style="color: #fff; margin-bottom: 15px;">Your cart is empty</h3>
      <p style="color: var(--text-muted); margin-bottom: 25px;">Looks like you haven't added any items yet.</p>
      <a class="btn btn-primary" href="catalog.php?type=game" style="padding: 15px 40px;">Start Shopping</a>
    </div>
  <?php endif; ?>
</section>

<style>
.cart-item:last-child {
  border-bottom: none !important;
}

.cart-item:hover {
  background: rgba(255,255,255,0.02);
}

.btn-outline {
  background: transparent;
  border: 2px solid var(--primary);
  color: var(--primary);
  padding: 12px 24px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-outline:hover {
  background: var(--primary);
  color: #000;
}

.btn-primary {
  background: linear-gradient(135deg, var(--primary), var(--accent));
  color: #06111c;
  padding: 15px 30px;
  border: none;
  border-radius: 10px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-block;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 20px rgba(34, 197, 94, 0.3);
}

.form-card {
  background: var(--bg-card);
  border: 2px solid rgba(255,255,255,0.1);
  border-radius: 20px;
  padding: 30px;
}

@media (max-width: 768px) {
  .cart-item {
    flex-direction: column;
    text-align: center;
  }
  
  .cart-item img {
    width: 100%;
    height: 200px;
  }
}
</style>

<script>
function updateQty(cartId, change) {
  const input = document.getElementById('qty_' + cartId);
  let newValue = parseInt(input.value) + change;
  if (newValue < 1) newValue = 1;
  input.value = newValue;
}
</script>

<?php include 'includes/footer.php'; ?>