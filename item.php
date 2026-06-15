<?php
require_once 'config/db.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM items WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();

if (!$item) {
    die("Item not found.");
}

$page_title = $item['name'];
include 'includes/header.php';

$similar = $conn->prepare("SELECT * FROM items WHERE item_type=? AND id<>? ORDER BY RAND() LIMIT 4");
$similar->bind_param("si", $item['item_type'], $id);
$similar->execute();
$similarRes = $similar->get_result();
?>

<section class="section">
  <div class="card rog-card" style="display:grid;grid-template-columns:1fr 1fr;gap:0;background:rgba(15,17,21,0.9);border:1px solid rgba(255,0,51,0.2);border-radius:0;">
    <div style="border-right: 2px solid var(--rog-red);">
      <img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>" style="width:100%;height:100%;object-fit:cover;min-height:350px">
    </div>
    <div class="card-body" style="padding: 40px;">
      <span class="badge" style="background: rgba(255,0,51,0.8); color: #fff; border-radius: 0; clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);"><?= e(ucfirst($item['item_type'])) ?></span>
      <h2 style="font-family: var(--font-heading); color: #fff; text-transform: uppercase; margin-top: 15px; font-size: 32px;"><?= e($item['name']) ?></h2>
      <p class="small" style="color: var(--rog-text-muted);"><b>Category:</b> <?= e($item['category']) ?></p>
      <p class="small" style="color: var(--rog-text-muted);"><b>Platform:</b> <?= e($item['platform']) ?></p>
      <p style="margin: 20px 0; line-height: 1.6; font-size: 16px;"><?= e($item['description']) ?></p>
      <p class="price" style="color: var(--rog-red); font-size: 36px; font-family: var(--font-heading); text-shadow: 0 0 15px rgba(255,0,51,0.3);">₹<?= number_format($item['price'], 2) ?></p>
      <p class="small" style="color: var(--rog-text-muted); font-weight: bold;">Stock: <?= (int)$item['stock'] ?></p>

      <div style="display:flex;gap:15px;flex-wrap:wrap;margin-top:25px">
        <a class="rog-btn rog-btn-primary" href="add_to_cart.php?id=<?= (int)$item['id'] ?>" style="flex: 1; text-align: center;">ADD TO CART</a>
        <a class="rog-btn" href="catalog.php?type=<?= e($item['item_type']) ?>" style="flex: 1; text-align: center;">BACK</a>
      </div>

      <?php if (!isset($_SESSION['user_id'])): ?>
        <p class="small" style="margin-top:20px; color: #ffaa00;">⚠️ Add to cart ke liye login zaroori hai.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="section-title">
    <h2 style="font-family: var(--font-heading); color: var(--rog-red); text-transform: uppercase;">Similar Items</h2>
  </div>
  <div class="grid">
    <?php while($s = $similarRes->fetch_assoc()): ?>
      <div class="card rog-card" style="background: rgba(15,17,21,0.9); border: 1px solid rgba(255,0,51,0.2); border-radius: 0;">
        <div class="card-img-wrapper" style="border-radius: 0; border-bottom: 2px solid var(--rog-red);">
            <img src="<?= e($s['image']) ?>" alt="<?= e($s['name']) ?>">
        </div>
        <div class="card-body" style="background: transparent;">
          <h3 style="font-family: var(--font-heading); text-transform: uppercase; color: #fff; margin-bottom: 10px;"><?= e($s['name']) ?></h3>
          <div class="price" style="color: var(--rog-red); font-family: var(--font-heading);">₹<?= number_format($s['price'], 2) ?></div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
            <a class="rog-btn" style="flex:1; padding: 8px; font-size: 12px;" href="item.php?id=<?= (int)$s['id'] ?>">DETAILS</a>
            <a class="rog-btn rog-btn-primary" style="flex:1; padding: 8px; font-size: 12px;" href="add_to_cart.php?id=<?= (int)$s['id'] ?>">BUY NOW</a>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>