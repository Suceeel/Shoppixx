import { useEffect, useMemo, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import useAuth from "../hooks/useAuth";
import { request } from "../lib/api";
import { toUploadUrl } from "../lib/assets";

function ProfilePage() {
  const navigate = useNavigate();
  const { user, logout } = useAuth();
  const [orders, setOrders] = useState([]);
  const [activeTab, setActiveTab] = useState("profile");

  useEffect(() => {
    async function loadOrders() {
      try {
        const data = await request("/api/orders?show_cancelled=0");
        setOrders(Array.isArray(data.orders) ? data.orders : []);
      } catch {
        setOrders([]);
      }
    }
    loadOrders();
  }, []);

  const stats = useMemo(() => {
    const totalOrders = orders.length;
    const totalSpent = orders.reduce((sum, order) => sum + Number(order.total || 0), 0);
    return { totalOrders, totalSpent };
  }, [orders]);

  async function handleLogout() {
    try {
      await logout();
    } catch {
      // Local session is still cleared by auth context.
    }
    navigate("/login");
  }

  return (
    <>
      <div className="profile-header">
        <div className="container">
          <div className="d-flex align-items-center gap-4">
            <img
              src={toUploadUrl(user?.avatar)}
              alt="Profile"
              className="profile-avatar"
              onError={(e) => {
                e.currentTarget.src = "https://via.placeholder.com/120x120?text=User";
              }}
            />
            <div>
              <h1 className="mb-2">{`${user?.first_name || ""} ${user?.last_name || ""}`.trim() || user?.username || "My Profile"}</h1>
              <p className="mb-0"><i className="fas fa-envelope me-2"></i>{user?.email || "-"}</p>
              {user?.phone ? <p className="mb-0"><i className="fas fa-phone me-2"></i>{user.phone}</p> : null}
            </div>
          </div>
        </div>
      </div>

      <section className="container py-4">
        <div className="row">
          <div className="col-md-3 mb-4">
            <div className="card stats-card mb-3">
              <div className="card-body text-center">
                <i className="fas fa-shopping-bag stats-icon"></i>
                <h3>{stats.totalOrders}</h3>
                <p className="mb-0">Total Orders</p>
              </div>
            </div>
            <div className="card stats-card mb-4">
              <div className="card-body text-center">
                <i className="fas fa-money-bill-wave stats-icon"></i>
                <h3>NPR {stats.totalSpent.toFixed(2)}</h3>
                <p className="mb-0">Total Spent</p>
              </div>
            </div>
            <div className="nav flex-column nav-pills profile-pills">
              <button type="button" className={`nav-link ${activeTab === "profile" ? "active" : ""}`} onClick={() => setActiveTab("profile")}>
                <i className="fas fa-user"></i><span>Profile</span>
              </button>
              <button type="button" className={`nav-link ${activeTab === "orders" ? "active" : ""}`} onClick={() => setActiveTab("orders")}>
                <i className="fas fa-shopping-bag"></i><span>Orders</span>
              </button>
              <button type="button" className={`nav-link ${activeTab === "security" ? "active" : ""}`} onClick={() => setActiveTab("security")}>
                <i className="fas fa-shield-alt"></i><span>Security</span>
              </button>
            </div>
          </div>

          <div className="col-md-9">
            {activeTab === "profile" ? (
              <div className="card">
                <div className="card-header"><h5 className="mb-0">Profile Information</h5></div>
                <div className="card-body">
                  <div className="row">
                    <div className="col-md-6 mb-3">
                      <label className="form-label">Username</label>
                      <input className="form-control" value={user?.username || ""} readOnly />
                    </div>
                    <div className="col-md-6 mb-3">
                      <label className="form-label">Role</label>
                      <input className="form-control" value={user?.role || "user"} readOnly />
                    </div>
                  </div>
                  <div className="row">
                    <div className="col-md-6 mb-3">
                      <label className="form-label">First Name</label>
                      <input className="form-control" value={user?.first_name || ""} readOnly />
                    </div>
                    <div className="col-md-6 mb-3">
                      <label className="form-label">Last Name</label>
                      <input className="form-control" value={user?.last_name || ""} readOnly />
                    </div>
                  </div>
                  <div className="mb-3">
                    <label className="form-label">Email</label>
                    <input className="form-control" value={user?.email || ""} readOnly />
                  </div>
                </div>
              </div>
            ) : null}

            {activeTab === "orders" ? (
              <div className="card">
                <div className="card-header d-flex justify-content-between align-items-center">
                  <h5 className="mb-0">Recent Orders</h5>
                  <Link to="/orders" className="btn btn-outline-primary btn-sm"><i className="fas fa-list me-2"></i>View All</Link>
                </div>
                <div className="card-body">
                  {!orders.length ? (
                    <p className="text-center text-muted my-4"><i className="fas fa-shopping-bag fa-3x mb-3"></i><br />No orders yet</p>
                  ) : (
                    <div className="row">
                      {orders.slice(0, 6).map((order) => (
                        <div className="col-md-6 mb-4" key={order.id}>
                          <div className="card order-card h-100">
                            <div className="card-body">
                              <div className="d-flex justify-content-between align-items-center mb-3">
                                <h6 className="mb-0">Order #{String(order.id).padStart(6, "0")}</h6>
                                <span className="badge bg-secondary">{order.order_status}</span>
                              </div>
                              <p className="text-muted mb-2"><i className="fas fa-calendar-alt me-2"></i>{new Date(order.created_at).toLocaleDateString()}</p>
                              <p className="text-muted mb-2"><i className="fas fa-shopping-cart me-2"></i>{order.item_count} items</p>
                              <p className="mb-0"><strong>Total:</strong> NPR {Number(order.total).toFixed(2)}</p>
                            </div>
                          </div>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </div>
            ) : null}

            {activeTab === "security" ? (
              <div className="card">
                <div className="card-header"><h5 className="mb-0">Security</h5></div>
                <div className="card-body">
                  <p className="text-muted">Password and advanced security options can be added next.</p>
                  <button type="button" className="btn btn-outline-danger" onClick={handleLogout}>Logout</button>
                </div>
              </div>
            ) : null}
          </div>
        </div>
      </section>
    </>
  );
}

export default ProfilePage;
