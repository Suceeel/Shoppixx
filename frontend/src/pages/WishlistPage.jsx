import { useEffect, useState } from "react";
import { Link } from "react-router-dom";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";

function WishlistPage() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  async function loadWishlist({ withLoader = true } = {}) {
    if (withLoader) {
      setLoading(true);
    }
    setError("");
    try {
      const response = await request("/api/wishlist");
      setItems(response.items || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    async function fetchInitialWishlist() {
      await loadWishlist({ withLoader: false });
    }
    fetchInitialWishlist();
  }, []);

  async function removeItem(productId) {
    try {
      await request(`/api/wishlist/${productId}`, { method: "DELETE" });
      await loadWishlist();
    } catch (err) {
      setError(err.message);
    }
  }

  async function addToCart(productId) {
    try {
      await request("/api/cart/add", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ product_id: productId, quantity: 1 }),
      });
    } catch (err) {
      setError(err.message);
    }
  }

  if (loading) {
    return <section className="card"><p>Loading wishlist...</p></section>;
  }

  return (
    <section className="wishlist-section py-5">
      <div className="container">
      <nav aria-label="breadcrumb" className="mb-4">
        <ol className="breadcrumb">
          <li className="breadcrumb-item"><Link to="/">Home</Link></li>
          <li className="breadcrumb-item active">My Wishlist</li>
        </ol>
      </nav>

      <div className="d-flex justify-content-between align-items-center mb-4">
        <h2 className="mb-0">My Wishlist</h2>
        <span className="text-muted">{items.length} item(s)</span>
      </div>

      {error ? <div className="alert alert-danger">{error}</div> : null}
      {!items.length ? (
        <div className="empty-wishlist">
          <i className="fas fa-heart"></i>
          <h3>Your wishlist is empty</h3>
          <p className="text-muted">Start adding products to your wishlist to save them for later.</p>
          <Link to="/shop" className="btn btn-primary">
            <i className="fas fa-shopping-bag me-2"></i>Start Shopping
          </Link>
        </div>
      ) : (
        <>
        <div className="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
          {items.map((item) => (
            <div key={item.id} className="col">
              <div className="card wishlist-card h-100 shadow-sm">
                <div className="position-relative">
                  <img src={toUploadUrl(item.image)} className="card-img-top product-image" alt={item.name} />
                  <div className="position-absolute top-0 end-0 p-2">
                    <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => removeItem(item.id)}>
                      <i className="fas fa-times"></i>
                    </button>
                  </div>
                </div>
                <div className="card-body d-flex flex-column">
                  <h6 className="card-title text-truncate">{item.name}</h6>
                  <p className="card-text text-muted small mb-2"><i className="fas fa-tag me-1"></i>{item.category}</p>
                  {item.brand_name ? <p className="card-text text-muted small mb-2"><i className="fas fa-copyright me-1"></i>{item.brand_name}</p> : null}
                  <h6 className="card-subtitle mb-3 text-primary">NPR {Number(item.price).toFixed(2)}</h6>
                  <div className="mt-auto d-grid gap-2">
                    <Link to={`/products/${item.id}`} className="btn btn-outline-primary btn-sm">
                      <i className="fas fa-eye me-1"></i>View Details
                    </Link>
                    {Number(item.stock) > 0 ? (
                      <button type="button" className="btn btn-primary btn-sm" onClick={() => addToCart(item.id)}>
                        <i className="fas fa-cart-plus me-1"></i>Add to Cart
                      </button>
                    ) : (
                      <button type="button" className="btn btn-secondary btn-sm" disabled>
                        <i className="fas fa-times me-1"></i>Out of Stock
                      </button>
                    )}
                  </div>
                </div>
                <div className="card-footer bg-transparent">
                  <small className="text-muted"><i className="fas fa-clock me-1"></i>Saved for later</small>
                </div>
              </div>
            </div>
          ))}
        </div>
        <div className="mt-4 p-3 bg-light rounded">
          <div className="row align-items-center">
            <div className="col-md-6"><h6 className="mb-0">Bulk Actions</h6></div>
            <div className="col-md-6 text-end">
              <Link to="/shop" className="btn btn-outline-primary me-2"><i className="fas fa-shopping-bag me-1"></i>Continue Shopping</Link>
              <Link to="/cart" className="btn btn-primary"><i className="fas fa-shopping-cart me-1"></i>View Cart</Link>
            </div>
          </div>
        </div>
        </>
      )}
      </div>
    </section>
  );
}

export default WishlistPage;
