<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$featuredProducts = getProducts(null, 6);
$smartphones = getProducts('Smartphones', 3);
$watches = getProducts('Watches', 3);
$gaming = getProducts('Gaming Accessories', 3);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1>Discover Next-Gen Tech</h1>
                    <p>Experience the future of technology with our curated collection of premium smartphones, smartwatches, and gaming accessories. Elevate your digital lifestyle today.</p>
                    <a href="shop.php" class="btn btn-primary">Explore Collection</a>
                </div>
                <div class="col-lg-6 d-flex justify-content-center">
                    <img src="<?php echo htmlspecialchars(siteAsset('assets/images/hero-image.png')); ?>" alt="Latest Electronics" class="img-fluid" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="featured-products py-5">
        <div class="container">
            <h2 class="text-center mb-4">Featured Products</h2>
            <p class="text-center text-muted mb-5">Discover our handpicked selection of premium products</p>
            <div class="row">
                <?php foreach ($featuredProducts as $product): ?>
                <div class="col-md-4 mb-4">
                    <div class="card product-card h-100 shadow-sm">
                        <div class="product-image-container">
                            <img src="<?php echo htmlspecialchars(uploadUrl($product['image'])); ?>" 
                                 class="card-img-top p-3" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 style="height: 250px; object-fit: contain;">
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-truncate"><?php echo $product['name']; ?></h5>
                            <p class="card-text text-muted mb-2"><?php echo $product['category']; ?></p>
                            <h6 class="card-subtitle mb-3 text-primary">NPR <?php echo number_format($product['price'], 2); ?></h6>
                            <div class="mt-auto d-flex gap-2">
                                <a href="product-details.php?id=<?php echo $product['id']; ?>" class="btn btn-primary flex-grow-1">
                                    <i class="fas fa-info-circle"></i> Details
                                </a>
                                <?php if (isLoggedIn()): ?>
                                    <button class="btn btn-outline-primary add-to-cart" data-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-cart-plus"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center mt-4">
                <a href="shop.php" class="btn btn-outline-primary btn-lg">
                    View All Products <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Categories -->
    <section class="categories py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Shop by Category</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card category-card">
                        <div class="card-body text-center">
                            <i class="fas fa-mobile-alt fa-3x mb-3"></i>
                            <h3>Smartphones</h3>
                            <p>Latest models from top brands</p>
                            <a href="shop.php?category=Smartphones" class="btn btn-outline-primary">Browse</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card category-card">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-3x mb-3"></i>
                            <h3>Watches</h3>
                            <p>Smart and luxury timepieces</p>
                            <a href="shop.php?category=Watches" class="btn btn-outline-primary">Browse</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card category-card">
                        <div class="card-body text-center">
                            <i class="fas fa-gamepad fa-3x mb-3"></i>
                            <h3>Gaming Accessories</h3>
                            <p>Consoles, controllers and more</p>
                            <a href="shop.php?category=Gaming+Accessories" class="btn btn-outline-primary">Browse</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
</body>
</html>