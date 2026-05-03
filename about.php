<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - <?php echo SITE_NAME; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php require_once 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="text-center mb-4">About Shoppix</h1>
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h4 text-danger mb-3">Who We Are</h2>
                    <p>Welcome to Shoppix, your premier destination for cutting-edge electronics and tech accessories. Founded with a passion for technology and customer satisfaction, we've been serving our community with the latest and greatest in tech since 2023.</p>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm text-center">
                        <div class="card-body">
                            <i class="fas fa-shipping-fast text-danger fa-2x mb-3"></i>
                            <h3 class="h5">Fast Delivery</h3>
                            <p class="small mb-0">Quick and reliable shipping to your doorstep</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm text-center">
                        <div class="card-body">
                            <i class="fas fa-headset text-danger fa-2x mb-3"></i>
                            <h3 class="h5">24/7 Support</h3>
                            <p class="small mb-0">Always here to help with your queries</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm text-center">
                        <div class="card-body">
                            <i class="fas fa-shield-alt text-danger fa-2x mb-3"></i>
                            <h3 class="h5">Secure Shopping</h3>
                            <p class="small mb-0">Safe and secure payment methods</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h4 text-danger mb-3">Our Mission</h2>
                    <p>At Shoppix, we strive to provide our customers with the best shopping experience possible. We carefully curate our product selection to ensure quality and value, while maintaining competitive prices and excellent customer service.</p>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h4 text-danger mb-3">Why Choose Us</h2>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-check text-danger me-2"></i>Wide selection of premium products</li>
                        <li class="mb-2"><i class="fas fa-check text-danger me-2"></i>Competitive prices and regular deals</li>
                        <li class="mb-2"><i class="fas fa-check text-danger me-2"></i>Genuine products with warranty</li>
                        <li class="mb-2"><i class="fas fa-check text-danger me-2"></i>Expert customer support team</li>
                        <li><i class="fas fa-check text-danger me-2"></i>Easy returns and refunds</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 