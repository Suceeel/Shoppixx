<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get filters from URL
$category = isset($_GET['category']) ? $_GET['category'] : null;
$search = isset($_GET['search']) ? $_GET['search'] : null;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$brand_id = isset($_GET['brand_id']) ? (int)$_GET['brand_id'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$order = isset($_GET['order']) ? $_GET['order'] : 'ASC';

// Build filters array
$filters = [];
if ($min_price > 0) $filters['min_price'] = $min_price;
if ($max_price > 0) $filters['max_price'] = $max_price;
if ($brand_id > 0) $filters['brand_id'] = $brand_id;
$filters['sort'] = $sort;
$filters['order'] = $order;

// Get products based on category, search, or filters
if ($search) {
    $stmt = $db->prepare("
        SELECT p.*, b.name as brand_name,
        (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
        (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) as review_count
        FROM products p 
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE p.name LIKE ? OR p.description LIKE ?
    ");
    $searchTerm = "%$search%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
} else {
    $products = getProducts($category, null, $filters);
}

if (!isset($products)) {
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get all brands for filter
$brands = getAllBrands();

// Get price range for filter
$priceRange = $db->query("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products")->fetch_assoc();

$page_title = $category ? "$category - Shop" : "Shop";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> | <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <style>
        .product-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border: none;
            background: #fff;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .card-img-wrapper {
            padding: 1rem;
            background: #f8f9fa;
        }

        .product-card .card-img-top {
            height: 200px;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .product-card:hover .card-img-top {
            transform: scale(1.05);
        }

        .product-card .card-title {
            font-size: 1.1rem;
            font-weight: 500;
            line-height: 1.3;
        }

        .product-card .btn {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .product-card .btn-outline-danger:hover {
            background-color: #dc3545;
            color: white;
        }

        .input-group .form-control:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }

        .input-group .btn-danger {
            border-color: #dc3545;
        }

        .input-group .btn-danger:hover {
            background-color: #bb2d3b;
            border-color: #bb2d3b;
        }

        .rating-stars {
            color: #ffc107;
        }

        .filter-sidebar {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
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
    </style>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>

    <div class="container py-5">
        <!-- Page Header -->
        <div class="row mb-4 align-items-center">
            <div class="col-md-6">
                <h2 class="mb-0">Our Products</h2>
                <?php if ($category): ?>
                    <div class="mt-2">
                        <span class="text-muted">Category:</span>
                        <span class="text-danger fw-semibold ms-2"><?php echo htmlspecialchars($category); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <form class="d-flex" action="shop.php" method="GET">
                    <div class="input-group">
                        <input type="search" class="form-control" name="search" 
                               placeholder="Search products..." 
                               value="<?php echo htmlspecialchars($search ?? ''); ?>">
                        <button class="btn btn-danger" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($search): ?>
            <div class="alert alert-info">
                Search results for: "<?php echo htmlspecialchars($search); ?>"
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Filters Sidebar -->
            <div class="col-lg-3 mb-4">
                <div class="filter-sidebar">
                    <h5 class="mb-3">Filters</h5>
                    
                    <form method="GET" id="filter-form">
                        <?php if ($category): ?>
                            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                        <?php endif; ?>
                        <?php if ($search): ?>
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <?php endif; ?>
                        
                        <!-- Price Range Filter -->
                        <div class="mb-4">
                            <h6>Price Range</h6>
                            <div class="row">
                                <div class="col-6">
                                    <label class="form-label small">Min</label>
                                    <input type="number" class="form-control form-control-sm" 
                                           name="min_price" placeholder="0" 
                                           value="<?php echo $min_price; ?>"
                                           min="0" max="<?php echo $priceRange['max_price']; ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small">Max</label>
                                    <input type="number" class="form-control form-control-sm" 
                                           name="max_price" placeholder="<?php echo $priceRange['max_price']; ?>" 
                                           value="<?php echo $max_price; ?>"
                                           min="0" max="<?php echo $priceRange['max_price']; ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Brand Filter -->
                        <div class="mb-4">
                            <h6>Brand</h6>
                            <select class="form-select form-select-sm" name="brand_id">
                                <option value="">All Brands</option>
                                <?php foreach ($brands as $brand): ?>
                                    <option value="<?php echo $brand['id']; ?>" 
                                            <?php echo $brand_id == $brand['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($brand['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Sort Options -->
                        <div class="mb-4">
                            <h6>Sort By</h6>
                            <select class="form-select form-select-sm" name="sort">
                                <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Name</option>
                                <option value="price" <?php echo $sort == 'price' ? 'selected' : ''; ?>>Price</option>
                                <option value="created_at" <?php echo $sort == 'created_at' ? 'selected' : ''; ?>>Newest</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <select class="form-select form-select-sm" name="order">
                                <option value="ASC" <?php echo $order == 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                                <option value="DESC" <?php echo $order == 'DESC' ? 'selected' : ''; ?>>Descending</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-filter me-1"></i>Apply Filters
                            </button>
                            <a href="shop.php<?php echo $category ? '?category=' . urlencode($category) : ''; ?>" 
                               class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="col-lg-9">
                <?php if (empty($products)): ?>
                    <div class="alert alert-info">
                        <?php if ($search): ?>
                            No products found matching your search.
                        <?php elseif ($category): ?>
                            No products available in this category yet.
                        <?php else: ?>
                            No products available yet.
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                        <?php foreach ($products as $product): ?>
                            <div class="col">
                                <div class="card h-100 product-card shadow-sm position-relative">
                                    <!-- Wishlist Button -->
                                    <?php if (isLoggedIn()): ?>
                                        <button class="btn btn-sm btn-light wishlist-btn <?php echo isInWishlist($_SESSION['user_id'], $product['id']) ? 'active' : ''; ?>"
                                                onclick="toggleWishlist(<?php echo $product['id']; ?>, this)"
                                                data-product-id="<?php echo $product['id']; ?>">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <div class="card-img-wrapper">
                                        <img src="<?php echo htmlspecialchars(uploadUrl($product['image'])); ?>" 
                                             class="card-img-top" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title mb-2"><?php echo htmlspecialchars($product['name']); ?></h5>
                                        <p class="card-text text-muted small mb-2">
                                            <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category']); ?>
                                        </p>
                                        <?php if (!empty($product['brand_name'])): ?>
                                            <p class="card-text text-muted small mb-2">
                                                <i class="fas fa-copyright me-1"></i><?php echo htmlspecialchars($product['brand_name']); ?>
                                            </p>
                                        <?php endif; ?>
                                        
                                        <!-- Rating Display -->
                                        <?php if ($product['avg_rating']): ?>
                                            <div class="mb-2">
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
                                                <small class="text-muted">(<?php echo $product['review_count']; ?> reviews)</small>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <p class="card-text fw-bold text-danger mb-3">
                                            NPR <?php echo number_format($product['price'], 2); ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-danger">
                                                <i class="fas fa-info-circle me-2"></i>Details
                                            </a>
                                            <?php if (isLoggedIn()): ?>
                                                <button type="button" 
                                                       class="btn btn-outline-danger add-to-cart-btn" 
                                                       data-product-id="<?php echo $product['id']; ?>">
                                                    <i class="fas fa-shopping-cart"></i>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-outline-secondary wishlist-btn ms-2 <?php echo isInWishlist($_SESSION['user_id'], $product['id']) ? 'active' : ''; ?>"
                                                        data-product-id="<?php echo $product['id']; ?>"
                                                        onclick="toggleWishlist(<?php echo $product['id']; ?>, this, true)">
                                                    <i class="fas fa-heart"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require_once 'includes/footer.php'; ?>
    
    <!-- Toast Container for Notifications -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3"></div>
    
    <script>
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
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }

    // Wishlist Toggle Function
    function toggleWishlist(productId, button, updateCount = false) {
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
                if (updateCount && typeof updateWishlistCount === 'function') {
                    updateWishlistCount();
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

    // Add to Cart Function
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            
            fetch('includes/add-to-cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&quantity=1`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message);
                    // Update cart count if function exists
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
    });
    </script>
</body>
</html> 
