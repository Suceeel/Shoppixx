<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'wishlist.php';
    redirect('login.php');
}

// Handle remove from wishlist
if (isset($_GET['remove'])) {
    $productId = (int)$_GET['remove'];
    if (removeFromWishlist($_SESSION['user_id'], $productId)) {
        $_SESSION['success'] = "Product removed from wishlist";
    } else {
        $_SESSION['error'] = "Failed to remove product from wishlist";
    }
    redirect('wishlist.php');
}

// Handle add to cart from wishlist
if (isset($_GET['add_to_cart'])) {
    $productId = (int)$_GET['add_to_cart'];
    $quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;
    
    // Check if already in cart
    $stmt = $db->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $_SESSION['user_id'], $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update quantity
        $currentQty = $result->fetch_assoc()['quantity'];
        $newQty = $currentQty + $quantity;
        
        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("iii", $newQty, $_SESSION['user_id'], $productId);
    } else {
        // Add new item
        $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $_SESSION['user_id'], $productId, $quantity);
    }
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Product added to cart";
    } else {
        $_SESSION['error'] = "Failed to add product to cart";
    }
    redirect('wishlist.php');
}

$wishlistItems = getWishlist($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .wishlist-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border: none;
            background: #fff;
        }
        .wishlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }
        .product-image {
            height: 200px;
            object-fit: contain;
            padding: 1rem;
        }
        .rating-stars {
            color: #ffc107;
        }
        .empty-wishlist {
            text-align: center;
            padding: 4rem 0;
        }
        .empty-wishlist i {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="wishlist-section py-5">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">My Wishlist</li>
                </ol>
            </nav>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">My Wishlist</h2>
                <span class="text-muted"><?php echo count($wishlistItems); ?> item(s)</span>
            </div>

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

            <?php if (empty($wishlistItems)): ?>
                <div class="empty-wishlist">
                    <i class="fas fa-heart"></i>
                    <h3>Your wishlist is empty</h3>
                    <p class="text-muted">Start adding products to your wishlist to save them for later.</p>
                    <a href="shop.php" class="btn btn-primary">
                        <i class="fas fa-shopping-bag me-2"></i>Start Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
                    <?php foreach ($wishlistItems as $item): ?>
                        <div class="col">
                            <div class="card wishlist-card h-100 shadow-sm">
                                <div class="position-relative">
                                    <img src="<?php echo htmlspecialchars(uploadUrl($item['image'])); ?>" 
                                         class="card-img-top product-image" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <div class="position-absolute top-0 end-0 p-2">
                                        <a href="wishlist.php?remove=<?php echo $item['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Remove this item from wishlist?')">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h6 class="card-title text-truncate"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <p class="card-text text-muted small mb-2">
                                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($item['category']); ?>
                                    </p>
                                    <?php if (!empty($item['brand_name'])): ?>
                                        <p class="card-text text-muted small mb-2">
                                            <i class="fas fa-copyright me-1"></i><?php echo htmlspecialchars($item['brand_name']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <!-- Rating Display -->
                                    <?php if (isset($item['avg_rating']) && $item['avg_rating']): ?>
                                        <div class="mb-2">
                                            <div class="rating-stars">
                                                <?php
                                                $rating = round($item['avg_rating']);
                                                for ($i = 1; $i <= 5; $i++) {
                                                    if ($i <= $rating) {
                                                        echo '<i class="fas fa-star"></i>';
                                                    } else {
                                                        echo '<i class="far fa-star"></i>';
                                                    }
                                                }
                                                ?>
                                            </div>
                                            <small class="text-muted">(<?php echo $item['review_count']; ?> reviews)</small>
                                        </div>
                                    <?php else: ?>
                                        <div class="mb-2 text-muted small">No rating yet</div>
                                    <?php endif; ?>
                                    
                                    <h6 class="card-subtitle mb-3 text-primary">NPR <?php echo number_format($item['price'], 2); ?></h6>
                                    
                                    <div class="mt-auto">
                                        <div class="d-grid gap-2">
                                            <a href="product-details.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-eye me-1"></i>View Details
                                            </a>
                                            <?php if ($item['stock'] > 0): ?>
                                                <a href="wishlist.php?add_to_cart=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-secondary btn-sm" disabled>
                                                    <i class="fas fa-times me-1"></i>Out of Stock
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>Added <?php echo timeAgo($item['added_date']); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Bulk Actions -->
                <div class="mt-4 p-3 bg-light rounded">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h6 class="mb-0">Bulk Actions</h6>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="shop.php" class="btn btn-outline-primary me-2">
                                <i class="fas fa-shopping-bag me-1"></i>Continue Shopping
                            </a>
                            <a href="cart.php" class="btn btn-primary">
                                <i class="fas fa-shopping-cart me-1"></i>View Cart
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 