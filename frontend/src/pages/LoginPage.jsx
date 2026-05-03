import { useEffect, useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import useAuth from "../hooks/useAuth";

function LoginPage() {
  const navigate = useNavigate();
  const { login, isAuthenticated, user } = useAuth();
  const [form, setForm] = useState({ username: "", password: "" });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    if (isAuthenticated) {
      navigate(user?.isAdmin ? "/admin/dashboard" : "/profile", { replace: true });
    }
  }, [isAuthenticated, user, navigate]);

  async function onSubmit(event) {
    event.preventDefault();
    setLoading(true);
    setError("");

    try {
      const data = await login(form);
      navigate(data.redirectTo === "/admin/dashboard" ? "/admin/dashboard" : "/profile");
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <section className="card auth-card">
      <h1>Login</h1>
      {error ? <p className="error">{error}</p> : null}
      <form onSubmit={onSubmit} className="form">
        <label htmlFor="username">Username or Email</label>
        <input
          id="username"
          type="text"
          required
          value={form.username}
          onChange={(e) => setForm((prev) => ({ ...prev, username: e.target.value }))}
        />

        <label htmlFor="password">Password</label>
        <input
          id="password"
          type="password"
          required
          value={form.password}
          onChange={(e) => setForm((prev) => ({ ...prev, password: e.target.value }))}
        />

        <button type="submit" disabled={loading}>
          {loading ? "Logging in..." : "Login"}
        </button>
      </form>

      <p className="small-text">
        Do not have an account? <Link to="/register">Register here</Link>
      </p>
    </section>
  );
}

export default LoginPage;
