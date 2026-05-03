import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";

function CartPage() {
  const navigate = useNavigate();
  const [data, setData] = useState({ items: [], subtotal: 0, shipping: 0, total: 0, freeShippingThreshold: 5000 });
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);

  async function loadCart({ withLoader = true } = {}) {
    if (withLoader) {
      setLoading(true);
    }
    setError("");
    try {
      const response = await request("/api/cart");
      setData(response);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    async function fetchInitialCart() {
      await loadCart({ withLoader: false });
    }
    fetchInitialCart();
  }, []);

  async function removeItem(productId) {
    try {
      await request(`/api/cart/${productId}`, { method: "DELETE" });
      await loadCart();
    } catch (err) {
      setError(err.message);
    }
  }

  async function changeQty(productId, quantity) {
    try {
      await request("/api/cart", {
        method: "PATCH",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ quantities: { [productId]: quantity } }),
      });
      await loadCart();
    } catch (err) {
      setError(err.message);
    }
  }

  if (loading) {
    return <section className="card"><p>Loading cart...</p></section>;
  }

  return (
    <section className="cart-section py-5">
      <div className="container">
        <nav aria-label="breadcrumb" className="mb-4">
          <ol className="breadcrumb">
            <li className="breadcrumb-item"><Link to="/">Home</Link></li>
            <li className="breadcrumb-item active">Shopping Cart</li>
          </ol>
        </nav>

        <h2 className="mb-4">Shopping Cart</h2>
        {error ? <div className="alert alert-danger">{error}</div> : null}

      {!data.items.length ? (
        <div className="text-center py-5">
          <i className="fas fa-shopping-cart fa-4x text-muted mb-4"></i>
          <h3>Your cart is empty</h3>
          <p className="text-muted">Looks like you haven&apos;t added any items to your cart yet.</p>
          <Link to="/shop" className="btn btn-primary mt-3">
            <i className="fas fa-arrow-left me-2"></i>Continue Shopping
          </Link>
        </div>
      ) : (
        <div className="row">
          <div className="col-lg-8">
            <div className="card mb-4">
              <div className="card-body">
                <div className="table-responsive">
                  <table className="table table-hover">
                    <thead>
                      <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      {data.items.map((item) => (
                        <tr key={item.id}>
                          <td>
                            <div className="d-flex align-items-center">
                              <img
                                src={toUploadUrl(item.image)}
                                className="img-thumbnail me-3"
                                alt={item.name}
                                style={{ width: "80px", height: "80px", objectFit: "contain" }}
                              />
                              <div>
                                <h6 className="mb-0">
                                  <Link to={`/products/${item.id}`} className="text-dark">{item.name}</Link>
                                </h6>
                                {Number(item.quantity) > Number(item.stock) ? (
                                  <small className="text-danger">Only {item.stock} items available</small>
                                ) : null}
                              </div>
                            </div>
                          </td>
                          <td>NPR {Number(item.price).toFixed(2)}</td>
                          <td>
                            <div className="input-group" style={{ width: "130px" }}>
                              <button
                                type="button"
                                className="btn btn-outline-secondary btn-sm"
                                onClick={() => changeQty(item.id, Math.max(1, Number(item.quantity) - 1))}
                              >
                                <i className="fas fa-minus"></i>
                              </button>
                              <input
                                type="number"
                                className="form-control form-control-sm text-center"
                                min="1"
                                max={item.stock}
                                value={item.quantity}
                                onChange={(e) => changeQty(item.id, Number(e.target.value || 1))}
                              />
                              <button
                                type="button"
                                className="btn btn-outline-secondary btn-sm"
                                onClick={() => changeQty(item.id, Math.min(Number(item.stock), Number(item.quantity) + 1))}
                              >
                                <i className="fas fa-plus"></i>
                              </button>
                            </div>
                          </td>
                          <td>NPR {(Number(item.price) * Number(item.quantity)).toFixed(2)}</td>
                          <td>
                            <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => removeItem(item.id)}>
                              <i className="fas fa-trash"></i>
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
                <div className="d-flex justify-content-between align-items-center mt-4">
                  <Link to="/shop" className="btn btn-outline-primary">
                    <i className="fas fa-arrow-left me-2"></i>Continue Shopping
                  </Link>
                </div>
              </div>
            </div>
          </div>

          <div className="col-lg-4">
            <div className="card">
              <div className="card-body">
                <h5 className="card-title">Order Summary</h5>
                <hr />
                <div className="d-flex justify-content-between mb-2">
                  <span>Subtotal:</span>
                  <span>NPR {Number(data.subtotal).toFixed(2)}</span>
                </div>
                <div className="d-flex justify-content-between mb-2">
                  <span>Shipping:</span>
                  <span>NPR {Number(data.shipping).toFixed(2)}</span>
                </div>
                {Number(data.subtotal) < Number(data.freeShippingThreshold) ? (
                  <div className="alert alert-info py-2 mb-3">
                    <i className="fas fa-info-circle me-2"></i>
                    Add NPR {(Number(data.freeShippingThreshold) - Number(data.subtotal)).toFixed(2)} more for free shipping
                  </div>
                ) : (
                  <div className="alert alert-success py-2 mb-3">
                    <i className="fas fa-check-circle me-2"></i>Free shipping applied!
                  </div>
                )}
                <hr />
                <div className="d-flex justify-content-between mb-3">
                  <strong>Total:</strong>
                  <strong>NPR {Number(data.total).toFixed(2)}</strong>
                </div>
                <button type="button" className="btn btn-success w-100" onClick={() => navigate("/checkout")}>
                  Proceed to Checkout <i className="fas fa-arrow-right ms-2"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
      </div>
    </section>
  );
}

export default CartPage;
