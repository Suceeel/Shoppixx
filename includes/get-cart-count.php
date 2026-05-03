<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'cart_count' => 0]);
    exit;
}

$userId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT SUM(quantity) as cart_count FROM cart WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$cartCount = $result->fetch_assoc()['cart_count'] ?? 0;

echo json_encode(['success' => true, 'cart_count' => $cartCount]);
?>