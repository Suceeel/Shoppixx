<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Check if there's an order ID in session
if (!isset($_SESSION['order_id'])) {
    redirect('orders.php');
}

$orderId = $_SESSION['order_id'];

// Get order details
$stmt = $db->prepare("
    SELECT 
        o.*,
        u.first_name,
        u.last_name,
        u.email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->bind_param("ii", $orderId, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// Clear the order ID from session
unset($_SESSION['order_id']);

// Redirect if order not found
if (!$order) {
    redirect('orders.php');
}

// Get order items
$stmt = $db->prepare("
    SELECT 
        oi.*,
        p.name as product_name,
        p.image as product_image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$orderItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-success">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-check-circle text-success mb-4" style="font-size: 4rem;"></i>
                        <h2 class="mb-4">Order Placed Successfully!</h2>
                        <p class="lead mb-4">Thank you for your order. Your order number is #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                        
                        <?php if ($order['payment_method'] === 'cod'): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Payment will be collected upon delivery
                            </div>
                        <?php endif; ?>

                        <div class="mt-4">
                            <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-primary me-2">
                                <i class="fas fa-eye me-2"></i>View Order Details
                            </a>
                            <a href="orders.php" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>View All Orders
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderItems as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="<?php echo htmlspecialchars(uploadUrl($item['product_image'])); ?>" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                         class="me-3"
                                                         style="width: 50px; height: 50px; object-fit: contain;">
                                                    <div>
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                                        <small class="text-muted">
                                                            Quantity: <?php echo $item['quantity']; ?> × 
                                                            NPR <?php echo number_format($item['price'], 2); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end">
                                                NPR <?php echo number_format($item['quantity'] * $item['price'], 2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>Subtotal</th>
                                        <td class="text-end">NPR <?php echo number_format($order['total'] - 200, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Shipping</th>
                                        <td class="text-end">NPR 200.00</td>
                                    </tr>
                                    <tr>
                                        <th>Total</th>
                                        <td class="text-end"><strong>NPR <?php echo number_format($order['total'], 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Delivery Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Shipping Address</h6>
                                <p class="mb-0"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6>Contact Number</h6>
                                <p class="mb-0"><?php echo htmlspecialchars($order['phone_number']); ?></p>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <h6>Delivery Date</h6>
                                <p class="mb-0"><?php echo date('F j, Y', strtotime($order['delivery_date'])); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6>Delivery Instructions</h6>
                                <p class="mb-0"><?php echo $order['delivery_instructions'] ? htmlspecialchars($order['delivery_instructions']) : 'None provided'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 