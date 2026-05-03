<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Check and create necessary database tables
try {
    // Check if orders table exists with required structure
    $result = $db->query("SHOW TABLES LIKE 'orders'");
    if ($result->num_rows === 0) {
        // Drop existing tables if they exist
        $db->query("SET FOREIGN_KEY_CHECKS = 0");
        $db->query("DROP TABLE IF EXISTS order_items");
        $db->query("DROP TABLE IF EXISTS orders");
        $db->query("SET FOREIGN_KEY_CHECKS = 1");

        // Create orders table
        $db->query("
            CREATE TABLE orders (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                total DECIMAL(10,2) NOT NULL,
                shipping_address VARCHAR(255) NOT NULL,
                phone_number VARCHAR(20) NOT NULL,
                delivery_date DATE NOT NULL,
                delivery_instructions TEXT,
                payment_method VARCHAR(20) NOT NULL,
                order_status VARCHAR(20) NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Create order_items table
        $db->query("
            CREATE TABLE order_items (
                id INT PRIMARY KEY AUTO_INCREMENT,
                order_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (order_id) REFERENCES orders(id),
                FOREIGN KEY (product_id) REFERENCES products(id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
} catch (Exception $e) {
    die("Error setting up database: " . $e->getMessage());
}

// Get cart items or single product for "Buy Now"
$cartItems = [];
$buyNowProduct = null;

if (isset($_GET['product_id'])) {
    // Handle "Buy Now" functionality
    $productId = (int)$_GET['product_id'];
    $quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;
    
    $stmt = $db->prepare("SELECT id, name, price, image, stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $buyNowProduct = $stmt->get_result()->fetch_assoc();
    
    if ($buyNowProduct) {
        // Validate quantity against stock
        $quantity = min($quantity, $buyNowProduct['stock']);
        $quantity = max(1, $quantity); // Ensure minimum quantity is 1
        
        $buyNowProduct['quantity'] = $quantity;
        $cartItems[] = $buyNowProduct;
    }
} else {
    // Get regular cart items
    $stmt = $db->prepare("
        SELECT p.id, p.name, p.price, p.image, c.quantity 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $cartItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = $subtotal > 0 ? 200.00 : 0; // Flat rate shipping in NPR
$total = $subtotal + $shipping;

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (empty($cartItems)) {
        redirect('shop.php');
        exit;
    }
    // Validate required fields
    $required_fields = ['phone', 'city', 'area', 'ward', 'tole', 'delivery_date', 'payment_method'];
    $errors = [];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst($field) . " is required.";
        }
    }

    if (empty($errors)) {
        // Create shipping address string
        $shipping_address = sprintf(
            "Ward %s, %s, %s, %s",
            $_POST['ward'],
            $_POST['tole'],
            $_POST['area'],
            $_POST['city']
        );

        // Prepare order data
        $orderData = [
            'user_id' => $_SESSION['user_id'],
            'total' => $total,
            'shipping_address' => $shipping_address,
            'phone_number' => $_POST['phone'],
            'delivery_date' => $_POST['delivery_date'],
            'delivery_instructions' => $_POST['instructions'] ?? '',
            'payment_method' => $_POST['payment_method'],
            'cart_items' => $cartItems
        ];

        if ($_POST['payment_method'] === 'esewa') {
            // Store order data in session for eSewa payment
            $_SESSION['pending_order'] = $orderData;
            redirect('esewa-payment.php');
        } else {
            // For COD, create order immediately
            createOrder($orderData);
            redirect('order-confirmation.php');
        }
    } else {
        // Handle validation errors
        $_SESSION['checkout_errors'] = $errors;
    }
}

// Display validation errors if any
if (isset($_SESSION['checkout_errors'])) {
    $errors = $_SESSION['checkout_errors'];
    unset($_SESSION['checkout_errors']);
}

// If no items in cart and no direct purchase product, redirect to shop
if (empty($cartItems)) {
    redirect('shop.php');
    exit;
}

// Get user data
$user = getUserById($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="checkout-section py-5">
        <div class="container">
            <h2 class="mb-5">Checkout</h2>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h4 class="mb-4">Shipping Information</h4>
                            
                            <form method="POST" class="checkout-form">
                                <!-- Personal Information -->
                                <h5 class="mb-4">Personal Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="first_name">First Name</label>
                                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="last_name">Last Name</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="email">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                </div>

                                <!-- Contact Information -->
                                <h5 class="mt-4 mb-4">Contact Information</h5>
                                <div class="form-group">
                                    <label class="required" for="phone">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" required>
                                </div>

                                <!-- Delivery Address -->
                                <h5 class="mt-4 mb-4">Delivery Address</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="required" for="city">City</label>
                                            <select class="form-select" id="city" name="city" required>
                                                <option value="">Select City</option>
                                                <option value="Kathmandu">Kathmandu</option>
                                                <option value="Lalitpur">Lalitpur</option>
                                                <option value="Bhaktapur">Bhaktapur</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="required" for="area">Area</label>
                                            <select class="form-select" id="area" name="area" required>
                                                <option value="">Select Area</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="required" for="ward">Ward Number</label>
                                            <input type="number" class="form-control" id="ward" name="ward" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="required" for="tole">Tole/Street</label>
                                            <input type="text" class="form-control" id="tole" name="tole" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="instructions">Delivery Instructions (Optional)</label>
                                    <textarea class="form-control" id="instructions" name="instructions" rows="3" placeholder="Add any special instructions for delivery"></textarea>
                                </div>

                                <div class="form-group">
                                    <label class="required" for="delivery_date">Delivery Date</label>
                                    <div class="delivery-date">
                                        <input type="date" class="form-control" id="delivery_date" name="delivery_date" required>
                                    </div>
                                    <div class="delivery-note">* Delivery is available between 10 AM to 6 PM</div>
                                </div>

                                <!-- Payment Method -->
                                <h5 class="mt-4 mb-4">Payment Method</h5>
                                <div class="form-group">
                                    <div class="payment-methods">
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked required>
                                            <label class="form-check-label d-flex align-items-center" for="cod">
                                                <i class="fas fa-money-bill-wave me-2 text-success"></i>
                                                Cash on Delivery
                                                <small class="text-muted ms-2">(Pay when you receive)</small>
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" id="esewa" value="esewa" required>
                                            <label class="form-check-label d-flex align-items-center" for="esewa">
                                                <img src="<?php echo htmlspecialchars(siteAsset('assets/images/esewa-logo.png')); ?>" alt="eSewa" class="payment-logo me-2" style="height: 20px;">
                                                eSewa
                                                <small class="text-muted ms-2">(Pay instantly via eSewa)</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">
                                
                                <button type="submit" class="btn btn-danger w-100 btn-lg">
                                    Place Order <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mb-4">Order Summary</h4>
                            
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cartItems as $item): ?>
                                        <tr>
                                            <td><?php echo $item['name']; ?> × <?php echo $item['quantity']; ?></td>
                                            <td>NPR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th>Subtotal</th>
                                            <td>NPR <?php echo number_format($subtotal, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Shipping</th>
                                            <td>NPR <?php echo number_format($shipping, 2); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Total</th>
                                            <td>NPR <?php echo number_format($total, 2); ?></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
    
    <!-- Custom JS -->
    <script src="assets/js/checkout.js"></script>
</body>
</html>