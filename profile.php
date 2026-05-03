<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Debug information
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getUserById($_SESSION['user_id']);
if (!$user) {
    // Clear invalid session and redirect to login
    session_destroy();
    redirect('login.php');
}

// Get user statistics
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(total), 0) as total_spent 
    FROM orders 
    WHERE user_id = ?
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Ensure stats are numeric
$stats['total_orders'] = (int)($stats['total_orders'] ?? 0);
$stats['total_spent'] = (float)($stats['total_spent'] ?? 0);

// Get recent orders
$stmt = $db->prepare("
    SELECT o.*, COUNT(oi.id) as items_count 
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id, o.total, o.order_status, o.payment_method, o.created_at 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$recent_orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get user addresses
$stmt = $db->prepare("SELECT * FROM addresses WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$addresses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get user preferences
$stmt = $db->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$preferences = $stmt->get_result()->fetch_assoc();

// If no preferences exist, create default ones
if (!$preferences) {
    $stmt = $db->prepare("
        INSERT INTO user_preferences (user_id, email_notifications, order_updates, promotions) 
        VALUES (?, 1, 1, 0)
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    
    // Fetch the newly created preferences
    $stmt = $db->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $preferences = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $errors = [];
    
    switch($action) {
        case 'update_avatar':
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == UPLOAD_ERR_OK) {
                $avatar = $user['avatar'];
                if ($avatar != 'default-avatar.jpg') {
                    @unlink(UPLOAD_DIR . $avatar);
                }
                $avatar = uploadFile($_FILES['avatar']);
                if ($avatar) {
                    $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                    $stmt->bind_param("si", $avatar, $user['id']);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Profile picture updated successfully";
                        $user = getUserById($_SESSION['user_id']);
                    } else {
                        $errors[] = "Failed to update profile picture";
                    }
                } else {
                    $errors[] = "Failed to upload profile picture";
                }
            }
            break;
            
        case 'update_profile':
            $firstName = sanitizeInput($_POST['first_name'] ?? null);
            $lastName = sanitizeInput($_POST['last_name'] ?? null);
            $email = sanitizeInput($_POST['email'] ?? null);
            $phone = sanitizeInput($_POST['phone'] ?? null);
            
            // Basic validation
            if (empty($firstName)) $errors[] = "First name is required";
            if (empty($email)) $errors[] = "Email is required";
            if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid email format";
            }
            
            // Check email uniqueness
            if ($email != $user['email']) {
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->bind_param("si", $email, $user['id']);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) {
                    $errors[] = "Email already in use";
                }
            }
            
            // Handle avatar upload
            $avatar = $user['avatar'];
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == UPLOAD_ERR_OK) {
                if ($avatar != 'default-avatar.jpg') {
                    @unlink(UPLOAD_DIR . $avatar);
                }
                $avatar = uploadFile($_FILES['avatar']);
            }
            
            if (empty($errors)) {
                $stmt = $db->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, avatar = ? WHERE id = ?");
                $stmt->bind_param("sssssi", $firstName, $lastName, $email, $phone, $avatar, $user['id']);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Profile updated successfully";
                    $user = getUserById($_SESSION['user_id']);
                } else {
                    $errors[] = "Failed to update profile";
                }
            }
            break;
            
        case 'change_password':
            $currentPassword = $_POST['current_password'];
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];
            
            if (!password_verify($currentPassword, $user['password'])) {
                $errors[] = "Current password is incorrect";
            } elseif (empty($newPassword)) {
                $errors[] = "New password is required";
            } elseif (strlen($newPassword) < 6) {
                $errors[] = "New password must be at least 6 characters";
            } elseif ($newPassword != $confirmPassword) {
                $errors[] = "New passwords do not match";
            }
            
            if (empty($errors)) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashedPassword, $user['id']);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Password changed successfully";
                } else {
                    $errors[] = "Failed to change password";
                }
            }
            break;
            
        case 'add_address':
            $address = sanitizeInput($_POST['address']);
            $city = sanitizeInput($_POST['city']);
            $state = sanitizeInput($_POST['state']);
            $zipcode = sanitizeInput($_POST['zipcode']);
            $is_default = isset($_POST['is_default']) ? 1 : 0;
            
            if (empty($address)) $errors[] = "Address is required";
            if (empty($city)) $errors[] = "City is required";
            if (empty($state)) $errors[] = "State is required";
            if (empty($zipcode)) $errors[] = "Zipcode is required";
            
            if (empty($errors)) {
                if ($is_default) {
                    $stmt = $db->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                }
                
                $stmt = $db->prepare("INSERT INTO addresses (user_id, address, city, state, zipcode, is_default) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssi", $_SESSION['user_id'], $address, $city, $state, $zipcode, $is_default);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Address added successfully";
                    redirect('profile.php#addresses');
                } else {
                    $errors[] = "Failed to add address";
                }
            }
            break;
            
        case 'update_preferences':
            $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
            $order_updates = isset($_POST['order_updates']) ? 1 : 0;
            $promotions = isset($_POST['promotions']) ? 1 : 0;
            
            $stmt = $db->prepare("
                UPDATE user_preferences 
                SET email_notifications = ?, 
                    order_updates = ?, 
                    promotions = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE user_id = ?
            ");
            $stmt->bind_param("iiii", $email_notifications, $order_updates, $promotions, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Preferences updated successfully";
                // Refresh preferences
                $stmt = $db->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $preferences = $stmt->get_result()->fetch_assoc();
            } else {
                $errors[] = "Failed to update preferences";
            }
            break;

        case 'cancel_order':
            $orderId = (int)$_POST['order_id'];
            $reason = sanitizeInput($_POST['cancel_reason']);
            
            // Verify order belongs to user and is cancellable
            $stmt = $db->prepare("
                SELECT order_status 
                FROM orders 
                WHERE id = ? AND user_id = ? 
                AND order_status IN ('Pending', 'Processing')
            ");
            $stmt->bind_param("ii", $orderId, $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $stmt = $db->prepare("
                    UPDATE orders 
                    SET order_status = 'Cancelled', 
                        cancel_reason = ?,
                        cancelled_at = CURRENT_TIMESTAMP
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->bind_param("sii", $reason, $orderId, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Order cancelled successfully";
                } else {
                    $errors[] = "Failed to cancel order";
                }
            } else {
                $errors[] = "Order cannot be cancelled";
            }
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-header {
            background: #343a40;
            padding: 2rem 0;
            margin-bottom: 2rem;
            color: white;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #dc3545;
        }
        .nav-pills {
            border: none;
            background: transparent;
            padding: 0;
        }
        .nav-pills .nav-link {
            color: #6c757d;
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
            font-weight: 500;
            border: 1px solid transparent;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        .nav-pills .nav-link i {
            width: 24px;
            font-size: 1.1rem;
            color: #dc3545;
            margin-right: 0.75rem;
            text-align: center;
        }
        .nav-pills .nav-link span {
            color: #495057;
        }
        .nav-pills .nav-link.active {
            background-color: #fff !important;
            border-color: #dee2e6;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .nav-pills .nav-link.active i,
        .nav-pills .nav-link.active span {
            color: #dc3545;
        }
        .nav-pills .nav-link:hover:not(.active) {
            background-color: #fff;
            border-color: #dee2e6;
        }
        .nav-pills .nav-link:hover:not(.active) i,
        .nav-pills .nav-link:hover:not(.active) span {
            color: #dc3545;
        }
        .card {
            border: none;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }
        .card-header {
            background-color: white;
            border-bottom: 2px solid #f8f9fa;
            padding: 1rem 1.5rem;
        }
        .order-card {
            transition: transform 0.2s;
        }
        .order-card:hover {
            transform: translateY(-5px);
        }
        .stats-card {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
        }
        .stats-card .card-body {
            padding: 1.5rem;
        }
        .stats-icon {
            color: #dc3545;
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        .stats-card h3 {
            color: #212529;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .stats-card p {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        .profile-details {
            flex-grow: 1;
        }
        .recent-orders {
            margin-top: 2rem;
        }
        .recent-orders .card-header {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            padding: 1rem 1.5rem;
        }
        .recent-orders .card-title {
            color: #212529;
            font-weight: 600;
            margin: 0;
        }
        .view-all-link {
            color: #dc3545;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .view-all-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="profile-header">
        <div class="container">
            <div class="user-info">
                <img src="<?php echo htmlspecialchars(uploadUrl($user['avatar'])); ?>" 
                     alt="Profile Picture" 
                     class="profile-avatar">
                <div class="profile-details">
                    <h1 class="mb-2"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
                    <p class="mb-0"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?></p>
                    <?php if (!empty($user['phone'])): ?>
                        <p class="mb-0"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($user['phone'] ?? ''); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-4">
        <div class="row">
            <div class="col-md-3 mb-4">
                <!-- Stats Cards -->
                <div class="card stats-card mb-4">
                    <div class="card-body text-center">
                        <i class="fas fa-shopping-bag"></i>
                        <h3><?php echo $stats['total_orders']; ?></h3>
                        <p class="mb-0">Total Orders</p>
                    </div>
                </div>
                <div class="card stats-card mb-4">
                    <div class="card-body text-center">
                        <i class="fas fa-money-bill-wave"></i>
                        <h3>NPR <?php echo number_format($stats['total_spent'], 2); ?></h3>
                        <p class="mb-0">Total Spent</p>
                    </div>
                </div>

                <!-- Navigation Pills -->
                <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                    <button class="nav-link active" id="v-pills-profile-tab" data-bs-toggle="pill" data-bs-target="#profile" type="button" role="tab">
                        <i class="fas fa-user"></i>
                        <span>Profile</span>
                    </button>
                    <button class="nav-link" id="v-pills-orders-tab" data-bs-toggle="pill" data-bs-target="#orders" type="button" role="tab">
                        <i class="fas fa-shopping-bag"></i>
                        <span>Orders</span>
                    </button>
                    <button class="nav-link" id="v-pills-addresses-tab" data-bs-toggle="pill" data-bs-target="#addresses" type="button" role="tab">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Addresses</span>
                    </button>
                    <button class="nav-link" id="v-pills-preferences-tab" data-bs-toggle="pill" data-bs-target="#preferences" type="button" role="tab">
                        <i class="fas fa-cog"></i>
                        <span>Preferences</span>
                    </button>
                    <button class="nav-link" id="v-pills-security-tab" data-bs-toggle="pill" data-bs-target="#security" type="button" role="tab">
                        <i class="fas fa-shield-alt"></i>
                        <span>Security</span>
                    </button>
                </div>
            </div>

            <div class="col-md-9">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="tab-content">
                    <!-- Profile Tab -->
                    <div class="tab-pane fade show active" id="profile">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Profile Information</h5>
                            </div>
                            <div class="card-body">
                                <form action="" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">First Name</label>
                                            <input type="text" class="form-control" name="first_name" 
                                                   value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Last Name</label>
                                            <input type="text" class="form-control" name="last_name" 
                                                   value="<?php echo htmlspecialchars($user['last_name']); ?>">
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Phone</label>
                                            <input type="tel" class="form-control" name="phone" 
                                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Profile Picture</label>
                                        <input type="file" class="form-control" name="avatar" accept="image/*">
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Changes
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Orders Tab -->
                    <div class="tab-pane fade" id="orders">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Recent Orders</h5>
                                <a href="orders.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-list me-2"></i>View All
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_orders)): ?>
                                    <p class="text-center text-muted my-4">
                                        <i class="fas fa-shopping-bag fa-3x mb-3"></i>
                                        <br>No orders yet
                                    </p>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($recent_orders as $order): ?>
                                            <div class="col-md-6 mb-4">
                                                <div class="card order-card h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                                            <h6 class="mb-0">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h6>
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
                                                        </div>
                                                        <p class="text-muted mb-2">
                                                            <i class="fas fa-calendar-alt me-2"></i>
                                                            <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                                        </p>
                                                        <p class="text-muted mb-2">
                                                            <i class="fas fa-shopping-cart me-2"></i>
                                                            <?php echo $order['items_count']; ?> items
                                                        </p>
                                                        <p class="mb-0">
                                                            <strong>Total:</strong> 
                                                            NPR <?php echo number_format($order['total'], 2); ?>
                                                        </p>
                                                        <hr>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="badge bg-light text-dark">
                                                                <i class="fas fa-money-bill me-2"></i>
                                                                <?php echo $order['payment_method']; ?>
                                                            </span>
                                                            <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                                               class="btn btn-outline-primary btn-sm">
                                                                <i class="fas fa-eye me-2"></i>View Details
                                                            </a>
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

                    <!-- Addresses Tab -->
                    <div class="tab-pane fade" id="addresses">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">My Addresses</h5>
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                                    <i class="fas fa-plus me-2"></i>Add New Address
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (empty($addresses)): ?>
                                    <p class="text-center text-muted my-4">
                                        <i class="fas fa-map-marker-alt fa-3x mb-3"></i>
                                        <br>No addresses added yet
                                    </p>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($addresses as $address): ?>
                                            <div class="col-md-6 mb-4">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <?php if ($address['is_default']): ?>
                                                            <span class="badge bg-success float-end">Default</span>
                                                        <?php endif; ?>
                                                        <h6 class="card-title mb-3">Address <?php echo $address['id']; ?></h6>
                                                        <p class="mb-2">
                                                            <i class="fas fa-map-marker-alt me-2"></i>
                                                            <?php echo htmlspecialchars($address['address']); ?>
                                                        </p>
                                                        <p class="mb-2">
                                                            <i class="fas fa-city me-2"></i>
                                                            <?php echo htmlspecialchars($address['city']); ?>
                                                        </p>
                                                        <p class="mb-2">
                                                            <i class="fas fa-map me-2"></i>
                                                            <?php echo htmlspecialchars($address['state']); ?>
                                                        </p>
                                                        <p class="mb-0">
                                                            <i class="fas fa-mailbox me-2"></i>
                                                            <?php echo htmlspecialchars($address['zipcode']); ?>
                                                        </p>
                                                    </div>
                                                    <div class="card-footer bg-white border-top-0">
                                                        <div class="btn-group w-100">
                                                            <button type="button" class="btn btn-outline-primary btn-sm"
                                                                    onclick="editAddress(<?php echo $address['id']; ?>)">
                                                                <i class="fas fa-edit me-2"></i>Edit
                                                            </button>
                                                            <?php if (!$address['is_default']): ?>
                                                                <button type="button" class="btn btn-outline-success btn-sm"
                                                                        onclick="setDefaultAddress(<?php echo $address['id']; ?>)">
                                                                    <i class="fas fa-check me-2"></i>Set as Default
                                                                </button>
                                                            <?php endif; ?>
                                                            <?php if (count($addresses) > 1): ?>
                                                                <button type="button" class="btn btn-outline-danger btn-sm"
                                                                        onclick="deleteAddress(<?php echo $address['id']; ?>)">
                                                                    <i class="fas fa-trash me-2"></i>Delete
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

                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="security">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Change Password</h5>
                            </div>
                            <div class="card-body">
                                <form action="" method="post">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" class="form-control" name="current_password" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" class="form-control" name="new_password" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Preferences Tab -->
                    <div class="tab-pane fade" id="preferences">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Notification Preferences</h5>
                            </div>
                            <div class="card-body">
                                <form action="" method="post">
                                    <input type="hidden" name="action" value="update_preferences">
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" class="form-check-input" name="email_notifications" 
                                                   id="email_notifications" <?php echo $preferences['email_notifications'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="email_notifications">
                                                Email Notifications
                                            </label>
                                        </div>
                                        <small class="text-muted">Receive important updates about your account via email</small>
                                    </div>

                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" class="form-check-input" name="order_updates" 
                                                   id="order_updates" <?php echo $preferences['order_updates'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="order_updates">
                                                Order Updates
                                            </label>
                                        </div>
                                        <small class="text-muted">Get notifications about your order status</small>
                                    </div>

                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" class="form-check-input" name="promotions" 
                                                   id="promotions" <?php echo $preferences['promotions'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="promotions">
                                                Promotional Emails
                                            </label>
                                        </div>
                                        <small class="text-muted">Receive updates about sales and special offers</small>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Save Preferences
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Address Modal -->
    <div class="modal fade" id="addAddressModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Address</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="" method="post" id="addAddressForm">
                        <input type="hidden" name="action" value="add_address">
                        
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="3" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">City</label>
                                <input type="text" class="form-control" name="city" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">State</label>
                                <input type="text" class="form-control" name="state" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Zipcode</label>
                            <input type="text" class="form-control" name="zipcode" required>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="is_default" id="is_default">
                                <label class="form-check-label" for="is_default">Set as default address</label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="addAddressForm" class="btn btn-primary">Add Address</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize Bootstrap pills
        var triggerTabList = [].slice.call(document.querySelectorAll('#v-pills-tab button'));
        triggerTabList.forEach(function(triggerEl) {
            new bootstrap.Tab(triggerEl);
        });

        // Handle hash in URL
        var hash = window.location.hash;
        if (hash) {
            var tab = document.querySelector(`[data-bs-target="${hash}"]`);
            if (tab) {
                new bootstrap.Tab(tab).show();
            }
        }
    });

    // Address management functions
    function editAddress(id) {
        // Implement address editing
        alert('Edit address ' + id);
    }

    function setDefaultAddress(id) {
        if (confirm('Set this as your default address?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="set_default_address">
                <input type="hidden" name="address_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function deleteAddress(id) {
        if (confirm('Are you sure you want to delete this address?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_address">
                <input type="hidden" name="address_id" value="${id}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Auto-dismiss alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    });
    </script>
</body>
</html>
