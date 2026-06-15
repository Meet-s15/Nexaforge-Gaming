<?php
require_once 'config/db.php';

// Check schema of tournaments table
$table_check = $conn->query("SHOW TABLES LIKE 'tournaments'");
if ($table_check->num_rows > 0) {
    // Check if 'name' column exists. If 'title' exists instead, we should recreate table to align with other files
    $column_check = $conn->query("SHOW COLUMNS FROM tournaments LIKE 'name'");
    if ($column_check->num_rows === 0) {
        $conn->query("DROP TABLE IF EXISTS tournaments");
    }
}

// Re-create table if not exists with correct column names (name, game, etc.)
$conn->query("CREATE TABLE IF NOT EXISTS tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    game VARCHAR(255) NOT NULL,
    prize_pool DECIMAL(10,2),
    max_players INT,
    start_date DATETIME,
    end_date DATETIME,
    status ENUM('upcoming', 'ongoing', 'completed') DEFAULT 'upcoming',
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Always make sure 'image' column exists (just in case)
$column_check = $conn->query("SHOW COLUMNS FROM tournaments LIKE 'image'");
if ($column_check->num_rows === 0) {
    $conn->query("ALTER TABLE tournaments ADD COLUMN image VARCHAR(255) DEFAULT NULL");
}

// Check if our three seed tournaments exist. If not, reseed!
$check_new = $conn->query("SELECT COUNT(*) as count FROM tournaments WHERE name IN ('Valorant Esports Arena', 'PUBG Mobile Battleground', 'NexaForge Mobile Cup')");
$row_count = $check_new->fetch_assoc()['count'];
if ($row_count < 3) {
    // Truncate to delete any old tournaments
    $conn->query("TRUNCATE TABLE tournaments");
    
    $sample_tournaments = [
        ["Valorant Esports Arena", "Showcase your tactical shooter skills in NexaForge Valorant Championship. Team up and compete for the ultimate title in our 5v5 competitive tournament.", "Valorant", 75000.00, 100, "2026-07-15 18:00:00", "2026-07-20 22:00:00", "VALORANT TOURNAMENT.JPG"],
        ["PUBG Mobile Battleground", "Survival of the fittest! Drop down, loot up, and battle it out in the classic PUBG tournament. Win the ultimate Chicken Dinner and prizes.", "PUBG Mobile", 50000.00, 100, "2026-07-25 18:00:00", "2026-07-30 22:00:00", "PUBG TOURNAMENT.JPG"],
        ["NexaForge Mobile Cup", "Bring your mobile gaming A-game. Compete in top mobile games, defeat your opponents, and dominate the arena leaderboard.", "Mobile Games", 35000.00, 128, "2026-08-05 18:00:00", "2026-08-10 22:00:00", "MOBILE TOURNAMENT.JPG"]
    ];
    
    $tournament_stmt = $conn->prepare("INSERT INTO tournaments (name, description, game, prize_pool, max_players, start_date, end_date, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach($sample_tournaments as $tournament) {
        $tournament_stmt->bind_param("sssdisss", $tournament[0], $tournament[1], $tournament[2], $tournament[3], $tournament[4], $tournament[5], $tournament[6], $tournament[7]);
        $tournament_stmt->execute();
    }
}

$tournaments = $conn->query("SELECT * FROM tournaments ORDER BY start_date ASC");
$page_title = "Tournaments Arena - NexaForge";
include 'includes/header.php';
?>

<style>
/* Next-Level Gaming Arena Styles */
:root {
  --neon-red: #ff0033;
  --neon-glow: rgba(255, 0, 51, 0.4);
  --dark-panel: rgba(15, 17, 21, 0.85);
}

.tournament-hero {
  position: relative;
  border-radius: 20px;
  overflow: hidden;
  padding: 80px 40px;
  margin-bottom: 50px;
  background: linear-gradient(135deg, rgba(0,0,0,0.9), rgba(15,17,21,0.75)), url('assets/images/home page background.jpg') center/cover;
  border: 1px solid rgba(255, 0, 51, 0.3);
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5), inset 0 0 30px rgba(255, 0, 51, 0.15);
  text-align: center;
}

.tournament-hero::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  background: radial-gradient(circle at center, rgba(255, 0, 51, 0.15) 0%, transparent 70%);
  pointer-events: none;
}

.cyber-badge {
  display: inline-block;
  background: var(--neon-red);
  color: #000;
  font-family: var(--font-heading);
  font-weight: 900;
  font-size: 13px;
  padding: 6px 16px;
  letter-spacing: 2px;
  margin-bottom: 20px;
  text-transform: uppercase;
  clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
}

.glitch-title {
  font-family: var(--font-heading);
  font-size: 48px;
  font-weight: 900;
  color: #fff;
  text-transform: uppercase;
  letter-spacing: 3px;
  margin: 10px 0 20px;
  text-shadow: 0 0 15px var(--neon-glow);
}

.hero-lead {
  font-family: var(--font-body);
  font-size: 18px;
  color: var(--rog-text-muted);
  max-width: 700px;
  margin: 0 auto;
  letter-spacing: 1px;
}

/* Filter controls */
.filter-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
  margin-bottom: 40px;
  padding: 20px;
  background: rgba(15, 17, 21, 0.6);
  border: 1px solid rgba(255, 0, 51, 0.1);
  border-radius: 15px;
  backdrop-filter: blur(10px);
}

.filter-btn-group {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.filter-btn {
  background: transparent;
  color: var(--rog-text-muted);
  border: 1px solid rgba(255, 0, 51, 0.2);
  padding: 10px 20px;
  font-family: var(--font-heading);
  font-weight: 700;
  text-transform: uppercase;
  font-size: 12px;
  letter-spacing: 1px;
  cursor: pointer;
  clip-path: polygon(8px 0, 100% 0, 100% calc(100% - 8px), calc(100% - 8px) 100%, 0 100%, 0 8px);
  transition: all 0.3s ease;
}

.filter-btn.active, .filter-btn:hover {
  background: var(--neon-red);
  color: #000;
  border-color: var(--neon-red);
  box-shadow: 0 0 10px var(--neon-glow);
}

.search-box {
  position: relative;
  min-width: 280px;
}

.search-box input {
  width: 100%;
  background: rgba(0, 0, 0, 0.5);
  border: 1px solid rgba(255, 0, 51, 0.2);
  border-radius: 10px;
  color: #fff;
  padding: 12px 16px;
  font-family: var(--font-body);
  font-size: 15px;
  transition: border-color 0.3s ease;
}

.search-box input:focus {
  border-color: var(--neon-red);
  box-shadow: 0 0 10px var(--neon-glow);
}

/* Tournament cards grid */
.tournaments-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
  gap: 30px;
}

.tournament-card {
  background: var(--dark-panel) !important;
  border: 1px solid rgba(255, 0, 51, 0.2) !important;
  border-radius: 0 !important;
  clip-path: polygon(0 0, 100% 0, 100% calc(100% - 20px), calc(100% - 20px) 100%, 0 100%) !important;
  overflow: hidden;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  display: flex;
  flex-direction: column;
}

.tournament-card:hover {
  transform: translateY(-8px);
  border-color: var(--neon-red) !important;
  box-shadow: 0 15px 35px rgba(255, 0, 51, 0.15) !important;
}

.tournament-banner-wrapper {
  position: relative;
  height: 250px;
  overflow: hidden;
  border-bottom: 2px solid var(--neon-red);
  background: radial-gradient(circle at center, #1e2230 0%, #000000 100%);
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Sci-fi Corner Frame Accents */
.tournament-banner-wrapper::after {
  content: '';
  position: absolute;
  top: 10px; left: 10px; right: 10px; bottom: 10px;
  border: 1px dashed rgba(255, 0, 51, 0.25);
  pointer-events: none;
  z-index: 1;
}

.tournament-banner-wrapper::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  box-shadow: inset 0 0 30px rgba(0, 0, 0, 0.95);
  pointer-events: none;
  z-index: 2;
}

.tournament-banner {
  max-width: 90%;
  max-height: 90%;
  object-fit: contain;
  transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1), filter 0.6s ease;
  filter: drop-shadow(0 8px 16px rgba(0, 0, 0, 0.8));
  z-index: 1;
}

.tournament-card:hover .tournament-banner {
  transform: scale(1.05) translateY(-5px);
  filter: drop-shadow(0 12px 24px var(--neon-glow));
}

.status-badge {
  position: absolute;
  top: 15px; right: 15px;
  padding: 6px 14px;
  font-family: var(--font-heading);
  font-size: 11px;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: 1px;
  clip-path: polygon(5px 0, 100% 0, 100% calc(100% - 5px), calc(100% - 5px) 100%, 0 100%, 0 5px);
  z-index: 2;
}

.status-badge.upcoming {
  background: #0070f3;
  color: #fff;
  box-shadow: 0 0 10px rgba(0, 112, 243, 0.5);
}

.status-badge.ongoing {
  background: #22c55e;
  color: #000;
  box-shadow: 0 0 10px rgba(34, 197, 94, 0.5);
  animation: neonPulse 1.5s infinite alternate;
}

.status-badge.completed {
  background: #6b7280;
  color: #fff;
}

@keyframes neonPulse {
  from { filter: brightness(1); }
  to { filter: brightness(1.2); }
}

.tournament-info-body {
  padding: 25px;
  display: flex;
  flex-direction: column;
  flex-grow: 1;
}

.game-title {
  font-family: var(--font-heading);
  color: var(--neon-red);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 2px;
  text-transform: uppercase;
  margin-bottom: 8px;
}

.tournament-name {
  font-family: var(--font-heading);
  font-size: 22px;
  font-weight: 900;
  color: #fff;
  margin: 0 0 12px;
  line-height: 1.2;
}

.tournament-desc {
  font-family: var(--font-body);
  font-size: 15px;
  color: var(--rog-text-muted);
  line-height: 1.5;
  margin-bottom: 20px;
}

/* Stats dashboard */
.tournament-dashboard {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 15px;
  margin-bottom: 20px;
}

.dash-card {
  background: rgba(0, 0, 0, 0.4);
  border: 1px solid rgba(255, 0, 51, 0.1);
  padding: 12px;
  border-radius: 8px;
  text-align: center;
  transition: border-color 0.3s ease;
}

.tournament-card:hover .dash-card {
  border-color: rgba(255, 0, 51, 0.2);
}

.dash-label {
  font-size: 11px;
  color: var(--rog-text-muted);
  text-transform: uppercase;
  letter-spacing: 1px;
  margin-bottom: 4px;
}

.dash-val {
  font-family: var(--font-heading);
  font-size: 18px;
  font-weight: 700;
  color: #fff;
}

.dash-val.prize {
  color: var(--neon-red);
  text-shadow: 0 0 5px rgba(255, 0, 51, 0.2);
}

/* Progress bar */
.slots-container {
  margin-bottom: 20px;
}

.slots-header {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  color: var(--rog-text-muted);
  margin-bottom: 6px;
}

.slots-bar {
  height: 6px;
  background: rgba(0,0,0,0.5);
  border-radius: 3px;
  overflow: hidden;
}

.slots-fill {
  height: 100%;
  background: linear-gradient(90deg, var(--neon-red), #ff6666);
  border-radius: 3px;
  width: 0%; /* Animates dynamically */
  transition: width 1s ease-out;
}

/* Date details */
.date-details {
  font-size: 13px;
  color: var(--rog-text-muted);
  margin-bottom: 25px;
  border-top: 1px solid rgba(255, 255, 255, 0.05);
  padding-top: 15px;
}

.date-details span {
  display: block;
  margin-bottom: 5px;
}

/* Action button overrides */
.btn-arena {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  width: 100%;
  padding: 14px;
  font-family: var(--font-heading);
  font-weight: 700;
  font-size: 14px;
  text-transform: uppercase;
  letter-spacing: 1px;
  clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
  border: 1px solid transparent;
  transition: all 0.3s ease;
  margin-top: auto;
  text-decoration: none;
}

.btn-arena-primary {
  background: var(--neon-red);
  color: #000;
}

.btn-arena-primary:hover {
  background: #fff;
  color: var(--neon-red);
  box-shadow: 0 0 15px rgba(255, 255, 255, 0.3);
}

.btn-arena-secondary {
  background: transparent;
  color: #fff;
  border-color: var(--neon-red);
}

.btn-arena-secondary:hover {
  background: var(--neon-red);
  color: #000;
  box-shadow: 0 0 15px var(--neon-glow);
}

.btn-arena-disabled {
  background: rgba(255, 255, 255, 0.05);
  color: rgba(255, 255, 255, 0.3);
  cursor: not-allowed;
}
</style>

<div class="tournament-hero">
  <span class="cyber-badge">NexaForge Arena</span>
  <h1 class="glitch-title">Gaming Tournaments</h1>
  <p class="hero-lead">Enter the ultimate battlegrounds. Compete against elite players, showcase your skill, and claim victory.</p>
</div>

<?php if (isset($_SESSION['user_id'])): ?>
  <div class="alert" style="border-radius: 12px; margin-bottom: 30px; font-family: var(--font-heading); text-transform: uppercase; font-size: 14px; border-left: 4px solid var(--neon-red);">
    Welcome, <?= e($_SESSION['user_name']) ?>! Choose a tournament and register to secure your slot.
  </div>
<?php else: ?>
  <div class="alert error" style="border-radius: 12px; margin-bottom: 30px; font-family: var(--font-heading); text-transform: uppercase; font-size: 14px;">
    <span class="btn-icon">⚠️</span> <a href="login.php" style="color: var(--neon-red); font-weight: bold;">Login here</a> to register and lock your spot in the brackets.
  </div>
<?php endif; ?>

<!-- Filter and Search Bar -->
<div class="filter-bar">
  <div class="filter-btn-group">
    <button class="filter-btn active" data-filter="all" onclick="filterTournaments('all')">All Arena</button>
    <button class="filter-btn" data-filter="upcoming" onclick="filterTournaments('upcoming')">Upcoming</button>
    <button class="filter-btn" data-filter="ongoing" onclick="filterTournaments('ongoing')">Ongoing</button>
    <button class="filter-btn" data-filter="completed" onclick="filterTournaments('completed')">Completed</button>
  </div>
  <div class="search-box">
    <input type="text" id="search-input" onkeyup="searchTournaments()" placeholder="Search Tournaments / Games...">
  </div>
</div>

<!-- Tournaments Cards List -->
<div class="tournaments-grid">
  <?php if ($tournaments->num_rows > 0): ?>
    <?php while($tournament = $tournaments->fetch_assoc()): ?>
      <?php
      $tournament_id = (int)$tournament['id'];
      // Fetch dynamic registration count
      $reg_res = $conn->query("SELECT COUNT(*) as count FROM tournament_registrations WHERE tournament_id = $tournament_id");
      $registered_count = 0;
      if ($reg_res && $reg_row = $reg_res->fetch_assoc()) {
          $registered_count = (int)$reg_row['count'];
      }
      $max_players = (int)$tournament['max_players'];
      $fill_percentage = $max_players > 0 ? min(100, ($registered_count / $max_players) * 100) : 0;
      
      // Select Image banner
      $img_src = !empty($tournament['image']) && file_exists('assets/images/' . $tournament['image']) 
          ? 'assets/images/' . $tournament['image'] 
          : 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=600&h=300&fit=crop';
      ?>
      <div class="tournament-card" data-status="<?= e($tournament['status']) ?>">
        <div class="tournament-banner-wrapper">
          <span class="status-badge <?= e($tournament['status']) ?>">
            <?= e($tournament['status']) ?>
          </span>
          <img src="<?= e($img_src) ?>" alt="<?= e($tournament['name']) ?>" class="tournament-banner">
        </div>
        
        <div class="tournament-info-body">
          <span class="game-title"><?= e($tournament['game']) ?></span>
          <h3 class="tournament-name"><?= e($tournament['name']) ?></h3>
          <p class="tournament-desc"><?= e($tournament['description']) ?></p>
          
          <div class="tournament-dashboard">
            <div class="dash-card">
              <div class="dash-label">Prize Pool</div>
              <div class="dash-val prize">₹<?= number_format($tournament['prize_pool'], 0) ?></div>
            </div>
            <div class="dash-card">
              <div class="dash-label">Max Players</div>
              <div class="dash-val"><?= $max_players ?></div>
            </div>
          </div>
          
          <!-- Capacity Slots Bar -->
          <div class="slots-container">
            <div class="slots-header">
              <span>Slots Filled</span>
              <span><?= $registered_count ?> / <?= $max_players ?></span>
            </div>
            <div class="slots-bar">
              <div class="slots-fill" style="width: <?= $fill_percentage ?>%"></div>
            </div>
          </div>
          
          <!-- Schedule details -->
          <div class="date-details">
            <span>📅 <b>Starts:</b> <?= date('M j, Y - g:i A', strtotime($tournament['start_date'])) ?></span>
            <span>🏁 <b>Ends:</b> <?= date('M j, Y - g:i A', strtotime($tournament['end_date'])) ?></span>
          </div>
          
          <!-- Registration Status Actions -->
          <div style="margin-top: auto;">
            <?php if (isset($_SESSION['user_id'])): ?>
              <?php
              $user_id = (int)$_SESSION['user_id'];
              $check_reg = $conn->prepare("SELECT id FROM tournament_registrations WHERE tournament_id=? AND user_id=?");
              $check_reg->bind_param("ii", $tournament_id, $user_id);
              $check_reg->execute();
              $is_registered = $check_reg->get_result()->num_rows > 0;
              ?>
              
              <?php if ($tournament['status'] === 'upcoming' && !$is_registered): ?>
                <a class="btn-arena btn-arena-primary" href="register_tournament.php?id=<?= $tournament_id ?>">
                  🎮 Register Now
                </a>
              <?php elseif ($is_registered): ?>
                <div style="display: flex; gap: 8px;">
                  <span class="btn-arena btn-arena-disabled" style="flex: 1; padding: 12px; background: rgba(34,197,94,0.1); border: 1px solid #22c55e; color: #22c55e;">
                    ✓ Registered
                  </span>
                  <a class="btn-arena btn-arena-secondary" style="flex: 1.2; padding: 12px;" href="register_tournament.php?id=<?= $tournament_id ?>">
                    📝 Edit Reg
                  </a>
                </div>
              <?php else: ?>
                <span class="btn-arena btn-arena-disabled">
                  🔒 Registration Closed
                </span>
              <?php endif; ?>
            <?php else: ?>
              <a class="btn-arena btn-arena-secondary" href="login.php">
                🔑 Login to Register
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div style="grid-column: 1 / -1; text-align: center; padding: 50px 0; color: var(--rog-text-muted);">
      <h3>No Active Tournaments Found</h3>
      <p>Please check back later for new events.</p>
    </div>
  <?php endif; ?>
</div>

<script>
function filterTournaments(status) {
  // Update active button state
  document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
  event.target.classList.add('active');
  
  // Filter cards
  const cards = document.querySelectorAll('.tournament-card');
  const searchQuery = document.getElementById('search-input').value.toLowerCase().trim();
  
  cards.forEach(card => {
    const cardStatus = card.getAttribute('data-status').toLowerCase();
    const cardTitle = card.querySelector('.tournament-name').textContent.toLowerCase();
    const cardGame = card.querySelector('.game-title').textContent.toLowerCase();
    const cardDesc = card.querySelector('.tournament-desc').textContent.toLowerCase();
    
    const matchesStatus = (status === 'all' || cardStatus === status);
    const matchesSearch = (searchQuery === '' || cardTitle.includes(searchQuery) || cardGame.includes(searchQuery) || cardDesc.includes(searchQuery));
    
    if (matchesStatus && matchesSearch) {
      card.style.display = 'flex';
    } else {
      card.style.display = 'none';
    }
  });
}

function searchTournaments() {
  const activeFilter = document.querySelector('.filter-btn.active').getAttribute('data-filter');
  filterTournaments(activeFilter);
}
</script>

<?php include 'includes/footer.php'; ?>
