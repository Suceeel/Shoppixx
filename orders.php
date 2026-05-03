<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'cancel_order') {
    $orderId = (int)$_POST['order_id'];
    $reason = sanitizeInput($_POST['cancel_reason']);
    if ($reason === 'Other' && !empty($_POST['other_reason'])) {
        $reason = sanitizeInput($_POST['other_reason']);
    }
    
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
            $_SESSION['error'] = "Failed to cancel order";
        }
    } else {
        $_SESSION['error'] = "Order cannot be cancelled";
    }
    
    // Redirect to refresh the page
    redirect('orders.php');
}

// Check if viewing cancelled orders
$showCancelled = isset($_GET['show_cancelled']) && $_GET['show_cancelled'] == '1';

// Get user's orders based on filter
$stmt = $db->prepare("
    SELECT 
        o.id,
        o.total,
        o.order_status,
        o.payment_method,
        o.created_at,
        COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ? AND o.order_status " . ($showCancelled ? "= 'Cancelled'" : "!= 'Cancelled'") . "
    GROUP BY o.id, o.total, o.order_status, o.payment_method, o.created_at
    ORDER BY o.created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">My Orders</h2>
            <div class="d-flex gap-2">
                <a href="orders.php" class="btn <?php echo !$showCancelled ? 'btn-primary' : 'btn-outline-primary'; ?> border-dark">
                    <i class="fas fa-list me-1"></i> Active Orders
                </a>
                <a href="orders.php?show_cancelled=1" class="btn <?php echo $showCancelled ? 'btn-primary' : 'btn-outline-primary'; ?> border-dark">
                    <i class="fas fa-times-circle me-1"></i> Cancelled Orders
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <div class="alert alert-info">
                <?php if ($showCancelled): ?>
                    You don't have any cancelled orders.
                    <a href="orders.php" class="alert-link">View active orders</a>
                <?php else: ?>
                    You haven't placed any orders yet. 
                    <a href="shop.php" class="alert-link">Start shopping</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment Method</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
                                <td><?php echo $order['item_count']; ?> item(s)</td>
                                <td>NPR <?php echo number_format($order['total'], 2); ?></td>
                                <td>
                                    <?php if ($order['payment_method'] === 'cod'): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-money-bill-wave me-1"></i> Cash on Delivery
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">
                                            <i class="fas fa-wallet me-1"></i> eSewa
                                        </span>
                                    <?php endif; ?>
                                </td>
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
                                <td>
                                    <a href="order-details.php?id=<?php echo $order['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                    <?php if (!$showCancelled && in_array(strtolower($order['order_status']), ['pending', 'processing'])): ?>
                                        <button type="button" 
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#cancelOrderModal"
                                                data-order-id="<?php echo $order['id']; ?>">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cancel Order Modal -->
    <div class="modal fade" id="cancelOrderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Cancel Order</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="cancel_order">
                        <input type="hidden" name="order_id" id="cancelOrderId">
                        
                        <div class="mb-3">
                            <label for="cancelReason" class="form-label">Reason for Cancellation</label>
                            <select class="form-select" id="cancelReason" name="cancel_reason" required>
                                <option value="">Select a reason</option>
                                <option value="Changed my mind">Changed my mind</option>
                                <option value="Found better price elsewhere">Found better price elsewhere</option>
                                <option value="Ordered by mistake">Ordered by mistake</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="otherReasonDiv" style="display: none;">
                            <label for="otherReason" class="form-label">Please specify</label>
                            <textarea class="form-control" id="otherReason" name="other_reason" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-danger">Cancel Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle cancel order modal
        document.addEventListener('DOMContentLoaded', function() {
            const cancelOrderModal = document.getElementById('cancelOrderModal');
            if (cancelOrderModal) {
                cancelOrderModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const orderId = button.getAttribute('data-order-id');
                    document.getElementById('cancelOrderId').value = orderId;
                });
            }

            // Handle other reason field
            const cancelReason = document.getElementById('cancelReason');
            const otherReasonDiv = document.getElementById('otherReasonDiv');
            const otherReason = document.getElementById('otherReason');

            if (cancelReason && otherReasonDiv && otherReason) {
                cancelReason.addEventListener('change', function() {
                    if (this.value === 'Other') {
                        otherReasonDiv.style.display = 'block';
                        otherReason.required = true;
                    } else {
                        otherReasonDiv.style.display = 'none';
                        otherReason.required = false;
                    }
                });
            }
        });
    </script>
</body>
</html> 
