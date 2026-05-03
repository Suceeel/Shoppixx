<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Verify eSewa payment response
if (!isset($_GET['transaction_code']) || !isset($_GET['transaction_uuid']) || !isset($_GET['status'])) {
    $_SESSION['error'] = "Invalid payment response";
    redirect('cart.php');
}

// Check if we have pending order data
if (!isset($_SESSION['pending_order'])) {
    $_SESSION['error'] = "No pending order found";
    redirect('cart.php');
}

$transactionCode = $_GET['transaction_code'];
$transactionUuid = $_GET['transaction_uuid'];
$status = $_GET['status'];
$orderData = $_SESSION['pending_order'];

// Verify payment status
if ($status !== 'COMPLETE') {
    $_SESSION['error'] = "Payment was not completed successfully";
    redirect('cart.php');
}

// Create the order now that payment is successful
$orderData['payment_ref'] = $transactionCode;
$orderId = createOrder($orderData);

if (!$orderId) {
    $_SESSION['error'] = "Failed to create order. Please contact support.";
    redirect('cart.php');
}

// Clear the pending order from session
unset($_SESSION['pending_order']);

// Set success message and redirect to order confirmation
$_SESSION['success'] = "Payment successful! Your order is being processed.";
redirect('order-confirmation.php?order_id=' . $orderId);
?> 