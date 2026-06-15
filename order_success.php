<?php
require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$page_title = "Order Success";
include "includes/header.php";
?>

<style>
.success-container { max-width: 600px; margin: 80px auto; padding: 20px; text-align: center; }
.success-card { background: linear-gradient(135deg, rgba(34,197,94,0.1), rgba(6,182,212,0.05)); border: 2px solid var(--primary); border-radius: 24px; padding: 60px 40px; }
.success-title { font-size: 36px; font-weight: 900; color: var(--primary); margin-bottom: 20px; }
.success-message { font-size: 18px; color: var(--muted); margin-bottom: 40px; }
.action-buttons { display: flex; gap: 20px; justify-content: center; }
.btn-action { padding: 15px 30px; border-radius: 15px; font-weight: 700; text-decoration: none; transition: all 0.3s ease; }
.btn-primary { background: linear-gradient(135deg, var(--primary), var(--accent)); color: #06111c; }
.btn-secondary { background: transparent; border: 2px solid var(--primary); color: var(--primary); }
</style>

<div class="success-container">
    <div class="success-card">
        <h1 class="success-title">Order Placed Successfully!</h1>
        <p class="success-message">Thank you for your order. We will process it soon.</p>
        
        <div class="action-buttons">
            <a href="user_orders.php" class="btn-action btn-primary">View My Orders</a>
            <a href="catalog.php?type=game" class="btn-action btn-secondary">Continue Shopping</a>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>