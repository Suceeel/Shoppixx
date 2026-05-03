import { useEffect, useMemo, useState } from "react";
import { Link, useNavigate, useSearchParams } from "react-router-dom";
import { request } from "../lib/api";
import useAuth from "../hooks/useAuth";

const initialForm = {
  phone: "",
  city: "",
  area: "",
  ward: "",
  tole: "",
  delivery_date: "",
  instructions: "",
  payment_method: "cod",
};

function CheckoutPage() {
  const navigate = useNavigate();
  const { user } = useAuth();
  const [searchParams] = useSearchParams();
  const [form, setForm] = useState(initialForm);
  const [summary, setSummary] = useState(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState("");

  const productId = useMemo(() => searchParams.get("product_id") || "", [searchParams]);
  const quantity = useMemo(() => searchParams.get("quantity") || "1", [searchParams]);
  const parsedProductId = useMemo(() => {
    const value = Number(productId);
    return Number.isInteger(value) && value > 0 ? value : 0;
  }, [productId]);
  const parsedQuantity = useMemo(() => {
    const value = Number(quantity);
    return Number.isInteger(value) && value > 0 ? value : 1;
  }, [quantity]);

  useEffect(() => {
    async function loadSummary() {
      setLoading(true);
      setError("");
      try {
        const query = new URLSearchParams();
        if (parsedProductId) {
          query.set("product_id", String(parsedProductId));
          query.set("quantity", String(parsedQuantity));
        }
        const data = await request(`/api/orders/checkout-summary?${query.toString()}`);
        setSummary(data);
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    }
    loadSummary();
  }, [parsedProductId, parsedQuantity]);

  async function onSubmit(event) {
    event.preventDefault();
    const selectedDate = new Date(form.delivery_date);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    if (!form.phone.trim()) {
      setError("Phone is required.");
      return;
    }
    if (Number(form.ward) <= 0) {
      setError("Ward number must be greater than 0.");
      return;
    }
    if (!form.delivery_date || Number.isNaN(selectedDate.getTime()) || selectedDate < today) {
      setError("Delivery date must be today or later.");
      return;
    }

    setSubmitting(true);
    setError("");
    try {
      const payload = { ...form };
      if (parsedProductId) {
        payload.product_id = parsedProductId;
        payload.quantity = parsedQuantity;
      }
      const data = await request("/api/orders/checkout", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });

      if (data.paymentMethod === "esewa" && data.esewaForm?.action && data.esewaForm?.fields) {
        const formElement = document.createElement("form");
        formElement.method = "POST";
        formElement.action = data.esewaForm.action;
        Object.entries(data.esewaForm.fields).forEach(([key, value]) => {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = key;
          input.value = String(value);
          formElement.appendChild(input);
        });
        document.body.appendChild(formElement);
        formElement.submit();
        return;
      }

      navigate(`/orders/${data.orderId}?placed=1`);
    } catch (err) {
      setError(err.message);
    } finally {
      setSubmitting(false);
    }
  }

  if (loading) {
    return <section className="card"><p>Loading checkout...</p></section>;
  }

  return (
    <section className="checkout-section py-5">
      <div className="container">
        <nav aria-label="breadcrumb" className="mb-4">
          <ol className="breadcrumb">
            <li className="breadcrumb-item"><Link to="/">Home</Link></li>
            <li className="breadcrumb-item"><Link to="/cart">Shopping Cart</Link></li>
            <li className="breadcrumb-item active">Checkout</li>
          </ol>
        </nav>
        <h2 className="mb-5">Checkout</h2>
        {error ? <div className="alert alert-danger">{error}</div> : null}

      {!summary?.items?.length ? (
        <div className="alert alert-info">No items available for checkout.</div>
      ) : (
        <div className="row">
          <div className="col-lg-8">
            <div className="card mb-4">
              <div className="card-body">
                <h4 className="mb-4">Shipping Information</h4>
                <form className="checkout-form" onSubmit={onSubmit}>
                  <h5 className="mb-4">Personal Information</h5>
                  <div className="row">
                    <div className="col-md-6">
                      <div className="form-group">
                        <label htmlFor="first_name">First Name</label>
                        <input id="first_name" className="form-control" value={user?.firstName || user?.first_name || ""} readOnly />
                      </div>
                    </div>
                    <div className="col-md-6">
                      <div className="form-group">
                        <label htmlFor="last_name">Last Name</label>
                        <input id="last_name" className="form-control" value={user?.lastName || user?.last_name || ""} readOnly />
                      </div>
                    </div>
                  </div>
                  <div className="form-group">
                    <label htmlFor="email">Email Address</label>
                    <input id="email" className="form-control" value={user?.email || ""} readOnly />
                  </div>

                  <h5 className="mt-4 mb-4">Contact Information</h5>
                  <div className="form-group">
                    <label className="required" htmlFor="phone">Phone Number</label>
                    <input id="phone" className="form-control" required value={form.phone} onChange={(e) => setForm((p) => ({ ...p, phone: e.target.value }))} />
                  </div>

                  <h5 className="mt-4 mb-4">Delivery Address</h5>
                  <div className="row">
                    <div className="col-md-6">
                      <div className="form-group">
                        <label className="required" htmlFor="city">City</label>
                        <select id="city" className="form-select" required value={form.city} onChange={(e) => setForm((p) => ({ ...p, city: e.target.value }))}>
                          <option value="">Select City</option>
                          <option value="Kathmandu">Kathmandu</option>
                          <option value="Lalitpur">Lalitpur</option>
                          <option value="Bhaktapur">Bhaktapur</option>
                        </select>
                      </div>
                    </div>
                    <div className="col-md-6">
                      <div className="form-group">
                        <label className="required" htmlFor="area">Area</label>
                        <input id="area" className="form-control" required value={form.area} onChange={(e) => setForm((p) => ({ ...p, area: e.target.value }))} />
                      </div>
                    </div>
                  </div>

                  <div className="row">
                    <div className="col-md-6">
                      <div className="form-group">
                        <label className="required" htmlFor="ward">Ward Number</label>
                        <input id="ward" type="number" className="form-control" required value={form.ward} onChange={(e) => setForm((p) => ({ ...p, ward: e.target.value }))} />
                      </div>
                    </div>
                    <div className="col-md-6">
                      <div className="form-group">
                        <label className="required" htmlFor="tole">Tole/Street</label>
                        <input id="tole" className="form-control" required value={form.tole} onChange={(e) => setForm((p) => ({ ...p, tole: e.target.value }))} />
                      </div>
                    </div>
                  </div>

                  <div className="form-group">
                    <label htmlFor="instructions">Delivery Instructions (Optional)</label>
                    <textarea id="instructions" className="form-control" rows="3" value={form.instructions} onChange={(e) => setForm((p) => ({ ...p, instructions: e.target.value }))} />
                  </div>

                  <div className="form-group">
                    <label className="required" htmlFor="delivery_date">Delivery Date</label>
                    <div className="delivery-date">
                      <input
                        id="delivery_date"
                        type="date"
                        className="form-control"
                        required
                        value={form.delivery_date}
                        onChange={(e) => setForm((p) => ({ ...p, delivery_date: e.target.value }))}
                      />
                    </div>
                    <div className="delivery-note">* Delivery is available between 10 AM to 6 PM</div>
                  </div>

                  <h5 className="mt-4 mb-4">Payment Method</h5>
                  <div className="form-group payment-methods">
                    <div className="form-check mb-3">
                      <input
                        className="form-check-input"
                        type="radio"
                        name="payment_method"
                        id="cod"
                        value="cod"
                        checked={form.payment_method === "cod"}
                        onChange={(e) => setForm((p) => ({ ...p, payment_method: e.target.value }))}
                      />
                      <label className="form-check-label d-flex align-items-center" htmlFor="cod">
                        <i className="fas fa-money-bill-wave me-2 text-success"></i>
                        Cash on Delivery
                        <small className="text-muted ms-2">(Pay when you receive)</small>
                      </label>
                    </div>
                    <div className="form-check">
                      <input
                        className="form-check-input"
                        type="radio"
                        name="payment_method"
                        id="esewa"
                        value="esewa"
                        checked={form.payment_method === "esewa"}
                        onChange={(e) => setForm((p) => ({ ...p, payment_method: e.target.value }))}
                      />
                      <label className="form-check-label d-flex align-items-center" htmlFor="esewa">
                        <i className="fas fa-wallet me-2 text-success"></i>
                        eSewa
                        <small className="text-muted ms-2">(Pay instantly via eSewa)</small>
                      </label>
                    </div>
                  </div>

                  <hr className="my-4" />
                  <button type="submit" className="btn btn-danger w-100 btn-lg" disabled={submitting}>
                    {submitting ? "Placing Order..." : "Place Order"} <i className="fas fa-arrow-right ms-2"></i>
                  </button>
                </form>
              </div>
            </div>
          </div>

          <div className="col-lg-4">
            <div className="card">
              <div className="card-body">
                <h4 className="mb-4">Order Summary</h4>
                <div className="table-responsive">
                  <table className="table">
                    <thead>
                      <tr>
                        <th>Product</th>
                        <th>Total</th>
                      </tr>
                    </thead>
                    <tbody>
                      {summary.items.map((item) => (
                        <tr key={item.id}>
                          <td>{item.name} x {item.quantity}</td>
                          <td>NPR {(Number(item.price) * Number(item.quantity)).toFixed(2)}</td>
                        </tr>
                      ))}
                    </tbody>
                    <tfoot>
                      <tr>
                        <th>Subtotal</th>
                        <td>NPR {Number(summary.subtotal).toFixed(2)}</td>
                      </tr>
                      <tr>
                        <th>Shipping</th>
                        <td>NPR {Number(summary.shipping).toFixed(2)}</td>
                      </tr>
                      <tr>
                        <th>Total</th>
                        <td>NPR {Number(summary.total).toFixed(2)}</td>
                      </tr>
                    </tfoot>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}
      </div>
    </section>
  );
}

export default CheckoutPage;
