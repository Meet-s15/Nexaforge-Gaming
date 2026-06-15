<?php
require_once 'config/db.php';
require_once 'config/activity_logger.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];

        // Log login activity
        logActivity($conn, $user['id'], 'login', 'User logged in successfully', 'login.php');

        $next = $_SESSION['redirect_after_login'] ?? 'index.php';
        unset($_SESSION['redirect_after_login']);
        header("Location: " . $next);
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}

$page_title = "Login";
include 'includes/header.php';
?>

<section class="section">
  <div class="form-card">
    <h2>Login</h2>
    <?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <label>Email</label>
      <input type="email" name="email" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <div style="margin-top:16px">
        <button class="btn btn-primary" type="submit">Login</button>
      </div>
    </form>

    <p class="small" style="margin-top:12px">
      New user? <a href="register.php">Register here</a>
    </p>
  </div>
</section>

<?php include 'includes/footer.php'; ?>