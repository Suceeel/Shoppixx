<?php
// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($path) {
    header("Location: $path");
    exit();
}

function sanitizeInput($data) {
    global $db;
    if ($data === null) {
        return '';
    }
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Absolute URL to a static asset (e.g. assets/images/hero-image.png).
 */
function siteAsset($relativePath) {
    $relativePath = str_replace('\\', '/', (string) $relativePath);
    $relativePath = ltrim($relativePath, '/');
    return rtrim(SITE_URL, '/') . '/' . $relativePath;
}

/**
 * Absolute URL for files in assets/uploads. Fixes broken relative paths from admin/ subfolder
 * and missing default file; encodes spaces/special characters in filenames.
 */
function uploadUrl($stored) {
    if ($stored === null || $stored === '') {
        $stored = 'default-product.jpg';
    }
    $stored = trim((string) $stored);
    if (preg_match('#^https?://#i', $stored)) {
        return $stored;
    }
    $stored = str_replace('\\', '/', $stored);
    $stored = preg_replace('#^(?:\./)*(?:assets/uploads/)+#i', '', $stored);
    $stored = basename($stored);
    if ($stored === '' || $stored === '.') {
        $stored = 'default-product.jpg';
    }
    $prefix = rtrim(SITE_URL, '/') . '/' . UPLOAD_DIR;
    return $prefix . rawurlencode($stored);
}

function uploadFile($file, $targetDir = UPLOAD_DIR) {
    $fileName = uniqid() . '-' . basename($file['name']);
    $targetPath = $targetDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $fileName;
    }
    return false;
}

function getProducts($category = null, $limit = null, $filters = []) {
    global $db;
    
    $sql = "SELECT p.*, b.name as brand_name, 
            (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
            (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) as review_count
            FROM products p 
            LEFT JOIN brands b ON p.brand_id = b.id";
    
    $whereConditions = [];
    $params = [];
    $types = "";
    
    if ($category) {
        $whereConditions[] = "p.category = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    // Price filter
    if (isset($filters['min_price']) && $filters['min_price'] > 0) {
        $whereConditions[] = "p.price >= ?";
        $params[] = $filters['min_price'];
        $types .= "d";
    }
    
    if (isset($filters['max_price']) && $filters['max_price'] > 0) {
        $whereConditions[] = "p.price <= ?";
        $params[] = $filters['max_price'];
        $types .= "d";
    }
    
    // Brand filter
    if (isset($filters['brand_id']) && $filters['brand_id'] > 0) {
        $whereConditions[] = "p.brand_id = ?";
        $params[] = $filters['brand_id'];
        $types .= "i";
    }
    
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    // Sorting
    $sort = isset($filters['sort']) ? $filters['sort'] : 'name';
    $order = isset($filters['order']) ? $filters['order'] : 'ASC';
    $sql .= " ORDER BY $sort $order";
    
    if ($limit) {
        $sql .= " LIMIT ?";
        $params[] = $limit;
        $types .= "i";
    }
    
    $stmt = $db->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getProductById($id) {
    global $db;
    
    $stmt = $db->prepare("
        SELECT p.*, b.name as brand_name,
        (SELECT AVG(rating) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) as avg_rating,
        (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id AND is_approved = 1) as review_count
        FROM products p 
        LEFT JOIN brands b ON p.brand_id = b.id 
        WHERE p.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

function getUserById($userId) {
    global $db;
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Wishlist Functions
function addToWishlist($userId, $productId) {
    global $db;
    
    try {
        $stmt = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $userId, $productId);
        return $stmt->execute();
    } catch (Exception $e) {
        return false;
    }
}

function removeFromWishlist($userId, $productId) {
    global $db;
    
    $stmt = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $userId, $productId);
    return $stmt->execute();
}

function isInWishlist($userId, $productId) {
    global $db;
    
    $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $userId, $productId);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function getWishlist($userId) {
    global $db;
    
    $stmt = $db->prepare("
        SELECT p.*, b.name as brand_name, w.created_at as added_date
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        LEFT JOIN brands b ON p.brand_id = b.id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Review Functions
function addReview($userId, $productId, $rating, $reviewText) {
    global $db;
    
    try {
        $stmt = $db->prepare("
            INSERT INTO product_reviews (user_id, product_id, rating, review_text) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE rating = ?, review_text = ?, updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->bind_param("iiiss", $userId, $productId, $rating, $reviewText, $rating, $reviewText);
        return $stmt->execute();
    } catch (Exception $e) {
        return false;
    }
}

function getProductReviews($productId, $approvedOnly = true) {
    global $db;
    
    $sql = "
        SELECT r.*, u.first_name, u.last_name, u.email
        FROM product_reviews r
        JOIN users u ON r.user_id = u.id
        WHERE r.product_id = ?
    ";
    
    if ($approvedOnly) {
        $sql .= " AND r.is_approved = 1";
    }
    
    $sql .= " ORDER BY r.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getAverageRating($productId) {
    global $db;
    
    $stmt = $db->prepare("
        SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews
        FROM product_reviews 
        WHERE product_id = ? AND is_approved = 1
    ");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function approveReview($reviewId) {
    global $db;
    
    $stmt = $db->prepare("UPDATE product_reviews SET is_approved = 1 WHERE id = ?");
    $stmt->bind_param("i", $reviewId);
    return $stmt->execute();
}

function deleteReview($reviewId) {
    global $db;
    
    $stmt = $db->prepare("DELETE FROM product_reviews WHERE id = ?");
    $stmt->bind_param("i", $reviewId);
    return $stmt->execute();
}

// Brand Functions
function getAllBrands() {
    global $db;
    
    $stmt = $db->prepare("SELECT * FROM brands WHERE is_active = 1 ORDER BY name");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getBrandById($id) {
    global $db;
    
    $stmt = $db->prepare("SELECT * FROM brands WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Chatbot Functions
function getChatbotResponse($message) {
    global $db;
    
    // Convert message to lowercase for better matching
    $message = strtolower(trim($message));
    
    // Get all FAQ entries
    $stmt = $db->prepare("SELECT * FROM chatbot_faq WHERE is_active = 1 ORDER BY priority DESC");
    $stmt->execute();
    $faqs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $bestMatch = null;
    $bestScore = 0;
    
    foreach ($faqs as $faq) {
        $question = strtolower($faq['question']);
        $keywords = explode(' ', $question);
        
        $score = 0;
        foreach ($keywords as $keyword) {
            if (strlen($keyword) > 2 && strpos($message, $keyword) !== false) {
                $score++;
            }
        }
        
        if ($score > $bestScore) {
            $bestScore = $score;
            $bestMatch = $faq;
        }
    }
    
    // If no good match found, return default response
    if ($bestScore < 1) {
        return [
            'answer' => "I'm sorry, I couldn't find a specific answer to your question. Please try rephrasing or contact our customer support for assistance.",
            'confidence' => 0
        ];
    }
    
    return [
        'answer' => $bestMatch['answer'],
        'confidence' => $bestScore / count(explode(' ', $bestMatch['question']))
    ];
}

function saveChatbotConversation($userId, $sessionId, $message, $response) {
    global $db;
    
    // Save user message
    $stmt = $db->prepare("
        INSERT INTO chatbot_conversations (user_id, session_id, message, response, message_type) 
        VALUES (?, ?, ?, '', 'user')
    ");
    $stmt->bind_param("iss", $userId, $sessionId, $message);
    $stmt->execute();
    
    // Save bot response
    $stmt = $db->prepare("
        INSERT INTO chatbot_conversations (user_id, session_id, message, response, message_type) 
        VALUES (?, ?, '', ?, 'bot')
    ");
    $stmt->bind_param("iss", $userId, $sessionId, $response);
    $stmt->execute();
}

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $difference = time() - $timestamp;
    
    if ($difference < 60) {
        return "just now";
    } elseif ($difference < 3600) {
        $minutes = floor($difference / 60);
        return $minutes . " minute" . ($minutes > 1 ? "s" : "") . " ago";
    } elseif ($difference < 86400) {
        $hours = floor($difference / 3600);
        return $hours . " hour" . ($hours > 1 ? "s" : "") . " ago";
    } elseif ($difference < 604800) {
        $days = floor($difference / 86400);
        return $days . " day" . ($days > 1 ? "s" : "") . " ago";
    } elseif ($difference < 2592000) {
        $weeks = floor($difference / 604800);
        return $weeks . " week" . ($weeks > 1 ? "s" : "") . " ago";
    } else {
        return date("M j, Y", $timestamp);
    }
}

/**
 * Generate HMAC-SHA256 signature for eSewa API v2
 * 
 * @param string $totalAmount The total amount of the transaction (formatted with 2 decimal places)
 * @param string $transactionUuid The unique transaction ID
 * @param string $productCode The eSewa merchant code
 * @return string The base64 encoded signature
 */
function generateSignature($totalAmount, $transactionUuid, $productCode) {
    $secret = "8gBm/:&EnhH.1/q"; // eSewa test secret key
    // Ensure amount is formatted with exactly 2 decimal places
    $formattedAmount = number_format((float)$totalAmount, 2, '.', '');
    $message = "total_amount=" . $formattedAmount . ",transaction_uuid=" . $transactionUuid . ",product_code=" . $productCode;
    return base64_encode(hash_hmac('sha256', $message, $secret, true));
}

/**
 * Create a new order and related order items
 * 
 * @param array $orderData Order data including user_id, total, shipping_address, etc.
 * @return int|false The order ID if successful, false otherwise
 */
function createOrder($orderData) {
    global $db;
    
    try {
        $db->begin_transaction();

        // Create order
        $stmt = $db->prepare("
            INSERT INTO orders (
                user_id, 
                total, 
                shipping_address,
                phone_number,
                delivery_date,
                delivery_instructions,
                payment_method
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "idsssss",
            $orderData['user_id'],
            $orderData['total'],
            $orderData['shipping_address'],
            $orderData['phone_number'],
            $orderData['delivery_date'],
            $orderData['delivery_instructions'],
            $orderData['payment_method']
        );
        
        $stmt->execute();
        $orderId = $db->insert_id;

        // Add order items
        $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        foreach ($orderData['cart_items'] as $item) {
            $stmt->bind_param("iiid", $orderId, $item['id'], $item['quantity'], $item['price']);
            $stmt->execute();
        }

        // Clear cart
        $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $orderData['user_id']);
        $stmt->execute();

        $db->commit();
        return $orderId;
    } catch (Exception $e) {
        $db->rollback();
        error_log("Error creating order: " . $e->getMessage());
        return false;
    }
}
?>
