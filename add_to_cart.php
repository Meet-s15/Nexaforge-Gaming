<?php
require_once 'config/db.php';
require_once 'config/activity_logger.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$item_id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT id FROM items WHERE id=?");
$stmt->bind_param("i", $item_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    header("Location: catalog.php");
    exit;
}

$stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND item_id=?");
$stmt->bind_param("ii", $user_id, $item_id);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $newQty = $row['quantity'] + 1;
    $update = $conn->prepare("UPDATE cart SET quantity=? WHERE id=?");
    $update->bind_param("ii", $newQty, $row['id']);
    $update->execute();
    
    // Log activity
    logActivity($conn, $user_id, 'cart_update', "Updated cart item quantity to {$newQty}", 'add_to_cart.php');
} else {
    $qty = 1;
    $insert = $conn->prepare("INSERT INTO cart (user_id, item_id, quantity) VALUES (?, ?, ?)");
    $insert->bind_param("iii", $user_id, $item_id, $qty);
    $insert->execute();
    
    // Log activity
    logActivity($conn, $user_id, 'cart_add', "Added item ID {$item_id} to cart", 'add_to_cart.php');
}

header("Location: cart.php");
exit;
