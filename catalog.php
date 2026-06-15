<?php
require_once 'config/db.php';

$type = $_GET['type'] ?? 'game';
if (!in_array($type, ['game', 'product'])) $type = 'game';

$q = trim($_GET['q'] ?? '');
$page_title = $type === 'game' ? "Games - NexaForge" : "Gaming Products - NexaForge";
include 'includes/header.php';

if ($q !== '') {
    $like = "%$q%";
    $stmt = $conn->prepare("SELECT * FROM items WHERE item_type=? AND (name LIKE ? OR category LIKE ?) ORDER BY id DESC");
    $stmt->bind_param("sss", $type, $like, $like);
} else {
    $stmt = $conn->prepare("SELECT * FROM items WHERE item_type=? ORDER BY id DESC");
    $stmt->bind_param("s", $type);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<section class="section">
  <div class="section-title">
    <h2><?= $type === 'game' ? 'Games' : 'Gaming Products' ?></h2>
    <span class="small">Search and shop</span>
  </div>

  <form class="search-bar" method="get">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by name or category...">
    <button class="btn btn-primary" type="submit">Search</button>
  </form>
</section>

<section class="section">
  <div class="grid">
    <?php if ($result->num_rows > 0): ?>
      <?php while($row = $result->fetch_assoc()): ?>
        <div class="card">
          <div class="card-img-wrapper">
            <img src="<?= e($row['image']) ?>" alt="<?= e($row['name']) ?>">
          </div>
          <div class="card-body">
            <span class="badge"><?= e($row['category']) ?></span>
            <h3><?= e($row['name']) ?></h3>
            <p class="small"><?= e($row['platform']) ?></p>
            <p class="small"><?= e(substr($row['description'], 0, 90)) ?>...</p>
            <div class="price">₹<?= number_format($row['price'], 2) ?></div>
            <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap">
              <a class="btn btn-outline btn-small" href="item.php?id=<?= (int)$row['id'] ?>">Details</a>
              <a class="btn btn-primary btn-small" href="add_to_cart.php?id=<?= (int)$row['id'] ?>">Add to Cart</a>
            </div>
            <?php if (!isset($_SESSION['user_id'])): ?>
              <p class="small" style="margin-top:8px; color:var(--muted);">Login to add to cart</p>
            <?php endif; ?>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>No items found.</p>
    <?php endif; ?>
  </div>
</section>

<?php include 'includes/footer.php'; ?>