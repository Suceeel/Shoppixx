<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    redirect('login.php');
}

// Handle remove item from cart
if (isset($_GET['remove'])) {
    $productId = (int)$_GET['remove'];
    
    try {
        $db->begin_transaction();
        
        $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $_SESSION['user_id'], $productId);
        $stmt->execute();
        
        $db->commit();
        $_SESSION['success'] = "Item removed from cart";
    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['error'] = "Failed to remove item from cart";
    }
    
    redirect('cart.php');
}

// Handle update quantities
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    try {
        $db->begin_transaction();
        
        foreach ($_POST['quantities'] as $productId => $quantity) {
            $productId = (int)$productId;
            $quantity = (int)$quantity;
            
            // Verify product stock
            $stmt = $db->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $productId);
            $stmt->execute();
            $stock = $stmt->get_result()->fetch_assoc()['stock'];
            
            if ($quantity > $stock) {
                throw new Exception("Cannot add more items than available in stock");
            }
            
            if ($quantity <= 0) {
                $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->bind_param("ii", $_SESSION['user_id'], $productId);
            } else {
                $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $stmt->bind_param("iii", $quantity, $_SESSION['user_id'], $productId);
            }
            $stmt->execute();
        }
        
        $db->commit();
        $_SESSION['success'] = "Cart updated successfully";
    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['error'] = $e->getMessage();
    }
    
    redirect('cart.php');
}

// Get cart items with product details
$stmt = $db->prepare("
    SELECT p.id, p.name, p.price, p.image, p.stock, c.quantity 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$cartItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate totals
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

// Update the free shipping threshold
$shipping = 200; // Base shipping cost in NPR
$freeShippingThreshold = 5000; // Free shipping threshold in NPR

// Update the shipping logic
if ($subtotal >= $freeShippingThreshold) {
    $shipping = 0;
}

$total = $subtotal + $shipping;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="cart-section py-5">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Shopping Cart</li>
                </ol>
            </nav>

            <h2 class="mb-4">Shopping Cart</h2>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (empty($cartItems)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-shopping-cart fa-4x text-muted mb-4"></i>
                    <h3>Your cart is empty</h3>
                    <p class="text-muted">Looks like you haven't added any items to your cart yet.</p>
                    <a href="shop.php" class="btn btn-primary mt-3">
                        <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-lg-8">
                        <form method="POST" id="cart-form">
                            <div class="card mb-4">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Price</th>
                                                    <th>Quantity</th>
                                                    <th>Total</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($cartItems as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo htmlspecialchars(uploadUrl($item['image'])); ?>" 
                                                                 class="img-thumbnail me-3" 
                                                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                                 style="width: 80px; height: 80px; object-fit: contain;">
                                                            <div>
                                                                <h6 class="mb-0">
                                                                    <a href="product-details.php?id=<?php echo $item['id']; ?>" class="text-dark">
                                                                        <?php echo htmlspecialchars($item['name']); ?>
                                                                    </a>
                                                                </h6>
                                                                <?php if ($item['quantity'] > $item['stock']): ?>
                                                                    <small class="text-danger">Only <?php echo $item['stock']; ?> items available</small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>NPR <?php echo number_format($item['price'], 2); ?></td>
                                                    <td>
                                                        <div class="quantity-control" style="width: 120px;">
                                                            <div class="input-group">
                                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="updateQuantity(this, -1)">
                                                                    <i class="fas fa-minus"></i>
                                                                </button>
                                                                <input type="number" 
                                                                       class="form-control form-control-sm text-center quantity-input"
                                                                       name="quantities[<?php echo $item['id']; ?>]" 
                                                                       value="<?php echo $item['quantity']; ?>"
                                                                       min="1"
                                                                       max="<?php echo $item['stock']; ?>"
                                                                       data-price="<?php echo $item['price']; ?>"
                                                                       onchange="updateItemTotal(this)">
                                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="updateQuantity(this, 1)">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="item-total">NPR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                                    <td>
                                                        <a href="cart.php?remove=<?php echo $item['id']; ?>" 
                                                           class="btn btn-sm btn-outline-danger"
                                                           onclick="return confirm('Are you sure you want to remove this item?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mt-4">
                                        <a href="shop.php" class="btn btn-outline-primary">
                                            <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                                        </a>
                                        <button type="submit" name="update_cart" class="btn btn-primary update-cart-btn">
                                            <i class="fas fa-sync-alt me-2"></i>Update Cart
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Order Summary</h5>
                                <hr>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Subtotal:</span>
                                    <span id="subtotal">NPR <?php echo number_format($subtotal, 2); ?></span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping:</span>
                                    <span id="shipping">NPR <?php echo number_format($shipping, 2); ?></span>
                                </div>
                                
                                <?php if ($subtotal >= $freeShippingThreshold): ?>
                                    <div class="alert alert-success py-2 mb-3">
                                        <i class="fas fa-check-circle me-2"></i>Free shipping applied!
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info py-2 mb-3">
                                        <i class="fas fa-info-circle me-2"></i>Add NPR <?php echo number_format($freeShippingThreshold - $subtotal, 2); ?> more for free shipping
                                    </div>
                                <?php endif; ?>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between mb-3">
                                    <strong>Total:</strong>
                                    <strong id="total">NPR <?php echo number_format($total, 2); ?></strong>
                                </div>
                                
                                <a href="checkout.php" class="btn btn-success w-100">
                                    Proceed to Checkout <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function updateQuantity(btn, change) {
        const input = btn.parentElement.querySelector('input');
        let newValue = parseInt(input.value) + change;
        
        // Ensure value is within min/max bounds
        newValue = Math.max(parseInt(input.min), Math.min(parseInt(input.max), newValue));
        
        input.value = newValue;
        updateItemTotal(input);
    }

    function updateItemTotal(quantityInput) {
        const quantity = parseInt(quantityInput.value);
        const price = parseFloat(quantityInput.dataset.price);
        const row = quantityInput.closest('tr');
        const totalCell = row.querySelector('.item-total');
        totalCell.textContent = 'NPR ' + (price * quantity).toFixed(2);
        
        updateOrderSummary();
    }

    function updateOrderSummary() {
        const itemTotals = document.querySelectorAll('.item-total');
        let subtotal = 0;
        
        itemTotals.forEach(cell => {
            const amount = parseFloat(cell.textContent.replace('NPR ', ''));
            subtotal += amount;
        });
        
        const shipping = subtotal >= <?php echo $freeShippingThreshold; ?> ? 0 : <?php echo $shipping; ?>;
        const total = subtotal + shipping;
        
        document.getElementById('subtotal').textContent = 'NPR ' + subtotal.toFixed(2);
        document.getElementById('shipping').textContent = 'NPR ' + shipping.toFixed(2);
        document.getElementById('total').textContent = 'NPR ' + total.toFixed(2);
    }

    // Add loading state to update cart button
    document.getElementById('cart-form')?.addEventListener('submit', function(e) {
        const btn = this.querySelector('.update-cart-btn');
        btn.classList.add('loading');
        btn.disabled = true;
    });
    </script>
</body>
</html>
