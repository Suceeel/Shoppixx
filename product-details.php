<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_GET['id'])) {
    die("No product ID provided");
}

$productId = (int)$_GET['id'];
$product = getProductById($productId);

if (!$product) {
    die("Product not found with ID: " . $productId);
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Please login to submit a review";
        redirect('login.php');
    }
    
    $rating = (int)$_POST['rating'];
    $reviewText = sanitizeInput($_POST['review_text']);
    
    if ($rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Invalid rating";
    } elseif (empty($reviewText)) {
        $_SESSION['error'] = "Review text is required";
    } else {
        if (addReview($_SESSION['user_id'], $productId, $rating, $reviewText)) {
            $_SESSION['success'] = "Review submitted successfully. It will be visible after approval.";
        } else {
            $_SESSION['error'] = "Failed to submit review";
        }
    }
    
    redirect("product-details.php?id=$productId");
}

// Get product reviews
$reviews = getProductReviews($productId);
$averageRating = getAverageRating($productId);

// Get product images (assuming there's a product_images table)
$stmt = $db->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();
$productImages = [];

if ($result->num_rows > 0) {
    $productImages = $result->fetch_all(MYSQLI_ASSOC);
} else {
    // If no images found in product_images table, use the main product image
    $productImages[] = ['image_path' => $product['image']];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .rating-stars {
            color: #ffc107;
        }
        .review-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        .wishlist-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 10;
        }
        .wishlist-btn.active {
            color: #dc3545;
        }
        .wishlist-btn:hover {
            color: #dc3545;
        }
        .thumbnail {
            width: 60px;
            height: 60px;
            object-fit: cover;
            cursor: pointer;
            border: 2px solid transparent;
            border-radius: 5px;
            transition: border-color 0.3s;
        }
        .thumbnail.active {
            border-color: #007bff;
        }
        .main-image {
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="product-details py-5">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
                    <li class="breadcrumb-item"><a href="shop.php?category=<?php echo urlencode($product['category']); ?>"><?php echo htmlspecialchars($product['category']); ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
                </ol>
            </nav>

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

            <div class="row">
                <div class="col-md-6">
                    <div class="product-gallery position-relative">
                        <!-- Wishlist Button -->
                        <?php if (isLoggedIn()): ?>
                            <button class="btn btn-light wishlist-btn <?php echo isInWishlist($_SESSION['user_id'], $product['id']) ? 'active' : ''; ?>"
                                    onclick="toggleWishlist(<?php echo $product['id']; ?>, this)"
                                    data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-heart"></i>
                            </button>
                        <?php endif; ?>
                        
                        <div class="main-image mb-3">
                            <img src="<?php echo htmlspecialchars(uploadUrl($productImages[0]['image_path'])); ?>" 
                                 class="img-fluid" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 id="main-product-image">
                        </div>
                        <?php if (count($productImages) > 1): ?>
                        <div class="thumbnails">
                            <?php foreach ($productImages as $index => $image): ?>
                            <img src="<?php echo htmlspecialchars(uploadUrl($image['image_path'])); ?>" 
                                 class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?> thumbnail"
                                 onclick="updateMainImage(this.src, this)">
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                    <p class="text-muted"><?php echo htmlspecialchars($product['category']); ?></p>
                    
                    <?php if (!empty($product['brand_name'])): ?>
                        <p class="text-muted">
                            <i class="fas fa-copyright me-1"></i><?php echo htmlspecialchars($product['brand_name']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <!-- Rating Display -->
                    <?php if ($product['avg_rating']): ?>
                        <div class="mb-3">
                            <div class="rating-stars">
                                <?php
                                $rating = round($product['avg_rating']);
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $rating) {
                                        echo '<i class="fas fa-star"></i>';
                                    } else {
                                        echo '<i class="far fa-star"></i>';
                                    }
                                }
                                ?>
                            </div>
                            <span class="ms-2"><?php echo number_format($product['avg_rating'], 1); ?> (<?php echo $product['review_count']; ?> reviews)</span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-flex align-items-center mb-3">
                        <h3 class="me-3 mb-0">NPR <?php echo number_format($product['price'], 2); ?></h3>
                        <?php if ($product['stock'] > 0): ?>
                            <span class="badge bg-success">In Stock</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <h5>Description</h5>
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    </div>
                    
                    <?php if (isLoggedIn()): ?>
                        <form class="mb-4" id="add-to-cart-form">
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <label for="quantity" class="form-label">Quantity:</label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="quantity" 
                                           name="quantity" 
                                           value="1" 
                                           min="1" 
                                           max="<?php echo $product['stock']; ?>"
                                           style="width: 80px;">
                                </div>
                                <div class="col">
                                    <small class="text-muted"><?php echo $product['stock']; ?> units available</small>
                                </div>
                            </div>
                            <div class="d-flex gap-3 mt-3">
                                <button type="submit" class="btn btn-primary" <?php echo $product['stock'] > 0 ? '' : 'disabled'; ?>>
                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                </button>
                                <button type="button" 
                                   onclick="buyNow(<?php echo $product['id']; ?>)"
                                   class="btn btn-success" 
                                   <?php echo $product['stock'] > 0 ? '' : 'disabled'; ?>>
                                    Buy Now
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info">
                            Please <a href="login.php">login</a> to add this product to your cart.
                        </div>
                    <?php endif; ?>

                    <!-- Additional Product Information -->
                    <div class="product-info mt-4">
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="fas fa-truck me-2"></i>Free Shipping</h6>
                                <small class="text-muted">On orders over NPR 5000</small>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-undo me-2"></i>Easy Returns</h6>
                                <small class="text-muted">30 day return policy</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Reviews Section -->
    <section class="reviews-section py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <h3 class="mb-4">Customer Reviews</h3>
                    
                    <?php if (empty($reviews)): ?>
                        <div class="alert alert-info">
                            No reviews yet. Be the first to review this product!
                        </div>
                    <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                            <div class="review-card p-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></h6>
                                        <div class="rating-stars">
                                            <?php
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $review['rating']) {
                                                    echo '<i class="fas fa-star"></i>';
                                                } else {
                                                    echo '<i class="far fa-star"></i>';
                                                }
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo timeAgo($review['created_at']); ?></small>
                                </div>
                                <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Write a Review</h5>
                            <?php if (isLoggedIn()): ?>
                                <form method="POST" class="review-form">
                                    <div class="mb-3">
                                        <label class="form-label">Rating</label>
                                        <div class="star-rating" style="font-size:2rem; color:#ffc107;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="star" data-value="<?php echo $i; ?>" style="cursor:pointer;">
                                                    <i class="far fa-star"></i>
                                                </span>
                                            <?php endfor; ?>
                                            <input type="hidden" name="rating" id="ratingInput" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="review_text" class="form-label">Your Review</label>
                                        <textarea class="form-control" id="review_text" name="review_text" rows="3" required></textarea>
                                    </div>
                                    <button type="submit" name="submit_review" class="btn btn-danger w-100">Submit Review</button>
                                </form>
                                <script>
                                // Star rating interaction
                                document.querySelectorAll('.star-rating .star').forEach(function(star) {
                                    star.addEventListener('click', function() {
                                        var value = this.getAttribute('data-value');
                                        document.getElementById('ratingInput').value = value;
                                        document.querySelectorAll('.star-rating .star i').forEach(function(icon, idx) {
                                            icon.className = idx < value ? 'fas fa-star' : 'far fa-star';
                                        });
                                    });
                                });
                                </script>
                            <?php else: ?>
                                <p class="text-muted">Please <a href="login.php">login</a> to write a review.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Related Products -->
    <section class="related-products py-5">
        <div class="container">
            <h3 class="mb-4">You may also like</h3>
            <div class="row">
                <?php 
                $relatedProducts = getProducts($product['category'], 3);
                foreach ($relatedProducts as $related): 
                    if ($related['id'] != $product['id']) : ?>
                    <div class="col-md-4 mb-4">
                        <div class="card product-card h-100">
                            <img src="<?php echo htmlspecialchars(uploadUrl($related['image'])); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($related['name']); ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($related['name']); ?></h5>
                                <p class="card-text">NPR <?php echo number_format($related['price'], 2); ?></p>
                                <a href="product-details.php?id=<?php echo $related['id']; ?>" class="btn btn-primary">View Details</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Toast Container for Notifications -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3"></div>

    <?php include 'includes/footer.php'; ?>

    <script>
    // Image Gallery
    function updateMainImage(src, thumbnail) {
        document.getElementById('main-product-image').src = src;
        document.querySelectorAll('.thumbnail').forEach(thumb => thumb.classList.remove('active'));
        thumbnail.classList.add('active');
    }

    // Show Toast Notification
    function showToast(message, type = 'success') {
        const toastContainer = document.querySelector('.toast-container');
        const toast = document.createElement('div');
        toast.className = `toast show bg-${type} text-white`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="toast-body">
                ${message}
                <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="toast"></button>
            </div>
        `;
        toastContainer.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }

    // Wishlist Toggle Function
    function toggleWishlist(productId, button) {
        fetch('includes/wishlist-actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=toggle&product_id=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message);
                if (data.in_wishlist) {
                    button.classList.add('active');
                } else {
                    button.classList.remove('active');
                }
            } else {
                showToast(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred', 'danger');
        });
    }

    // Add to Cart Form
    document.getElementById('add-to-cart-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const quantity = document.getElementById('quantity').value;
        
        fetch('includes/add-to-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=<?php echo $product['id']; ?>&quantity=${quantity}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message);
                if (typeof updateCartCount === 'function') {
                    updateCartCount();
                }
            } else {
                showToast(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred', 'danger');
        });
    });

    // Buy Now Function
    function buyNow(productId) {
        const quantity = document.getElementById('quantity').value;
        window.location.href = `checkout.php?product_id=${productId}&quantity=${quantity}`;
    }
    </script>
</body>
</html>
