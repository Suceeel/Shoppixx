const bcrypt = require("bcryptjs");
const { pool } = require("../db");
const { sanitizeInput } = require("../utils/sanitize");
const { createAuthToken } = require("../utils/token");

function setAuthCookie(res, token) {
  res.cookie("auth_token", token, {
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax",
    maxAge: 7 * 24 * 60 * 60 * 1000,
    path: "/",
  });
}

function mapUserForResponse(user) {
  return {
    id: user.id,
    username: user.username,
    email: user.email,
    firstName: user.first_name,
    lastName: user.last_name,
    avatar: user.avatar,
    role: user.role || "user",
    isAdmin: Number(user.is_admin || 0),
  };
}

async function login(req, res) {
  try {
    const identifier = sanitizeInput(req.body.username || req.body.identifier);
    const password = req.body.password || "";

    const [rows] = await pool.execute(
      "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1",
      [identifier, identifier]
    );

    if (!rows.length) {
      return res.status(400).json({ message: "Invalid username or password" });
    }

    const user = rows[0];
    const ok = await bcrypt.compare(password, user.password);
    if (!ok) {
      return res.status(400).json({ message: "Invalid username or password" });
    }

    const token = createAuthToken(user);
    setAuthCookie(res, token);

    return res.json({
      message: "Login successful",
      user: mapUserForResponse(user),
      redirectTo: Number(user.is_admin) ? "/admin/dashboard" : "/profile",
    });
  } catch (_error) {
    return res.status(500).json({ message: "Unable to process login" });
  }
}

async function register(req, res) {
  try {
    const username = sanitizeInput(req.body.username);
    const email = sanitizeInput(req.body.email);
    const password = req.body.password || "";
    const confirmPassword = req.body.confirmPassword || req.body.confirm_password || "";
    const firstName = sanitizeInput(req.body.firstName || req.body.first_name);
    const lastName = sanitizeInput(req.body.lastName || req.body.last_name);
    const avatar = req.file?.filename || "default-avatar.jpg";

    if (!username || !email || !password || !confirmPassword) {
      return res.status(400).json({ message: "All fields are required" });
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return res.status(400).json({ message: "Please enter a valid email address" });
    }
    if (password !== confirmPassword) {
      return res.status(400).json({ message: "Passwords do not match" });
    }
    if (password.length < 6) {
      return res.status(400).json({ message: "Password must be at least 6 characters long" });
    }

    const hashedPassword = await bcrypt.hash(password, 10);
    let result;
    try {
      [result] = await pool.execute(
        "INSERT INTO users (username, email, password, first_name, last_name, avatar, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())",
        [username, email, hashedPassword, firstName || null, lastName || null, avatar]
      );
    } catch (insertError) {
      if (insertError && insertError.code === "ER_DUP_ENTRY") {
        return res.status(400).json({ message: "Username or email already exists" });
      }
      throw insertError;
    }

    const [newUserRows] = await pool.execute("SELECT * FROM users WHERE id = ? LIMIT 1", [
      result.insertId,
    ]);
    const user = newUserRows[0];

    const token = createAuthToken(user);
    setAuthCookie(res, token);

    return res.status(201).json({
      message: "Registration successful",
      user: mapUserForResponse(user),
      redirectTo: "/",
    });
  } catch (_error) {
    return res.status(500).json({ message: "Unable to process registration" });
  }
}

async function me(req, res) {
  try {
    const [rows] = await pool.execute("SELECT * FROM users WHERE id = ? LIMIT 1", [req.user.userId]);
    if (!rows.length) {
      return res.status(404).json({ message: "User not found" });
    }

    return res.json({ user: mapUserForResponse(rows[0]) });
  } catch (_error) {
    return res.status(500).json({ message: "Unable to fetch user profile" });
  }
}

function logout(_req, res) {
  res.clearCookie("auth_token");
  return res.json({ message: "Logged out" });
}

module.exports = {
  login,
  register,
  me,
  logout,
};
