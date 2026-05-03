<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit();
}

// Handle FAQ actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $question = sanitizeInput($_POST['question']);
            $answer = sanitizeInput($_POST['answer']);
            $category = sanitizeInput($_POST['category']);
            $priority = (int)$_POST['priority'];
            
            if (empty($question) || empty($answer)) {
                $_SESSION['error'] = "Question and answer are required";
            } else {
                $stmt = $db->prepare("INSERT INTO chatbot_faq (question, answer, category, priority) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sssi", $question, $answer, $category, $priority);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "FAQ entry added successfully";
                } else {
                    $_SESSION['error'] = "Failed to add FAQ entry";
                }
            }
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $question = sanitizeInput($_POST['question']);
            $answer = sanitizeInput($_POST['answer']);
            $category = sanitizeInput($_POST['category']);
            $priority = (int)$_POST['priority'];
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($question) || empty($answer)) {
                $_SESSION['error'] = "Question and answer are required";
            } else {
                $stmt = $db->prepare("UPDATE chatbot_faq SET question = ?, answer = ?, category = ?, priority = ?, is_active = ? WHERE id = ?");
                $stmt->bind_param("sssiii", $question, $answer, $category, $priority, $is_active, $id);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = "FAQ entry updated successfully";
                } else {
                    $_SESSION['error'] = "Failed to update FAQ entry";
                }
            }
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
            $stmt = $db->prepare("DELETE FROM chatbot_faq WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "FAQ entry deleted successfully";
            } else {
                $_SESSION['error'] = "Failed to delete FAQ entry";
            }
            break;
    }
    
    header('Location: chatbot-faq.php');
    exit();
}

// Get FAQ entries
$stmt = $db->prepare("SELECT * FROM chatbot_faq ORDER BY category, priority DESC, id");
$stmt->execute();
$faqs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get unique categories
$categories = $db->query("SELECT DISTINCT category FROM chatbot_faq ORDER BY category")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Chatbot FAQ - Admin Dashboard</title>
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
        .faq-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        .category-badge {
            font-size: 0.8rem;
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
            <a href="reviews.php" class="sidebar-link">
                <i class="fas fa-star"></i>
                Reviews
            </a>
            <a href="chatbot-faq.php" class="sidebar-link active">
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
                <h2>Manage Chatbot FAQ</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFaqModal">
                    <i class="fas fa-plus"></i> Add New FAQ
                </button>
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

            <?php if (empty($faqs)): ?>
                <div class="alert alert-info">
                    No FAQ entries found. Add your first FAQ entry to get started.
                </div>
            <?php else: ?>
                <?php foreach ($faqs as $faq): ?>
                    <div class="faq-card p-3">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center mb-2">
                                    <h6 class="mb-0 me-3"><?php echo htmlspecialchars($faq['question']); ?></h6>
                                    <span class="badge bg-<?php echo $faq['is_active'] ? 'success' : 'secondary'; ?> category-badge">
                                        <?php echo $faq['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                                <p class="mb-2 text-muted"><?php echo htmlspecialchars($faq['answer']); ?></p>
                                <div class="d-flex gap-3">
                                    <span class="badge bg-primary category-badge">
                                        <?php echo htmlspecialchars($faq['category']); ?>
                                    </span>
                                    <span class="badge bg-info category-badge">
                                        Priority: <?php echo $faq['priority']; ?>
                                    </span>
                                    <small class="text-muted">
                                        Created: <?php echo date('M j, Y', strtotime($faq['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex gap-2">
                                    <button class="btn btn-outline-primary btn-sm" 
                                            onclick="editFaq(<?php echo htmlspecialchars(json_encode($faq)); ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $faq['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" 
                                                onclick="return confirm('Delete this FAQ entry? This action cannot be undone.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add FAQ Modal -->
    <div class="modal fade" id="addFaqModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New FAQ Entry</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label for="question" class="form-label">Question</label>
                            <input type="text" class="form-control" id="question" name="question" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="answer" class="form-label">Answer</label>
                            <textarea class="form-control" id="answer" name="answer" rows="4" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <label for="category" class="form-label">Category</label>
                                <input type="text" class="form-control" id="category" name="category" 
                                       list="categories" required>
                                <datalist id="categories">
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            <div class="col-md-6">
                                <label for="priority" class="form-label">Priority</label>
                                <input type="number" class="form-control" id="priority" name="priority" 
                                       value="0" min="0" max="100">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit FAQ Modal -->
    <div class="modal fade" id="editFaqModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit FAQ Entry</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label for="edit_question" class="form-label">Question</label>
                            <input type="text" class="form-control" id="edit_question" name="question" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_answer" class="form-label">Answer</label>
                            <textarea class="form-control" id="edit_answer" name="answer" rows="4" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <label for="edit_category" class="form-label">Category</label>
                                <input type="text" class="form-control" id="edit_category" name="category" required>
                            </div>
                            <div class="col-md-4">
                                <label for="edit_priority" class="form-label">Priority</label>
                                <input type="number" class="form-control" id="edit_priority" name="priority" 
                                       min="0" max="100">
                            </div>
                            <div class="col-md-4">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active">
                                    <label class="form-check-label" for="edit_is_active">
                                        Active
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editFaq(faq) {
            document.getElementById('edit_id').value = faq.id;
            document.getElementById('edit_question').value = faq.question;
            document.getElementById('edit_answer').value = faq.answer;
            document.getElementById('edit_category').value = faq.category;
            document.getElementById('edit_priority').value = faq.priority;
            document.getElementById('edit_is_active').checked = faq.is_active == 1;
            
            new bootstrap.Modal(document.getElementById('editFaqModal')).show();
        }
    </script>
</body>
</html> 