<?php
require_once 'config/db.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: admin_panel_new.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username=? AND password=?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        header("Location: admin_panel_new.php");
        exit;
    } else {
        $error = "Invalid admin credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NEXA FORGE ADMIN PANEL</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/rog_style.css">
  <style>
    body { 
      background: var(--rog-black) url('https://dlcdnwebimgs.asus.com/gain/9F3CC7A4-FA1F-43BE-8C17-FDB4FA101D38/w1920/fwebp') center/cover fixed;
      min-height: 100vh; 
      display: flex; 
      align-items: center; 
      justify-content: center;
      position: relative;
    }
    
    .login-container { 
      max-width: 500px; 
      width: 100%; 
      padding: 20px; 
      z-index: 2;
    }
    
    .login-title { 
      font-size: 36px; 
      color: #fff; 
      margin-bottom: 10px; 
      text-shadow: 0 0 15px rgba(255,0,51,0.5);
      text-transform: uppercase;
      font-family: var(--font-heading);
      text-align: center;
    }
    .login-title span { color: var(--rog-red); }
    
    .login-subtitle { 
      color: var(--rog-text-muted); 
      font-size: 14px; 
      margin-bottom: 40px; 
      text-transform: uppercase;
      letter-spacing: 2px;
      font-family: var(--font-heading);
      text-align: center;
    }
    
    .form-group { 
      margin-bottom: 25px; 
    }
    
    .form-label { 
      display: block; 
      color: var(--rog-text-muted); 
      margin-bottom: 8px; 
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-family: var(--font-heading);
    }
    
    .form-input { 
      width: 100%; 
      background: rgba(0,0,0,0.6); 
      border: 1px solid rgba(255,0,51,0.3); 
      color: #fff; 
      padding: 15px; 
      border-radius: 0; 
      font-size: 16px;
      font-family: var(--font-body);
      transition: all 0.3s ease;
    }
    
    .form-input:focus { 
      outline: none; 
      border-color: var(--rog-red); 
      box-shadow: 0 0 15px rgba(255,0,51,0.4);
    }
    
    .login-btn-wrapper {
        margin-top: 35px;
        text-align: center;
    }
    
    .alert { 
      padding: 15px; 
      border-radius: 0; 
      margin-bottom: 25px; 
      font-weight: 700;
      text-align: center;
      font-family: var(--font-heading);
      border-left: 4px solid var(--rog-red);
    }
    
    .alert-error { 
      background: rgba(255,0,51,0.1); 
      color: var(--rog-red); 
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="rog-card" style="padding: 50px 40px;">
      <h1 class="login-title">NEXA FORGE <span>ADMIN</span></h1>
      <p class="login-subtitle">System Authentication</p>
      
      <?php if($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label class="form-label">Admin Identification</label>
          <input type="text" name="username" class="form-input" placeholder="Enter username..." required>
        </div>

        <div class="form-group">
          <label class="form-label">Security Clearance</label>
          <input type="password" name="password" class="form-input" placeholder="Enter password..." required>
        </div>

        <div class="login-btn-wrapper">
            <button type="submit" class="rog-btn rog-btn-primary" style="width: 100%; padding: 15px; font-size: 16px;">AUTHORIZE ACCESS</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>