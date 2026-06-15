<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$page_title = "Subscription Plans";
include 'includes/header.php';

// Get current user subscription
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle subscription upgrade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upgrade_plan'])) {
    $plan_type = $_POST['plan_type'];
    
    // Calculate expiry date based on plan
    $expiry_date = date('Y-m-d');
    if ($plan_type === 'basic') {
        $expiry_date = date('Y-m-d', strtotime('+1 month'));
    } elseif ($plan_type === 'premium') {
        $expiry_date = date('Y-m-d', strtotime('+1 year'));
    }
    
    $update = $conn->prepare("UPDATE users SET plan_type = ?, plan_expiry = ?, subscription_status = 'active' WHERE id = ?");
    $update->bind_param("ssi", $plan_type, $expiry_date, $user_id);
    $update->execute();
    
    header("Location: subscriptions.php?upgraded=1");
    exit;
}
?>

<section class="section">
  <div class="section-title">
    <h2>Subscription Plans</h2>
    <p class="small">Choose the perfect plan for your gaming needs</p>
  </div>

  <?php if (isset($_GET['upgraded'])): ?>
    <div class="alert success">Subscription upgraded successfully!</div>
  <?php endif; ?>

  <div class="current-plan" style="margin-bottom: 30px; padding: 20px; background: var(--bg-card); border: 2px solid var(--primary); border-radius: 15px;">
    <h3 style="color: var(--primary);">Current Plan: <span style="font-size: 24px; font-weight: 900;"><?= strtoupper($user['plan_type'] ?? 'FREE') ?></span></h3>
    <p>Status: <?= strtoupper($user['subscription_status'] ?? 'ACTIVE') ?></p>
    <?php if (!empty($user['plan_expiry'])): ?>
      <p>Expires: <?= date('F j, Y', strtotime($user['plan_expiry'])) ?></p>
    <?php endif; ?>
  </div>

  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin-top: 30px;">
    <!-- Free Plan -->
    <div class="form-card" style="border: 2px solid rgba(255,255,255,0.1);">
      <h3 style="color: #fff; font-size: 28px; margin-bottom: 10px;">FREE</h3>
      <div style="font-size: 48px; font-weight: 900; color: var(--accent); margin-bottom: 20px;">₹0</div>
      <ul style="list-style: none; padding: 0; margin-bottom: 20px;">
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Basic catalog access</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Standard checkout</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Email support</li>
        <li style="padding: 10px 0; color: var(--text-muted);">✗ No discounts</li>
        <li style="padding: 10px 0; color: var(--text-muted);">✗ Priority support</li>
      </ul>
      <button class="btn btn-outline" disabled>Current Plan</button>
    </div>

    <!-- Basic Plan -->
    <div class="form-card" style="border: 2px solid var(--primary);">
      <div style="position: absolute; top: -15px; right: 20px; background: var(--primary); color: #000; padding: 5px 15px; font-weight: 700; font-size: 12px; border-radius: 20px;">POPULAR</div>
      <h3 style="color: var(--primary); font-size: 28px; margin-bottom: 10px;">BASIC</h3>
      <div style="font-size: 48px; font-weight: 900; color: var(--primary); margin-bottom: 20px;">₹299<span style="font-size: 18px; font-weight: 400; color: var(--text-muted);">/month</span></div>
      <ul style="list-style: none; padding: 0; margin-bottom: 20px;">
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Full catalog access</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ 5% discount on all orders</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Priority support</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Early access to new games</li>
        <li style="padding: 10px 0; color: var(--text-muted);">✗ No exclusive tournaments</li>
      </ul>
      <?php if (($user['plan_type'] ?? 'free') === 'basic'): ?>
        <button class="btn btn-primary" disabled>Current Plan</button>
      <?php else: ?>
        <form method="post">
          <input type="hidden" name="plan_type" value="basic">
          <button type="submit" name="upgrade_plan" class="btn btn-primary">Upgrade to Basic</button>
        </form>
      <?php endif; ?>
    </div>

    <!-- Premium Plan -->
    <div class="form-card" style="border: 2px solid var(--accent);">
      <h3 style="color: var(--accent); font-size: 28px; margin-bottom: 10px;">PREMIUM</h3>
      <div style="font-size: 48px; font-weight: 900; color: var(--accent); margin-bottom: 20px;">₹999<span style="font-size: 18px; font-weight: 400; color: var(--text-muted);">/year</span></div>
      <ul style="list-style: none; padding: 0; margin-bottom: 20px;">
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Everything in Basic</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ 15% discount on all orders</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ Exclusive tournament access</li>
        <li style="padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.1);">✓ VIP support 24/7</li>
        <li style="padding: 10px 0;">✓ Free shipping on all orders</li>
      </ul>
      <?php if (($user['plan_type'] ?? 'free') === 'premium'): ?>
        <button class="btn btn-primary" disabled>Current Plan</button>
      <?php else: ?>
        <form method="post">
          <input type="hidden" name="plan_type" value="premium">
          <button type="submit" name="upgrade_plan" class="btn btn-primary" style="background: var(--accent);">Upgrade to Premium</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
