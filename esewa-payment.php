<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Check for pending order
if (!isset($_SESSION['pending_order'])) {
    redirect('cart.php');
}

$orderData = $_SESSION['pending_order'];

// eSewa Configuration
$ESEWA_MERCHANT_ID = "EPAYTEST"; // Replace with your merchant ID in production
$ESEWA_SUCCESS_URL = "https://" . $_SERVER['HTTP_HOST'] . "/shoppixx/esewa-success.php?api=v2";
$ESEWA_FAILURE_URL = "https://" . $_SERVER['HTTP_HOST'] . "/shoppixx/esewa-failure.php?api=v2";

// For testing environment
$ESEWA_URL = "https://rc-epay.esewa.com.np/api/epay/main/v2/form";
// For production environment
// $ESEWA_URL = "https://epay.esewa.com.np/api/epay/main/v2/form";

// Payment details
$amount = number_format($orderData['total'], 2, '.', ''); // Format to 2 decimal places
$taxAmount = "0.00";
$serviceCharge = "0.00";
$deliveryCharge = "200.00";
$totalAmount = number_format($amount + floatval($taxAmount) + floatval($serviceCharge) + floatval($deliveryCharge), 2, '.', '');
$transactionUUID = time() . "-" . uniqid(); // Changed format to match success handler

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eSewa Payment | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="<?php echo htmlspecialchars(siteAsset('assets/images/esewa-logo.png')); ?>" alt="eSewa" class="mb-4" style="height: 50px;">
                        <h4 class="mb-4">Complete Your Payment</h4>
                        
                        <div class="payment-details mb-4">
                            <p class="mb-1"><strong>Amount:</strong> NPR <?php echo number_format($amount, 2); ?></p>
                            <p class="mb-3"><strong>Total:</strong> NPR <?php echo number_format($totalAmount, 2); ?></p>
                        </div>

                        <form action="<?php echo $ESEWA_URL; ?>" method="POST">
                            <input value="<?php echo $totalAmount; ?>" name="total_amount" type="hidden">
                            <input value="<?php echo $amount; ?>" name="amount" type="hidden">
                            <input value="<?php echo $taxAmount; ?>" name="tax_amount" type="hidden">
                            <input value="<?php echo $serviceCharge; ?>" name="product_service_charge" type="hidden">
                            <input value="<?php echo $deliveryCharge; ?>" name="product_delivery_charge" type="hidden">
                            <input value="<?php echo $ESEWA_MERCHANT_ID; ?>" name="product_code" type="hidden">
                            <input value="<?php echo $transactionUUID; ?>" name="transaction_uuid" type="hidden">
                            <input value="<?php echo $ESEWA_SUCCESS_URL; ?>" type="hidden" name="success_url">
                            <input value="<?php echo $ESEWA_FAILURE_URL; ?>" type="hidden" name="failure_url">
                            <input value="total_amount,transaction_uuid,product_code" type="hidden" name="signed_field_names">
                            <input value="<?php echo generateSignature($totalAmount, $transactionUUID, $ESEWA_MERCHANT_ID); ?>" type="hidden" name="signature">
                            
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-lock me-2"></i>Pay with eSewa
                            </button>
                        </form>

                        <div class="mt-4">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                Your payment is secure and encrypted
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html> 