<?php
$currentPage = basename($_SERVER['PHP_SELF']);

// Get user data if logged in
$user = null;
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}

// Get cart count if user is logged in
$cartCount = 0;
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) as count FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $cartCount = (int)$result['count'];
}

// Get wishlist count if user is logged in
$wishlistCount = 0;
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $wishlistCount = (int)$result['count'];
}
?>
<!-- Navbar only: each page supplies its own <!DOCTYPE>, <head>, and <body>. Bootstrap JS loads here before dropdown scripts. -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand" href="index.php">
            <span class="brand-text"><?php echo htmlspecialchars(SITE_NAME); ?></span>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Main Navigation -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>" href="index.php">
                        <i class="fas fa-home"></i>
                        <span class="ms-1">Home</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'shop.php' ? 'active' : ''; ?>" href="shop.php">
                        <i class="fas fa-store"></i>
                        <span class="ms-1">Shop</span>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="categoriesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-th-list"></i>
                        <span class="ms-1">Categories</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="categoriesDropdown">
                        <li><a class="dropdown-item" href="shop.php?category=Smartphones">
                            <i class="fas fa-mobile-alt me-2"></i>Smartphones
                        </a></li>
                        <li><a class="dropdown-item" href="shop.php?category=Watches">
                            <i class="fas fa-clock me-2"></i>Watches
                        </a></li>
                        <li><a class="dropdown-item" href="shop.php?category=Gaming+Accessories">
                            <i class="fas fa-gamepad me-2"></i>Gaming Accessories
                        </a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'about.php' ? 'active' : ''; ?>" href="about.php">
                        <i class="fas fa-info-circle"></i>
                        <span class="ms-1">About</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'contact.php' ? 'active' : ''; ?>" href="contact.php">
                        <i class="fas fa-envelope"></i>
                        <span class="ms-1">Contact</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'chatbot.php' ? 'active' : ''; ?>" href="chatbot.php" style="font-size:0.95rem; display:flex; align-items:center;">
                        <i class="fas fa-robot"></i>
                        <span class="ms-1">Chat</span>
                    </a>
                </li>
            </ul>

            <!-- Search Form -->
            <form class="d-flex me-3" action="shop.php" method="GET">
                <div class="input-group">
                    <input class="form-control search-input" type="search" 
                           name="search" placeholder="Search products..." 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button class="btn search-btn" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>

            <!-- User Navigation -->
            <ul class="navbar-nav">
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="user-avatar rounded-circle overflow-hidden me-2">
                                <img src="<?php echo htmlspecialchars(uploadUrl($user['avatar'])); ?>" 
                                     alt="Profile" class="w-100 h-100 object-fit-cover">
                            </div>
                            <span class="d-none d-lg-inline"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user me-2"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item" href="wishlist.php">
                                <i class="fas fa-heart me-2"></i>Wishlist
                                <?php if ($wishlistCount > 0): ?>
                                    <span class="badge bg-danger ms-2"><?php echo $wishlistCount; ?></span>
                                <?php endif; ?>
                            </a></li>
                            <li><a class="dropdown-item" href="orders.php">
                                <i class="fas fa-box me-2"></i>My Orders
                            </a></li>
                            <?php if (isAdmin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="admin/dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                                </a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="nav-link position-relative" href="cart.php">
                            <i class="fas fa-shopping-cart"></i>
                            <?php if ($cartCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $cartCount; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">
                            <i class="fas fa-user-plus me-1"></i>Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<style>
/* Navbar Styles */
.navbar {
    padding: 0.5rem 0;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.navbar-brand {
    font-size: 1.5rem;
    font-weight: 700;
    color: #dc3545 !important;
    padding: 0.5rem 0;
}

.nav-link {
    padding: 0.5rem 1rem !important;
    color: rgba(255,255,255,0.85) !important;
    transition: color 0.3s ease;
}

.nav-link:hover {
    color: #ffffff !important;
}

.nav-link.active {
    color: #dc3545 !important;
    font-weight: 500;
}

/* Dropdown Styles */
.dropdown-menu {
    margin-top: 0.5rem;
    padding: 0.5rem 0;
    border: none;
    box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
}

.dropdown-item {
    padding: 0.5rem 1rem;
    color: rgba(255,255,255,0.85);
    transition: all 0.3s ease;
}

.dropdown-item:hover {
    background-color: rgba(255,255,255,0.1);
    color: #ffffff;
}

.dropdown-divider {
    border-color: rgba(255,255,255,0.1);
    margin: 0.5rem 0;
}

/* Search Styles */
.search-input {
    border: none;
    border-radius: 20px 0 0 20px;
    padding: 0.5rem 1rem;
    background: rgba(255,255,255,0.1);
    color: white;
}

.search-input::placeholder {
    color: rgba(255,255,255,0.7);
}

.search-input:focus {
    background: rgba(255,255,255,0.15);
    color: white;
    box-shadow: none;
    border: none;
}

.search-btn {
    border: none;
    border-radius: 0 20px 20px 0;
    background: #dc3545;
    color: white;
    padding: 0.5rem 1rem;
}

.search-btn:hover {
    background: #bb2d3b;
    color: white;
}

/* User Avatar */
.user-avatar {
    width: 32px;
    height: 32px;
    background: #6c757d;
}

/* Badge Styles */
.badge {
    font-size: 0.75rem;
}

/* Responsive */
@media (max-width: 991.98px) {
    .navbar-nav {
        margin-top: 1rem;
    }
    
    .search-form {
        margin: 1rem 0;
    }
    
    .user-avatar {
        width: 24px;
        height: 24px;
    }
}
</style>

<script>
// Update cart count function
function updateCartCount() {
    fetch('includes/get-cart-count.php')
        .then(response => response.json())
        .then(data => {
            const cartBadge = document.querySelector('.navbar-nav .nav-link[href="cart.php"] .badge');
            if (data.count > 0) {
                if (cartBadge) {
                    cartBadge.textContent = data.count;
                } else {
                    const cartLink = document.querySelector('.navbar-nav .nav-link[href="cart.php"]');
                    cartLink.innerHTML += `<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">${data.count}</span>`;
                }
            } else {
                if (cartBadge) {
                    cartBadge.remove();
                }
            }
        })
        .catch(error => console.error('Error updating cart count:', error));
}

// Update wishlist count function
function updateWishlistCount() {
    fetch('includes/get-wishlist-count.php')
        .then(response => response.json())
        .then(data => {
            const wishlistBadge = document.querySelector('.dropdown-item[href="wishlist.php"] .badge');
            if (data.count > 0) {
                if (wishlistBadge) {
                    wishlistBadge.textContent = data.count;
                } else {
                    const wishlistLink = document.querySelector('.dropdown-item[href="wishlist.php"]');
                    wishlistLink.innerHTML += `<span class="badge bg-danger ms-2">${data.count}</span>`;
                }
            } else {
                if (wishlistBadge) {
                    wishlistBadge.remove();
                }
            }
        })
        .catch(error => console.error('Error updating wishlist count:', error));
}

// Ensure Bootstrap dropdowns work
var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
dropdownElementList.map(function (dropdownToggleEl) {
    return new bootstrap.Dropdown(dropdownToggleEl);
});

document.querySelectorAll('.dropdown-toggle').forEach(function(dropdownToggleEl) {
    dropdownToggleEl.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var dropdown = new bootstrap.Dropdown(dropdownToggleEl);
        dropdown.toggle();
    });
});
</script>
