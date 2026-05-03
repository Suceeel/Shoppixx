import { useEffect, useState } from "react";
import useAuth from "../hooks/useAuth";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";

function AdminDashboardPage() {
  const { user } = useAuth();
  const [tab, setTab] = useState("dashboard");
  const [dashboard, setDashboard] = useState(null);
  const [users, setUsers] = useState([]);
  const [orders, setOrders] = useState([]);
  const [products, setProducts] = useState([]);
  const [reviews, setReviews] = useState([]);
  const [faqs, setFaqs] = useState([]);
  const [sales, setSales] = useState([]);
  const [inventory, setInventory] = useState([]);
  const [categories, setCategories] = useState([]);
  const [error, setError] = useState("");

  async function loadDashboard() {
    const data = await request("/api/admin/dashboard");
    setDashboard(data);
  }

  async function loadUsers() {
    const data = await request("/api/admin/users");
    setUsers(data.users || []);
  }

  async function loadOrders() {
    const data = await request("/api/admin/orders");
    setOrders(data.orders || []);
  }

  async function loadProducts() {
    const data = await request("/api/admin/products");
    setProducts(data.products || []);
  }

  async function loadReviews() {
    const data = await request("/api/admin/reviews?status=all&page=1&limit=20");
    setReviews(data.reviews || []);
  }

  async function loadFaqs() {
    const data = await request("/api/admin/faqs");
    setFaqs(data.faqs || []);
  }

  async function loadReports() {
    const [salesRes, inventoryRes] = await Promise.all([
      request("/api/admin/reports/sales"),
      request("/api/admin/reports/inventory"),
    ]);
    setSales(salesRes.sales || []);
    setInventory(inventoryRes.inventory || []);
  }

  async function loadCategories() {
    const data = await request("/api/admin/categories");
    setCategories(data.categories || []);
  }

  useEffect(() => {
    async function init() {
      const results = await Promise.allSettled([
        loadDashboard(),
        loadUsers(),
        loadOrders(),
        loadProducts(),
        loadReviews(),
        loadFaqs(),
        loadReports(),
        loadCategories(),
      ]);
      const failed = results.filter((result) => result.status === "rejected");
      if (failed.length) {
        setError("Some admin data failed to load. You can still use available sections.");
      }
    }
    init();
  }, []);

  async function toggleAdmin(id) {
    try {
      await request(`/api/admin/users/${id}/toggle-admin`, { method: "POST" });
      await loadUsers();
    } catch (err) {
      setError(err.message);
    }
  }

  async function updateOrderStatus(id, status) {
    try {
      await request(`/api/admin/orders/${id}/status`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ status }),
      });
      await loadOrders();
    } catch (err) {
      setError(err.message);
    }
  }

  async function deleteProduct(id) {
    try {
      await request(`/api/admin/products/${id}`, { method: "DELETE" });
      await loadProducts();
    } catch (err) {
      setError(err.message);
    }
  }

  async function approveReview(id) {
    try {
      await request(`/api/admin/reviews/${id}/approve`, { method: "POST" });
      await loadReviews();
    } catch (err) {
      setError(err.message);
    }
  }

  async function deleteReview(id) {
    try {
      await request(`/api/admin/reviews/${id}`, { method: "DELETE" });
      await loadReviews();
    } catch (err) {
      setError(err.message);
    }
  }

  async function addFaq() {
    const question = window.prompt("FAQ Question:");
    if (!question) return;
    const answer = window.prompt("FAQ Answer:");
    if (!answer) return;
    try {
      await request("/api/admin/faqs", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ question, answer, category: "General", priority: 0 }),
      });
      await loadFaqs();
    } catch (err) {
      setError(err.message);
    }
  }

  async function deleteFaq(id) {
    try {
      await request(`/api/admin/faqs/${id}`, { method: "DELETE" });
      await loadFaqs();
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <section className="admin-layout">
      <aside className="admin-sidebar">
        <div className="px-3 mb-4">
          <h4 className="text-white mb-0">Admin Panel</h4>
          <small className="text-white-50">Welcome, {user?.username}</small>
        </div>
        <nav className="nav flex-column">
          <button type="button" className={`sidebar-link ${tab === "dashboard" ? "active" : ""}`} onClick={() => setTab("dashboard")}><i className="fas fa-tachometer-alt"></i>Dashboard</button>
          <button type="button" className={`sidebar-link ${tab === "users" ? "active" : ""}`} onClick={() => setTab("users")}><i className="fas fa-users"></i>Users</button>
          <button type="button" className={`sidebar-link ${tab === "orders" ? "active" : ""}`} onClick={() => setTab("orders")}><i className="fas fa-shopping-cart"></i>Orders</button>
          <button type="button" className={`sidebar-link ${tab === "products" ? "active" : ""}`} onClick={() => setTab("products")}><i className="fas fa-box"></i>Products</button>
          <button type="button" className={`sidebar-link ${tab === "reviews" ? "active" : ""}`} onClick={() => setTab("reviews")}><i className="fas fa-star"></i>Reviews</button>
          <button type="button" className={`sidebar-link ${tab === "faqs" ? "active" : ""}`} onClick={() => setTab("faqs")}><i className="fas fa-robot"></i>Chatbot FAQ</button>
          <button type="button" className={`sidebar-link ${tab === "reports" ? "active" : ""}`} onClick={() => setTab("reports")}><i className="fas fa-chart-line"></i>Reports</button>
          <button type="button" className={`sidebar-link ${tab === "categories" ? "active" : ""}`} onClick={() => setTab("categories")}><i className="fas fa-tags"></i>Categories</button>
        </nav>
      </aside>

      <div className="admin-main">
        <h2 className="mb-4">Dashboard Overview</h2>
        {error ? <div className="alert alert-danger">{error}</div> : null}

        {tab === "dashboard" && dashboard ? (
          <div className="row">
            <div className="col-md-3 mb-4"><div className="card stat-card bg-primary text-white"><div className="card-body"><h6>Total Users</h6><h2>{dashboard.counts.users}</h2></div></div></div>
            <div className="col-md-3 mb-4"><div className="card stat-card bg-success text-white"><div className="card-body"><h6>Total Products</h6><h2>{dashboard.counts.products}</h2></div></div></div>
            <div className="col-md-3 mb-4"><div className="card stat-card bg-info text-white"><div className="card-body"><h6>Total Orders</h6><h2>{dashboard.counts.orders}</h2></div></div></div>
            <div className="col-md-3 mb-4"><div className="card stat-card bg-warning text-white"><div className="card-body"><h6>Total Reviews</h6><h2>{dashboard.counts.reviews}</h2></div></div></div>
          </div>
        ) : null}

        {tab === "users" ? (
          <div className="table-responsive card p-3">
            <table className="table table-hover mb-0">
              <thead><tr><th>User</th><th>Email</th><th>Admin</th><th>Action</th></tr></thead>
              <tbody>
                {users.map((u) => (
                  <tr key={u.id}>
                    <td>{u.username}</td>
                    <td>{u.email}</td>
                    <td>{u.is_admin ? "Yes" : "No"}</td>
                    <td><button type="button" className="btn btn-sm btn-outline-primary" onClick={() => toggleAdmin(u.id)}>Toggle Admin</button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : null}

        {tab === "orders" ? (
          <div className="table-responsive card p-3">
            <table className="table table-hover mb-0">
              <thead><tr><th>Order</th><th>User</th><th>Total</th><th>Status</th></tr></thead>
              <tbody>
                {orders.map((o) => (
                  <tr key={o.id}>
                    <td>#{o.id}</td>
                    <td>{o.username}</td>
                    <td>NPR {Number(o.total).toFixed(2)}</td>
                    <td>
                      <select className="form-select form-select-sm" value={o.order_status || "Pending"} onChange={(e) => updateOrderStatus(o.id, e.target.value)}>
                        <option value="Pending">Pending</option><option value="Processing">Processing</option><option value="Shipped">Shipped</option><option value="Delivered">Delivered</option><option value="Cancelled">Cancelled</option>
                      </select>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : null}

        {tab === "products" ? (
          <div className="row">
            {products.map((p) => (
              <div className="col-md-4 mb-4" key={p.id}>
                <div className="card product-card h-100">
                  <img src={toUploadUrl(p.image)} alt={p.name} className="card-img-top p-3" style={{ height: "200px", objectFit: "contain" }} />
                  <div className="card-body">
                    <h6>{p.name}</h6>
                    <p>NPR {Number(p.price).toFixed(2)}</p>
                    <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => deleteProduct(p.id)}>Delete</button>
                  </div>
                </div>
              </div>
            ))}
          </div>
        ) : null}

        {tab === "reviews" ? (
          <div className="card p-3">
            {reviews.map((r) => (
              <div key={r.id} className="border-bottom pb-2 mb-2">
                <p className="mb-1"><strong>{r.product_name}</strong> - {r.rating}/5</p>
                <p className="mb-1">{r.review_text}</p>
                <div className="d-flex gap-2">
                  {!r.is_approved ? <button type="button" className="btn btn-sm btn-outline-success" onClick={() => approveReview(r.id)}>Approve</button> : null}
                  <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => deleteReview(r.id)}>Delete</button>
                </div>
              </div>
            ))}
          </div>
        ) : null}

        {tab === "faqs" ? (
          <div className="card p-3">
            <div className="mb-3"><button type="button" className="btn btn-primary btn-sm" onClick={addFaq}>Add FAQ</button></div>
            {faqs.map((f) => (
              <div key={f.id} className="border-bottom pb-2 mb-2 d-flex justify-content-between">
                <div><p className="mb-1"><strong>{f.question}</strong></p><p className="mb-0">{f.answer}</p></div>
                <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => deleteFaq(f.id)}>Delete</button>
              </div>
            ))}
          </div>
        ) : null}

        {tab === "reports" ? (
          <div className="row">
            <div className="col-md-6"><div className="card p-3"><h5>Sales Report</h5><p>Total rows: {sales.length}</p></div></div>
            <div className="col-md-6"><div className="card p-3"><h5>Inventory Report</h5><p>Total products: {inventory.length}</p></div></div>
          </div>
        ) : null}

        {tab === "categories" ? (
          <div className="card p-3">
            {categories.map((c) => (
              <p key={c.category}><strong>{c.category || "Uncategorized"}</strong> - {c.product_count} products</p>
            ))}
          </div>
        ) : null}
      </div>
    </section>
  );
}

export default AdminDashboardPage;
