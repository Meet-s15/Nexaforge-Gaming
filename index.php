<?php
require_once 'config/db.php';
$page_title = "NexaForge - Ultimate Gaming Destination";
include 'includes/header.php';

// Check if items table exists and has data
$table_check = $conn->query("SHOW TABLES LIKE 'items'");
if ($table_check->num_rows === 0) {
    // Create items table
    $create_table = "CREATE TABLE IF NOT EXISTS items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image VARCHAR(255),
        category VARCHAR(100),
        platform VARCHAR(100),
        item_type ENUM('game', 'product') NOT NULL,
        stock INT DEFAULT 10,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($create_table);
    
    // Insert sample data
    $sample_games = [
        ["Red Dead Redemption 2", "Epic open-world adventure in American frontier", 2999.00, "https://images.unsplash.com/photo-1542751371-adc38448a05e?w=300&h=400&fit=crop", "Action", "PC, PS5, Xbox", "game", 50],
        ["GTA V", "Open-world crime game with endless possibilities", 1999.00, "https://images.unsplash.com/photo-1511512578047-dfb367046420?w=300&h=400&fit=crop", "Action", "PC, PS5, Xbox", "game", 30],
        ["Cyberpunk 2077", "Futuristic RPG in neon-lit Night City", 2799.00, "https://images.unsplash.com/photo-1550745165-9bc0b252726a?w=300&h=400&fit=crop", "RPG", "PC, PS5, Xbox", "game", 40],
        ["Far Cry 6", "Revolutionary battlefield in tropical paradise", 2499.00, "https://images.unsplash.com/photo-1580477667992-24682782430a?w=300&h=400&fit=crop", "Shooter", "PC, PS5, Xbox", "game", 25]
    ];
    
    $sample_products = [
        ["Gaming Headset Pro", "7.1 Surround sound with RGB lighting", 3999.00, "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=300&h=300&fit=crop", "Audio", "Universal", "product", 20],
        ["RGB Gaming Mouse", "16000 DPI precision with custom weights", 2499.00, "https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=300&h=300&fit=crop", "Accessories", "Universal", "product", 35],
        ["Mechanical Keyboard", "RGB backlit with hot-swappable switches", 5999.00, "https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=300&h=300&fit=crop", "Accessories", "Universal", "product", 15],
        ["Gaming Chair", "Ergonomic design with lumbar support", 12999.00, "https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=300&h=300&fit=crop", "Furniture", "Universal", "product", 10]
    ];
    
    $stmt = $conn->prepare("INSERT IGNORE INTO items (name, description, price, image, category, platform, item_type, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    foreach($sample_games as $game) {
        $stmt->bind_param("ssdssssi", $game[0], $game[1], $game[2], $game[3], $game[4], $game[5], $game[6], $game[7]);
        $stmt->execute();
    }
    
    foreach($sample_products as $product) {
        $stmt->bind_param("ssdssssi", $product[0], $product[1], $product[2], $product[3], $product[4], $product[5], $product[6], $product[7]);
        $stmt->execute();
    }
}

$games = $conn->query("SELECT * FROM items WHERE item_type='game' ORDER BY id DESC LIMIT 4");
$products = $conn->query("SELECT * FROM items WHERE item_type='product' ORDER BY id DESC LIMIT 4");
?>

<!-- Main Hero Section -->
<section class="hero-section-unique">
  <div class="hero-background-unique"></div>
  <div class="hero-content-unique">
    <div class="hero-left">
      <div class="brand-logo">
        <div class="logo-main">NEXAFORGE</div>
        <div class="brand-tagline">JOIN THE REPUBLIC</div>
      </div>
      <h1 class="hero-title-unique">
        UNLEASH YOUR <span class="neon-text">GAMING</span> POTENTIAL
      </h1>
      <p class="hero-desc-unique">
        Master epic titles like <span class="highlight">Red Dead Redemption 2</span>, 
        <span class="highlight">GTA V</span>, <span class="highlight">Cyberpunk 2077</span> 
        and dominate with cutting-edge gaming gear.
      </p>
      <div class="cta-buttons">
        <a class="rog-btn rog-btn-primary" href="catalog.php?type=game">
          <span class="btn-icon">Explore Games</span>
        </a>
        <a class="rog-btn" href="catalog.php?type=product">
          <span class="btn-icon">Shop Gear</span>
        </a>
        <a class="rog-btn" style="border-color: #ffaa00; color: #ffaa00;" href="tournaments.php">
          <span class="btn-icon">Join Tournament</span>
        </a>
      </div>
    </div>
    <div class="hero-right">
      <div class="stats-showcase">
        <div class="stat-box">
          <div class="stat-info">
            <div class="stat-num">1000+</div>
            <div class="stat-text" style="color: #fff;">GAMES</div>
          </div>
        </div>
        <div class="stat-box">
          <div class="stat-info">
            <div class="stat-num">50L+</div>
            <div class="stat-text" style="color: #fff;">PRIZES</div>
          </div>
        </div>
        <div class="stat-box">
          <div class="stat-info">
            <div class="stat-num">24/7</div>
            <div class="stat-text" style="color: #fff;">SUPPORT</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="section-title">
    <h2>Featured Games</h2>
    <a class="small" href="catalog.php?type=game">View all</a>
  </div>
  <div class="grid">
    <?php while($row = $games->fetch_assoc()): ?>
      <div class="card rog-card" ondblclick="window.location.href='item.php?id=<?= (int)$row['id'] ?>'" style="cursor: pointer;">
        <div class="card-img-wrapper">
          <img src="<?= e($row['image']) ?>" alt="<?= e($row['name']) ?>">
        </div>
        <div class="card-body">
          <span class="badge"><?= e($row['category']) ?></span>
          <h3><?= e($row['name']) ?></h3>
          <p class="small"><?= e($row['platform']) ?></p>
          <div class="price">Rs. <?= number_format($row['price'], 2) ?></div>
          <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
            <a class="rog-btn rog-btn-primary" style="flex:1; padding: 10px; font-size: 12px;" href="add_to_cart.php?id=<?= (int)$row['id'] ?>">Add to Cart</a>
          </div>
          <?php if (!isset($_SESSION['user_id'])): ?>
            <p class="small" style="margin-top:8px; color:var(--muted);">Login to add to cart</p>
          <?php endif; ?>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</section>

<section class="section">
  <div class="section-title">
    <h2>Popular Gaming Products</h2>
    <a class="small" href="catalog.php?type=product">View all</a>
  </div>
  <div class="grid">
    <?php while($row = $products->fetch_assoc()): ?>
      <div class="card rog-card" ondblclick="window.location.href='item.php?id=<?= (int)$row['id'] ?>'" style="cursor: pointer;">
        <div class="card-img-wrapper">
          <img src="<?= e($row['image']) ?>" alt="<?= e($row['name']) ?>">
        </div>
        <div class="card-body">
          <span class="badge"><?= e($row['category']) ?></span>
          <h3><?= e($row['name']) ?></h3>
          <p class="small"><?= e($row['platform']) ?></p>
          <div class="price">Rs. <?= number_format($row['price'], 2) ?></div>
          <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
            <a class="rog-btn rog-btn-primary" style="flex:1; padding: 10px; font-size: 12px;" href="add_to_cart.php?id=<?= (int)$row['id'] ?>">Add to Cart</a>
          </div>
          <?php if (!isset($_SESSION['user_id'])): ?>
            <p class="small" style="margin-top:8px; color:var(--muted);">Login to add to cart</p>
          <?php endif; ?>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</section>

<section class="section">
  <div class="section-title">
    <h2>Active Tournaments</h2>
    <a class="small" href="tournaments.php">View all</a>
  </div>
  <?php
  $tournaments = $conn->query("SELECT * FROM tournaments WHERE status='upcoming' ORDER BY start_date ASC LIMIT 3");
  if ($tournaments->num_rows > 0):
  ?>
    <div class="grid">
      <?php while($tournament = $tournaments->fetch_assoc()): ?>
        <div class="card">
          <div class="card-body">
            <span class="badge blue">Upcoming</span>
            <h3><?= e($tournament['title']) ?></h3>
            <p class="small"><b>Game:</b> <?= e($tournament['game_name']) ?></p>
            <p><?= e(substr($tournament['description'], 0, 80)) ?>...</p>
            <div class="price">Prize: Rs. <?= number_format($tournament['prize_pool'], 0) ?></div>
            <p class="small">
              <b>Start:</b> <?= date('M j, g:i A', strtotime($tournament['start_date'])) ?>
            </p>
            <div style="margin-top:12px">
              <a class="btn btn-primary btn-small" href="tournaments.php">Join Tournament</a>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="card">
      <div class="card-body">
        <h3>No Active Tournaments</h3>
        <p>Check back soon for exciting gaming tournaments!</p>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
