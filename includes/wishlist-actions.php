<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to use wishlist']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$action = $_POST['action'] ?? '';
$productId = (int)($_POST['product_id'] ?? 0);

if (!$productId) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

switch ($action) {
    case 'add':
        if (addToWishlist($_SESSION['user_id'], $productId)) {
            echo json_encode(['success' => true, 'message' => 'Product added to wishlist']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add product to wishlist']);
        }
        break;
        
    case 'remove':
        if (removeFromWishlist($_SESSION['user_id'], $productId)) {
            echo json_encode(['success' => true, 'message' => 'Product removed from wishlist']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove product from wishlist']);
        }
        break;
        
    case 'toggle':
        if (isInWishlist($_SESSION['user_id'], $productId)) {
            if (removeFromWishlist($_SESSION['user_id'], $productId)) {
                echo json_encode(['success' => true, 'message' => 'Product removed from wishlist', 'in_wishlist' => false]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to remove product from wishlist']);
            }
        } else {
            if (addToWishlist($_SESSION['user_id'], $productId)) {
                echo json_encode(['success' => true, 'message' => 'Product added to wishlist', 'in_wishlist' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add product to wishlist']);
            }
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?> 