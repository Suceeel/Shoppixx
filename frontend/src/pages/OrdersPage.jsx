import { useCallback, useEffect, useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import { request } from "../lib/api";

const CANCEL_REASONS = [
  "Changed my mind",
  "Found better price elsewhere",
  "Ordered by mistake",
  "Other",
];

function OrdersPage() {
  const [searchParams] = useSearchParams();
  const [orders, setOrders] = useState([]);
  const [showCancelled, setShowCancelled] = useState(false);
  const [pendingCancelId, setPendingCancelId] = useState(0);
  const [cancelReason, setCancelReason] = useState("");
  const [otherReason, setOtherReason] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);

  const loadOrders = useCallback(
    async (cancelled = showCancelled, withLoader = true) => {
      if (withLoader) {
        setLoading(true);
      }
      setError("");
      try {
        const data = await request(`/api/orders?show_cancelled=${cancelled ? "1" : "0"}`);
        setOrders(data.orders || []);
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    },
    [showCancelled]
  );

  useEffect(() => {
    async function fetchOrders() {
      await loadOrders(showCancelled, false);
    }
    fetchOrders();
  }, [showCancelled, loadOrders]);

  async function cancelOrder() {
    const reason = cancelReason === "Other" ? otherReason.trim() : cancelReason;
    if (!pendingCancelId || !reason) {
      return;
    }
    try {
      await request(`/api/orders/${pendingCancelId}/cancel`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ cancel_reason: reason }),
      });
      setPendingCancelId(0);
      setCancelReason("");
      setOtherReason("");
      await loadOrders(showCancelled);
    } catch (err) {
      setError(err.message);
    }
  }

  if (loading) {
    return <section className="card"><p>Loading orders...</p></section>;
  }

  return (
    <section className="py-5">
      <div className="container">
      <div className="d-flex justify-content-between align-items-center mb-4">
        <h2 className="mb-0">My Orders</h2>
        <div className="d-flex gap-2">
          <button
            type="button"
            className={`btn ${!showCancelled ? "btn-primary" : "btn-outline-primary"} border-dark`}
            onClick={() => setShowCancelled(false)}
          >
            <i className="fas fa-list me-1"></i> Active Orders
          </button>
          <button
            type="button"
            className={`btn ${showCancelled ? "btn-primary" : "btn-outline-primary"} border-dark`}
            onClick={() => setShowCancelled(true)}
          >
            <i className="fas fa-times-circle me-1"></i> Cancelled Orders
          </button>
        </div>
      </div>

      {searchParams.get("payment") === "failed" ? (
        <div className="alert alert-danger">Payment failed. Please try again or use a different method.</div>
      ) : null}
      {error ? <div className="alert alert-danger">{error}</div> : null}

      {pendingCancelId ? (
        <div className="card mb-4">
          <div className="card-body">
            <h5 className="mb-3">Cancel Order #{String(pendingCancelId).padStart(6, "0")}</h5>
            <div className="row g-3">
              <div className="col-md-6">
                <select className="form-select" value={cancelReason} onChange={(e) => setCancelReason(e.target.value)}>
                  <option value="">Select a reason</option>
                  {CANCEL_REASONS.map((reason) => (
                    <option key={reason} value={reason}>{reason}</option>
                  ))}
                </select>
              </div>
              {cancelReason === "Other" ? (
                <div className="col-md-6">
                  <input
                    className="form-control"
                    placeholder="Please specify"
                    value={otherReason}
                    onChange={(e) => setOtherReason(e.target.value)}
                  />
                </div>
              ) : null}
            </div>
            <div className="d-flex gap-2 mt-3">
              <button type="button" className="btn btn-danger" onClick={cancelOrder}>Confirm Cancel</button>
              <button
                type="button"
                className="btn btn-outline-secondary"
                onClick={() => {
                  setPendingCancelId(0);
                  setCancelReason("");
                  setOtherReason("");
                }}
              >
                Close
              </button>
            </div>
          </div>
        </div>
      ) : null}

      {!orders.length ? (
        <div className="alert alert-info">
          {showCancelled ? "You don't have any cancelled orders." : "You haven't placed any orders yet."}{" "}
          <Link to="/shop" className="alert-link">Start shopping</Link>
        </div>
      ) : (
        <div className="table-responsive">
          <table className="table table-hover">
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
              {orders.map((order) => (
                <tr key={order.id}>
                  <td>#{String(order.id).padStart(6, "0")}</td>
                  <td>{new Date(order.created_at).toLocaleString()}</td>
                  <td>{order.item_count} item(s)</td>
                  <td>NPR {Number(order.total).toFixed(2)}</td>
                  <td>
                    {String(order.payment_method).toLowerCase() === "cod" ? (
                      <span className="badge bg-success"><i className="fas fa-money-bill-wave me-1"></i> Cash on Delivery</span>
                    ) : (
                      <span className="badge bg-primary"><i className="fas fa-wallet me-1"></i> eSewa</span>
                    )}
                  </td>
                  <td>
                    <span className={`badge bg-${
                      order.order_status === "Pending" ? "warning" :
                      order.order_status === "Processing" ? "info" :
                      order.order_status === "Shipped" ? "primary" :
                      order.order_status === "Delivered" ? "success" :
                      order.order_status === "Cancelled" ? "danger" : "secondary"
                    }`}>
                      {order.order_status}
                    </span>
                  </td>
                  <td>
                    <div className="d-flex gap-2 flex-wrap">
                      <Link to={`/orders/${order.id}`} className="btn btn-sm btn-outline-primary">
                        <i className="fas fa-eye"></i> View Details
                      </Link>
                      {!showCancelled && ["pending", "processing"].includes(String(order.order_status).toLowerCase()) ? (
                        <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => setPendingCancelId(order.id)}>
                          <i className="fas fa-times"></i> Cancel
                        </button>
                      ) : null}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      </div>
    </section>
  );
}

export default OrdersPage;
