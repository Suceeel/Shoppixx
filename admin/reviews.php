<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit();
}

// Handle review actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $reviewId = (int)($_POST['review_id'] ?? 0);
    
    switch ($action) {
        case 'approve':
            if (approveReview($reviewId)) {
                $_SESSION['success'] = "Review approved successfully";
            } else {
                $_SESSION['error'] = "Failed to approve review";
            }
            break;
            
        case 'delete':
            if (deleteReview($reviewId)) {
                $_SESSION['success'] = "Review deleted successfully";
            } else {
                $_SESSION['error'] = "Failed to delete review";
            }
            break;
    }
    
    header('Location: reviews.php');
    exit();
}

// Get reviews with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$status = $_GET['status'] ?? 'all';

$whereClause = "";
if ($status === 'pending') {
    $whereClause = "WHERE r.is_approved = 0";
} elseif ($status === 'approved') {
    $whereClause = "WHERE r.is_approved = 1";
}

$stmt = $db->prepare("
    SELECT r.*, u.first_name, u.last_name, u.email, p.name as product_name, p.image as product_image
    FROM product_reviews r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.id
    $whereClause
    ORDER BY r.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get total count for pagination
$countStmt = $db->prepare("
    SELECT COUNT(*) as total FROM product_reviews r
    $whereClause
");
$countStmt->execute();
$totalReviews = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalReviews / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews - Admin Dashboard</title>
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
        .rating-stars {
            color: #ffc107;
        }
        .review-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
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
            <a href="dashboard.php" class="sidebar-link">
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
            <a href="reviews.php" class="sidebar-link active">
                <i class="fas fa-star"></i>
                Reviews
            </a>
            <a href="chatbot-faq.php" class="sidebar-link">
                <i class="fas fa-robot"></i>
                Chatbot FAQ
            </a>
            <div class="mt-auto">
                <a href="logout.php" class="sidebar-link text-danger">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Reviews</h2>
                <div class="btn-group" role="group">
                    <a href="reviews.php" class="btn btn-outline-primary <?php echo $status === 'all' ? 'active' : ''; ?>">
                        All Reviews
                    </a>
                    <a href="reviews.php?status=pending" class="btn btn-outline-warning <?php echo $status === 'pending' ? 'active' : ''; ?>">
                        Pending
                    </a>
                    <a href="reviews.php?status=approved" class="btn btn-outline-success <?php echo $status === 'approved' ? 'active' : ''; ?>">
                        Approved
                    </a>
                </div>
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

            <?php if (empty($reviews)): ?>
                <div class="alert alert-info">
                    No reviews found.
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review-card p-3">
                        <div class="row">
                            <div class="col-md-2">
                                <img src="<?php echo htmlspecialchars(uploadUrl($review['product_image'])); ?>" 
                                     alt="<?php echo htmlspecialchars($review['product_name']); ?>" 
                                     class="product-image">
                            </div>
                            <div class="col-md-8">
                                <h6 class="mb-1"><?php echo htmlspecialchars($review['product_name']); ?></h6>
                                <div class="rating-stars mb-2">
                                    <?php
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= $review['rating']) {
                                            echo '<i class="fas fa-star"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    ?>
                                    <span class="ms-2 text-muted"><?php echo $review['rating']; ?>/5</span>
                                </div>
                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        By <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?> 
                                        on <?php echo date('M j, Y g:i A', strtotime($review['created_at'])); ?>
                                    </small>
                                    <span class="badge bg-<?php echo $review['is_approved'] ? 'success' : 'warning'; ?>">
                                        <?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="d-flex flex-column gap-2">
                                    <?php if (!$review['is_approved']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm w-100" 
                                                    onclick="return confirm('Approve this review?')">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm w-100" 
                                                onclick="return confirm('Delete this review? This action cannot be undone.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Reviews pagination">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="reviews.php?page=<?php echo $i; ?>&status=<?php echo $status; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 