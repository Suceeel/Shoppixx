<?php
// Get current page for active state
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>" href="index.php">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'products.php' ? 'active' : ''; ?>" href="products.php">
                    <i class="fas fa-box me-2"></i>
                    Products
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'orders.php' ? 'active' : ''; ?>" href="orders.php">
                    <i class="fas fa-shopping-cart me-2"></i>
                    Orders
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'users.php' ? 'active' : ''; ?>" href="users.php">
                    <i class="fas fa-users me-2"></i>
                    Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'categories.php' ? 'active' : ''; ?>" href="categories.php">
                    <i class="fas fa-tags me-2"></i>
                    Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'reviews.php' ? 'active' : ''; ?>" href="reviews.php">
                    <i class="fas fa-star me-2"></i>
                    Reviews
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Reports</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'sales-report.php' ? 'active' : ''; ?>" href="sales-report.php">
                    <i class="fas fa-chart-line me-2"></i>
                    Sales Report
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'inventory-report.php' ? 'active' : ''; ?>" href="inventory-report.php">
                    <i class="fas fa-warehouse me-2"></i>
                    Inventory Report
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Settings</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'site-settings.php' ? 'active' : ''; ?>" href="site-settings.php">
                    <i class="fas fa-cog me-2"></i>
                    Site Settings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $currentPage == 'payment-settings.php' ? 'active' : ''; ?>" href="payment-settings.php">
                    <i class="fas fa-credit-card me-2"></i>
                    Payment Settings
                </a>
            </li>
        </ul>
    </div>
</nav> 