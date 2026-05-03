const crypto = require("crypto");

function ensureCsrfCookie(req, res, next) {
  const existing = req.cookies?.csrf_token;
  if (!existing) {
    const token = crypto.randomBytes(24).toString("hex");
    res.cookie("csrf_token", token, {
  httpOnly: false,
  secure: process.env.NODE_ENV === "production",
  sameSite: process.env.NODE_ENV === "production" ? "lax" : "none",
  path: "/",
  maxAge: 7 * 24 * 60 * 60 * 1000,
});
  }
  return next();
}

function verifyCsrfToken(req, res, next) {
  const method = String(req.method || "GET").toUpperCase();
  if (!["POST", "PUT", "PATCH", "DELETE"].includes(method)) {
    return next();
  }

  const cookieToken = req.cookies?.csrf_token;
  const headerToken = req.headers["x-csrf-token"];
  if (!cookieToken || !headerToken || cookieToken !== headerToken) {
    return res.status(403).json({ message: "Invalid CSRF token" });
  }
  return next();
}

module.exports = {
  ensureCsrfCookie,
  verifyCsrfToken,
};
