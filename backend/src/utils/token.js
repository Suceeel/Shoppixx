const jwt = require("jsonwebtoken");

function getJwtSecret() {
  const secret = process.env.JWT_SECRET;
  if (secret && secret.length >= 16) {
    return secret;
  }

  if (process.env.NODE_ENV === "production") {
    throw new Error("JWT_SECRET must be set in production");
  }

  return "dev-only-insecure-secret";
}

function createAuthToken(user) {
  return jwt.sign(
    {
      userId: user.id,
      username: user.username,
      role: user.role || "user",
      isAdmin: Number(user.is_admin || 0),
    },
    getJwtSecret(),
    { expiresIn: "7d" }
  );
}

function verifyAuthToken(token) {
  return jwt.verify(token, getJwtSecret());
}

module.exports = {
  createAuthToken,
  verifyAuthToken,
};
