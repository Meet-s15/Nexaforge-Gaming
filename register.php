<?php
require_once 'config/db.php';
require_once 'config/activity_logger.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $chk = $conn->prepare("SELECT id FROM users WHERE email=?");
        $chk->bind_param("s", $email);
        $chk->execute();

        if ($chk->get_result()->num_rows > 0) {
            $error = "Email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
            $ins->bind_param("sssss", $name, $email, $hash, $phone, $address);
            $ins->execute();

            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;

            // Log registration activity
            logActivity($conn, $conn->insert_id, 'registration', 'New user registered', 'register.php');

            $next = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            header("Location: " . $next);
            exit;
        }
    }
}

$page_title = "Register";
include 'includes/header.php';
?>

<section class="section">
  <div class="form-card">
    <h2>Create Account</h2>
    <?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <label>Name</label>
      <input type="text" name="name" required>

      <label>Email</label>
      <input type="email" name="email" required>

      <div class="form-row">
        <div>
          <label>Phone</label>
          <input type="text" name="phone" required>
        </div>
        <div>
          <label>Password</label>
          <input type="password" name="password" required>
        </div>
      </div>

      <label>Confirm Password</label>
      <input type="password" name="confirm_password" required>

      <label>Address</label>
      <textarea name="address" required></textarea>

      <div style="margin-top:16px">
        <button class="btn btn-primary" type="submit">Register</button>
      </div>
    </form>

    <p class="small" style="margin-top:12px">
      Already have an account? <a href="login.php">Login</a>
    </p>
  </div>
</section>

<?php include 'includes/footer.php'; ?>