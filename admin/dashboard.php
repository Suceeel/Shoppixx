<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit();
}

// Get counts for dashboard
$userCount = $db->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 0")->fetch_assoc()['count'];
$productCount = $db->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$orderCount = $db->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$reviewCount = $db->query("SELECT COUNT(*) as count FROM product_reviews")->fetch_assoc()['count'];
$pendingReviewCount = $db->query("SELECT COUNT(*) as count FROM product_reviews WHERE is_approved = 0")->fetch_assoc()['count'];
$wishlistCount = $db->query("SELECT COUNT(*) as count FROM wishlist")->fetch_assoc()['count'];
$faqCount = $db->query("SELECT COUNT(*) as count FROM chatbot_faq WHERE is_active = 1")->fetch_assoc()['count'];

// Get recent orders
$recentOrders = $db->query("
    SELECT o.*, u.first_name, u.last_name, COUNT(oi.id) as item_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get recent reviews
$recentReviews = $db->query("
    SELECT r.*, u.first_name, u.last_name, p.name as product_name
    FROM product_reviews r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.id
    ORDER BY r.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 250px;
            background-color: #343a40;
            padding-top: 1rem;
            z-index: 1;
        }
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        .sidebar-link {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            padding: 0.75rem 1.25rem;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }
        .sidebar-link:hover, .sidebar-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sidebar-link i {
            width: 24px;
            margin-right: 0.5rem;
        }
        .stat-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .logout-link {
            color: #dc3545;
        }
        .logout-link:hover {
            background-color: #dc3545;
            color: white;
        }
        .rating-stars {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="px-3 mb-4">
            <h4 class="text-white">Admin Panel</h4>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="sidebar-link active">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </a>
            <a href="users.php" class="sidebar-link">
                <i class="fas fa-users"></i>
                Users
            </a>
            <a href="products.php" class="sidebar-link">
                <i class="fas fa-box"></i>
                Products
            </a>
            <a href="orders.php" class="sidebar-link">
                <i class="fas fa-shopping-cart"></i>
                Orders
            </a>
            <a href="reviews.php" class="sidebar-link">
                <i class="fas fa-star"></i>
                Reviews
            </a>
            <a href="chatbot-faq.php" class="sidebar-link">
                <i class="fas fa-robot"></i>
                Chatbot FAQ
            </a>
            <div class="mt-auto">
                <a href="logout.php" class="sidebar-link logout-link">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4">Dashboard Overview</h2>
            
            <!-- Statistics Cards -->
            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="card stat-card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title mb-0">Total Users</h6>
                                    <h2 class="mt-2 mb-0"><?php echo $userCount; ?></h2>
                                </div>
                                <i class="fas fa-users fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="card stat-card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title mb-0">Total Products</h6>
                                    <h2 class="mt-2 mb-0"><?php echo $productCount; ?></h2>
                                </div>
                                <i class="fas fa-box fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="card stat-card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title mb-0">Total Orders</h6>
                                    <h2 class="mt-2 mb-0"><?php echo $orderCount; ?></h2>
                                </div>
                                <i class="fas fa-shopping-cart fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="card stat-card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title mb-0">Total Reviews</h6>
                                    <h2 class="mt-2 mb-0"><?php echo $reviewCount; ?></h2>
                                    <small><?php echo $pendingReviewCount; ?> pending</small>
                                </div>
                                <i class="fas fa-star fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Stats Row -->
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card stat-card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title mb-0">Wishlist Items</h6>
                                    <h2 class="mt-2 mb-0"><?php echo $wishlistCount; ?></h2>
                                </div>
                                <i class="fas fa-heart fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card stat-card bg-secondary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title mb-0">Active FAQs</h6>
                                    <h2 class="mt-2 mb-0"><?php echo $faqCount; ?></h2>
                                </div>
                                <i class="fas fa-robot fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card stat-card bg-dark text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title mb-0">Quick Actions</h6>
                                    <div class="mt-2">
                                        <a href="reviews.php?status=pending" class="btn btn-sm btn-warning me-2">
                                            Review Pending
                                        </a>
                                        <a href="chatbot-faq.php" class="btn btn-sm btn-info">
                                            Manage FAQ
                                        </a>
                                    </div>
                                </div>
                                <i class="fas fa-cogs fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="row">
                <!-- Recent Orders -->
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Recent Orders</h5>
                            <a href="orders.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentOrders)): ?>
                                <p class="text-muted">No recent orders</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Order ID</th>
                                                <th>Customer</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentOrders as $order): ?>
                                                <tr>
                                                    <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                                    <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                                    <td>NPR <?php echo number_format($order['total'], 2); ?></td>
                                                    <td>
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
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Reviews -->
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Recent Reviews</h5>
                            <a href="reviews.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recentReviews)): ?>
                                <p class="text-muted">No recent reviews</p>
                            <?php else: ?>
                                <?php foreach ($recentReviews as $review): ?>
                                    <div class="border-bottom pb-2 mb-2">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($review['product_name']); ?></h6>
                                                <div class="rating-stars mb-1">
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
                                                <small class="text-muted">
                                                    By <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?>
                                                </small>
                                            </div>
                                            <span class="badge bg-<?php echo $review['is_approved'] ? 'success' : 'warning'; ?>">
                                                <?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
