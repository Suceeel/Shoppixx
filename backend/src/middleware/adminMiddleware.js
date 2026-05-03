const { pool } = require("../db");

async function requireAdmin(req, res, next) {
  try {
    const userId = req.user?.userId;
    if (!userId) {
      return res.status(401).json({ message: "Unauthorized" });
    }

    const [rows] = await pool.execute(
      "SELECT is_admin, role FROM users WHERE id = ? LIMIT 1",
      [userId]
    );
    if (!rows.length) {
      return res.status(401).json({ message: "Unauthorized" });
    }

    const user = rows[0];
    if (!Number(user.is_admin) && user.role !== "admin") {
      return res.status(403).json({ message: "Admin access required" });
    }

    return next();
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

module.exports = {
  requireAdmin,
};
