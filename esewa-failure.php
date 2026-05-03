<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Clear any pending order data
if (isset($_SESSION['pending_order'])) {
    unset($_SESSION['pending_order']);
}

// Set error message and redirect
$_SESSION['error'] = "Payment failed. Please try again or choose a different payment method.";
redirect('cart.php');
?> 