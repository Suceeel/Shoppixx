import { useEffect, useMemo, useState } from "react";
import { request } from "../lib/api";
import AuthContext from "./authContext";

function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [authLoading, setAuthLoading] = useState(true);

  useEffect(() => {
    async function loadCurrentUser() {
      try {
        const data = await request("/api/auth/me");
        setUser(data.user);
      } catch {
        setUser(null);
      } finally {
        setAuthLoading(false);
      }
    }

    loadCurrentUser();
  }, []);

  const value = useMemo(
    () => ({
      user,
      authLoading,
      isAuthenticated: Boolean(user),
      async login(payload) {
        const data = await request("/api/auth/login", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });
        setUser(data.user);
        return data;
      },
      async register(formData) {
        const data = await request("/api/auth/register", {
          method: "POST",
          body: formData,
        });
        setUser(data.user);
        return data;
      },
      async logout() {
        try {
          await request("/api/auth/logout", { method: "POST" });
        } finally {
          setUser(null);
        }
      },
    }),
    [user, authLoading]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export { AuthProvider };
