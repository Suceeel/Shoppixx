<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Handle product actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    // Delete product
    if ($action == 'delete' && $productId > 0) {
        // First, delete related cart items
        $stmt = $db->prepare("DELETE FROM cart WHERE product_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();

        // Delete related order items
        $stmt = $db->prepare("DELETE FROM order_items WHERE product_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();

        // Delete product images if they exist
        $stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($product = $result->fetch_assoc()) {
            if ($product['image'] && $product['image'] != 'default-product.jpg') {
                @unlink('../' . UPLOAD_DIR . $product['image']);
            }
        }

        // Finally, delete the product
        $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        
        $_SESSION['success'] = "Product deleted successfully";
        redirect('products.php');
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $description = sanitizeInput($_POST['description']);
    $price = (float)$_POST['price'];
    $category = sanitizeInput($_POST['category']);
    $stock = (int)$_POST['stock'];
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Product name is required";
    }
    
    if (empty($price) || $price <= 0) {
        $errors[] = "Valid price is required";
    }
    
    if (empty($stock) || $stock < 0) {
        $errors[] = "Valid stock quantity is required";
    }
    
    if (empty($errors)) {
        // Handle file upload
        $image = isset($_POST['current_image']) ? $_POST['current_image'] : 'default-product.jpg';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
            // Delete old image if it's not the default
            if ($image != 'default-product.jpg') {
                @unlink('../' . UPLOAD_DIR . $image);
            }
            $image = uploadFile($_FILES['image'], '../' . UPLOAD_DIR);
        }
        
        // Update or insert product
        if ($productId > 0) {
            // Update existing product
            $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, price = ?, category = ?, image = ?, stock = ? WHERE id = ?");
            $stmt->bind_param("ssdssii", $name, $description, $price, $category, $image, $stock, $productId);
        } else {
            // Insert new product
            $stmt = $db->prepare("INSERT INTO products (name, description, price, category, image, stock) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdssi", $name, $description, $price, $category, $image, $stock);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success'] = $productId > 0 ? "Product updated successfully" : "Product added successfully";
            redirect('products.php');
        } else {
            $errors[] = "Database error: " . $stmt->error;
        }
    }
}

// Get all products
$products = $db->query("SELECT * FROM products ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

// Get product for editing
$editProduct = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $productId = (int)$_GET['id'];
    $editProduct = $db->query("SELECT * FROM products WHERE id = $productId")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <?php include __DIR__ . '/includes/admin-header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/includes/admin-sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Products</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="products.php?action=add" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus me-1"></i> Add Product
                        </a>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>

                <?php if (isset($errors) && !empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['action']) && ($_GET['action'] == 'add' || $_GET['action'] == 'edit')): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><?php echo $_GET['action'] == 'add' ? 'Add New Product' : 'Edit Product'; ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <?php if (isset($editProduct)): ?>
                                    <input type="hidden" name="product_id" value="<?php echo $editProduct['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">Product Name</label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                        value="<?php echo isset($editProduct) ? $editProduct['name'] : ''; ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php 
                                        echo isset($editProduct) ? $editProduct['description'] : ''; 
                                    ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="price" class="form-label">Price</label>
                                        <input type="number" step="0.01" class="form-control" id="price" name="price" required 
                                            value="<?php echo isset($editProduct) ? $editProduct['price'] : ''; ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="category" class="form-label">Category</label>
                                        <select class="form-select" id="category" name="category" required>
                                            <option value="Smartphones" <?php echo (isset($editProduct) && $editProduct['category'] == 'Smartphones') ? 'selected' : ''; ?>>Smartphones</option>
                                            <option value="Watches" <?php echo (isset($editProduct) && $editProduct['category'] == 'Watches') ? 'selected' : ''; ?>>Watches</option>
                                            <option value="Gaming Accessories" <?php echo (isset($editProduct) && $editProduct['category'] == 'Gaming Accessories') ? 'selected' : ''; ?>>Gaming Accessories</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="stock" class="form-label">Stock Quantity</label>
                                        <input type="number" class="form-control" id="stock" name="stock" required 
                                            value="<?php echo isset($editProduct) ? $editProduct['stock'] : ''; ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="image" class="form-label">Product Image</label>
                                        <input type="file" class="form-control" id="image" name="image">
                                        <?php if (isset($editProduct)): ?>
                                            <input type="hidden" name="current_image" value="<?php echo $editProduct['image']; ?>">
                                            <div class="mt-2">
                                                <img src="<?php echo htmlspecialchars(uploadUrl($editProduct['image'])); ?>" alt="Current Image" style="max-height: 100px;">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $_GET['action'] == 'add' ? 'Add Product' : 'Update Product'; ?>
                                </button>
                                <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td>
                                        <img src="<?php echo htmlspecialchars(uploadUrl($product['image'])); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="height: 50px; width: auto;">
                                    </td>
                                    <td><?php echo $product['name']; ?></td>
                                    <td><?php echo $product['category']; ?></td>
                                    <td>NPR <?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo $product['stock']; ?></td>
                                    <td>
                                        <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="products.php?action=delete&id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this product?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>