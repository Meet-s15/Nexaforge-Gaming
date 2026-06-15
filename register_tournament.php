<?php
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Handle tournament registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tournament_id = (int)$_POST['tournament_id'];
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    
    // Check if user is already registered
    $check_reg = $conn->prepare("SELECT id FROM tournament_registrations WHERE tournament_id = ? AND user_id = ?");
    $check_reg->bind_param("ii", $tournament_id, $_SESSION['user_id']);
    $check_reg->execute();
    
    if ($check_reg->get_result()->num_rows > 0) {
        $error = "You are already registered for this tournament!";
    } else {
        // Register user
        $stmt = $conn->prepare("INSERT INTO tournament_registrations (tournament_id, user_id, username, email, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisss", $tournament_id, $_SESSION['user_id'], $username, $email, $phone);
        
        if ($stmt->execute()) {
            $success = "Successfully registered for the tournament!";
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}

// Get tournament details
$tournament_id = (int)$_GET['id'];
$tournament = $conn->query("SELECT * FROM tournaments WHERE id = $tournament_id")->fetch_assoc();

$page_title = "Register for Tournament";
include 'includes/header.php';
?>

<style>
.register-container { max-width: 600px; margin: 40px auto; padding: 20px; }
.register-form { background: var(--bg-card); border: 2px solid var(--line); border-radius: 20px; padding: 40px; }
.tournament-info { background: var(--bg-dark); padding: 20px; border-radius: 15px; margin-bottom: 30px; }
.tournament-title { font-size: 24px; font-weight: 800; color: #fff; margin-bottom: 10px; }
.tournament-game { color: var(--accent); margin-bottom: 10px; }
.tournament-prize { font-size: 20px; font-weight: 700; color: var(--primary); }
.form-group { margin-bottom: 20px; }
.form-label { display: block; color: var(--accent); font-weight: 600; margin-bottom: 8px; }
.form-input { width: 100%; background: var(--bg-dark); border: 2px solid var(--line); color: #fff; padding: 15px; border-radius: 10px; font-size: 16px; }
.form-input:focus { outline: none; border-color: var(--primary); }
.btn-register { background: linear-gradient(135deg, var(--primary), var(--accent)); color: #06111c; padding: 20px 40px; border: none; border-radius: 15px; font-weight: 700; font-size: 18px; cursor: pointer; transition: all 0.3s ease; width: 100%; }
.btn-register:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(34,197,94,0.4); }
.error { background: rgba(239,68,68,0.2); color: var(--danger); padding: 15px; border-radius: 10px; margin-bottom: 20px; }
.success { background: rgba(34,197,94,0.2); color: var(--primary); padding: 15px; border-radius: 10px; margin-bottom: 20px; }
</style>

<div class="register-container">
    <h1 style="color: var(--primary); text-align: center; margin-bottom: 40px;">Tournament Registration</h1>
    
    <?php if ($tournament): ?>
        <div class="tournament-info">
            <div class="tournament-title"><?= e($tournament['name']) ?></div>
            <div class="tournament-game">Game: <?= e($tournament['game']) ?></div>
            <div class="tournament-prize">Prize Pool: Rs. <?= number_format($tournament['prize_pool'], 2) ?></div>
            <div style="color: var(--muted); margin-top: 10px;">Start Date: <?= date('M j, Y', strtotime($tournament['start_date'])) ?></div>
            <div style="color: var(--muted);">Max Players: <?= $tournament['max_players'] ?></div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="success"><?= e($success) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>
        
        <form method="post" class="register-form">
            <input type="hidden" name="tournament_id" value="<?= $tournament['id'] ?>">
            
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-input" value="<?= e($_SESSION['user_name'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-input" value="<?= e($_SESSION['user_email'] ?? '') ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-input" placeholder="+91 9876543210" required>
            </div>
            
            <button type="submit" class="btn-register">Register for Tournament</button>
        </form>
    <?php else: ?>
        <div style="text-align: center; color: var(--muted); padding: 40px;">
            <h3>Tournament not found</h3>
            <p>The tournament you're looking for doesn't exist.</p>
            <a href="tournaments.php" class="btn btn-primary" style="margin-top: 20px;">View Tournaments</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
