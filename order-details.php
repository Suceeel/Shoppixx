<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Get order ID
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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

// Redirect if order not found or doesn't belong to user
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
    <title>Order Details #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?> | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Order Details #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h2>
            <a href="orders.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Order Items</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?php echo htmlspecialchars(uploadUrl($item['product_image'])); ?>" 
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                     class="me-3"
                                     style="width: 80px; height: 80px; object-fit: contain;">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                    <p class="mb-1">
                                        Quantity: <?php echo $item['quantity']; ?> × 
                                        NPR <?php echo number_format($item['price'], 2); ?>
                                    </p>
                                    <p class="mb-0 text-end">
                                        <strong>
                                            NPR <?php echo number_format($item['quantity'] * $item['price'], 2); ?>
                                        </strong>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <p class="d-flex justify-content-between mb-2">
                            <span>Order Date:</span>
                            <span><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></span>
                        </p>
                        <p class="d-flex justify-content-between mb-2">
                            <span>Status:</span>
                            <span class="badge bg-<?php 
                                echo match($order['order_status']) {
                                    'Pending' => 'warning',
                                    'Processing' => 'info',
                                    'Shipped' => 'primary',
                                    'Delivered' => 'success',
                                    'Cancelled' => 'danger',
                                    default => 'secondary'
                                };
                            ?>">
                                <?php echo $order['order_status']; ?>
                            </span>
                        </p>
                        <p class="d-flex justify-content-between mb-2">
                            <span>Total Items:</span>
                            <span><?php echo count($orderItems); ?></span>
                        </p>
                        <hr>
                        <p class="d-flex justify-content-between mb-0">
                            <strong>Total Amount:</strong>
                            <strong>NPR <?php echo number_format($order['total'], 2); ?></strong>
                        </p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Customer Details</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-1">
                            <strong>Name:</strong> 
                            <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                        </p>
                        <p class="mb-0">
                            <strong>Email:</strong> 
                            <?php echo htmlspecialchars($order['email']); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 