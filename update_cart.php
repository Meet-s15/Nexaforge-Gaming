<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qty']) && is_array($_POST['qty'])) {
    $stmt = $conn->prepare("UPDATE cart SET quantity=? WHERE id=? AND user_id=?");
    foreach ($_POST['qty'] as $cart_id => $qty) {
        $c_id = (int)$cart_id;
        $q = (int)$qty;
        if ($q > 0) {
            $stmt->bind_param("iii", $q, $c_id, $user_id);
            $stmt->execute();
        }
    }
}

header("Location: cart.php");
exit;
