import { Navigate } from "react-router-dom";
import useAuth from "../hooks/useAuth";

function ProtectedRoute({ children, requireAdmin = false }) {
  const { user, authLoading, isAuthenticated } = useAuth();
  const hasAdminAccess = Boolean(user?.isAdmin || user?.role === "admin");

  if (authLoading) {
    return <div className="page"><p>Loading session...</p></div>;
  }

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  if (requireAdmin && !hasAdminAccess) {
    return <Navigate to="/profile" replace />;
  }

  return children;
}

export default ProtectedRoute;
