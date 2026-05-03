import { Link, useLocation, useNavigate } from "react-router-dom";
import { useEffect, useState } from "react";
import useAuth from "../hooks/useAuth";
import { request } from "../lib/api";

function StoreHeader() {
  const location = useLocation();
  const navigate = useNavigate();
  const { user, isAuthenticated, logout } = useAuth();
  const [cartCount, setCartCount] = useState(0);
  const [wishlistCount, setWishlistCount] = useState(0);
  const [search, setSearch] = useState("");

  useEffect(() => {
    async function loadCounts() {
      if (!isAuthenticated) {
        setCartCount(0);
        setWishlistCount(0);
        return;
      }
      try {
        const [cartRes, wishlistRes] = await Promise.all([
          request("/api/cart/count"),
          request("/api/wishlist/count"),
        ]);
        setCartCount(Number(cartRes.cart_count || 0));
        setWishlistCount(Number(wishlistRes.count || 0));
      } catch {
        setCartCount(0);
        setWishlistCount(0);
      }
    }
    loadCounts();
  }, [isAuthenticated, location.pathname]);

  function isActive(path) {
    return location.pathname === path;
  }

  async function handleLogout() {
    try {
      await logout();
    } catch {
      // local auth state is already cleared in context
    }
    navigate("/login");
  }

  function submitSearch(event) {
    event.preventDefault();
    const query = search.trim();
    navigate(query ? `/shop?search=${encodeURIComponent(query)}` : "/shop");
  }

  return (
    <nav className="navbar navbar-expand-lg navbar-dark bg-dark">
      <div className="container">
        <Link className="navbar-brand" to="/">
          <span>Shoppixx</span>
        </Link>

        <button
          className="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#navbarNav"
          aria-controls="navbarNav"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span className="navbar-toggler-icon" />
        </button>

        <div className="collapse navbar-collapse" id="navbarNav">
          <ul className="navbar-nav me-auto mb-2 mb-lg-0">
            <li className="nav-item">
              <Link className={`nav-link ${isActive("/") ? "active" : ""}`} to="/">Home</Link>
            </li>
            <li className="nav-item">
              <Link className={`nav-link ${isActive("/shop") ? "active" : ""}`} to="/shop">Shop</Link>
            </li>
            <li className="nav-item dropdown">
              <a
                className="nav-link dropdown-toggle"
                href="#"
                id="categoriesDropdown"
                role="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
              >
                Categories
              </a>
              <ul className="dropdown-menu dropdown-menu-dark" aria-labelledby="categoriesDropdown">
                <li><Link className="dropdown-item" to="/shop?category=Smartphones">Smartphones</Link></li>
                <li><Link className="dropdown-item" to="/shop?category=Watches">Watches</Link></li>
                <li><Link className="dropdown-item" to="/shop?category=Gaming Accessories">Gaming Accessories</Link></li>
              </ul>
            </li>
            <li className="nav-item">
              <Link className={`nav-link ${isActive("/about") ? "active" : ""}`} to="/about">About</Link>
            </li>
            <li className="nav-item">
              <Link className={`nav-link ${isActive("/contact") ? "active" : ""}`} to="/contact">Contact</Link>
            </li>
            <li className="nav-item">
              <Link className={`nav-link ${isActive("/chat") ? "active" : ""}`} to="/chat">Chat</Link>
            </li>
          </ul>

          <form className="d-flex me-3 nav-search-form" onSubmit={submitSearch}>
            <div className="input-group">
              <input
                className="form-control search-input"
                type="search"
                placeholder="Search products..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
              <button className="btn search-btn" type="submit">
                <i className="fas fa-search"></i>
              </button>
            </div>
          </form>

          <ul className="navbar-nav">
            {!isAuthenticated ? (
              <>
                <li className="nav-item"><Link className="nav-link" to="/login">Login</Link></li>
                <li className="nav-item"><Link className="nav-link" to="/register">Register</Link></li>
              </>
            ) : (
              <>
                <li className="nav-item dropdown">
                  <a
                    className="nav-link dropdown-toggle d-flex align-items-center"
                    href="#"
                    id="userDropdown"
                    role="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                  >
                    <span className="d-none d-lg-inline">{user?.username || "Profile"}</span>
                  </a>
                  <ul className="dropdown-menu dropdown-menu-dark dropdown-menu-end" aria-labelledby="userDropdown">
                    <li><Link className="dropdown-item" to="/profile"><i className="fas fa-user me-2"></i>Profile</Link></li>
                    <li><Link className="dropdown-item" to="/orders"><i className="fas fa-box me-2"></i>My Orders</Link></li>
                    {user?.isAdmin || user?.role === "admin" ? (
                      <>
                        <li><hr className="dropdown-divider" /></li>
                        <li><Link className="dropdown-item" to="/admin/dashboard"><i className="fas fa-tachometer-alt me-2"></i>Admin Dashboard</Link></li>
                      </>
                    ) : null}
                    <li><hr className="dropdown-divider" /></li>
                    <li>
                      <button type="button" className="dropdown-item text-danger" onClick={handleLogout}>
                        <i className="fas fa-sign-out-alt me-2"></i>Logout
                      </button>
                    </li>
                  </ul>
                </li>
                <li className="nav-item">
                  <Link className="nav-link position-relative nav-icon-link" to="/wishlist">
                    Wishlist
                    {wishlistCount > 0 ? <span className="badge bg-danger ms-2">{wishlistCount}</span> : null}
                  </Link>
                </li>
                <li className="nav-item">
                  <Link className="nav-link position-relative nav-icon-link" to="/cart">
                    Cart
                    {cartCount > 0 ? <span className="badge bg-danger ms-2">{cartCount}</span> : null}
                  </Link>
                </li>
              </>
            )}
          </ul>
        </div>
      </div>
    </nav>
  );
}

export default StoreHeader;
