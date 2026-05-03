<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

if (!isset($_GET['id'])) {
    redirect('users.php');
}

$userId = (int)$_GET['id'];

// Get user details
$user = $db->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();

if (!$user) {
    redirect('users.php');
}

// Get user orders count
$ordersCount = $db->query("SELECT COUNT(*) FROM orders WHERE user_id = $userId")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/admin-sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">User Details: <?php echo $user['username']; ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="users.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Back to Users
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-body text-center">
                                <img src="<?php echo htmlspecialchars(uploadUrl($user['avatar'])); ?>" alt="Avatar" class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                                <h4><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></h4>
                                <p class="text-muted">@<?php echo $user['username']; ?></p>
                                
                                <div class="d-flex justify-content-center gap-2 mb-3">
                                    <?php if ($user['is_admin']): ?>
                                        <span class="badge bg-success">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">User</span>
                                    <?php endif; ?>
                                    
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-primary">You</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title">Account Stats</h6>
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <div class="text-muted small">Orders</div>
                                                <div class="fw-bold"><?php echo $ordersCount; ?></div>
                                            </div>
                                            <div>
                                                <div class="text-muted small">Member Since</div>
                                                <div class="fw-bold"><?php echo date('M Y', strtotime($user['created_at'])); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tr>
                                        <th>Username:</th>
                                        <td><?php echo $user['username']; ?></td>
                                    </tr>
                                    <tr>
                                        <th>Email:</th>
                                        <td><?php echo $user['email']; ?></td>
                                    </tr>
                                    <tr>
                                        <th>First Name:</th>
                                        <td><?php echo $user['first_name']; ?></td>
                                    </tr>
                                    <tr>
                                        <th>Last Name:</th>
                                        <td><?php echo $user['last_name']; ?></td>
                                    </tr>
                                    <tr>
                                        <th>Admin Status:</th>
                                        <td>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <a href="users.php?action=toggle_admin&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-<?php echo $user['is_admin'] ? 'success' : 'secondary'; ?>">
                                                    <?php echo $user['is_admin'] ? 'Yes (Click to revoke)' : 'No (Click to grant)'; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-primary">You cannot change your own status</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5>User Orders</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($ordersCount > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Order ID</th>
                                                    <th>Date</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $orders = $db->query("
                                                    SELECT * FROM orders 
                                                    WHERE user_id = $userId 
                                                    ORDER BY created_at DESC 
                                                    LIMIT 5
                                                ")->fetch_all(MYSQLI_ASSOC);
                                                
                                                foreach ($orders as $order): 
                                                ?>
                                                <tr>
                                                    <td>#<?php echo $order['id']; ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                                    <td>$<?php echo number_format($order['total'], 2); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            switch($order['status']) {
                                                                case 'Pending': echo 'warning'; break;
                                                                case 'Processing': echo 'info'; break;
                                                                case 'Shipped': echo 'primary'; break;
                                                                case 'Delivered': echo 'success'; break;
                                                                case 'Cancelled': echo 'danger'; break;
                                                                default: echo 'secondary';
                                                            }
                                                        ?>">
                                                            <?php echo $order['status']; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            View
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <a href="orders.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary mt-2">
                                        View All Orders
                                    </a>
                                <?php else: ?>
                                    <div class="alert alert-info">This user hasn't placed any orders yet.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>