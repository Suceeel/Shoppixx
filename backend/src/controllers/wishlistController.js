const { pool } = require("../db");

async function getWishlist(req, res) {
  try {
    const [rows] = await pool.execute(
      `
      SELECT p.*, b.name AS brand_name, w.created_at AS added_date
      FROM wishlist w
      JOIN products p ON w.product_id = p.id
      LEFT JOIN brands b ON p.brand_id = b.id
      WHERE w.user_id = ?
      ORDER BY w.created_at DESC
      `,
      [req.user.userId]
    );
    return res.json({ items: rows });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getWishlistCount(req, res) {
  try {
    const [rows] = await pool.execute("SELECT COUNT(*) AS count FROM wishlist WHERE user_id = ?", [
      req.user.userId,
    ]);
    return res.json({ count: Number(rows[0].count || 0) });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function addWishlist(req, res) {
  try {
    const productId = Number(req.body.product_id || req.body.productId);
    if (!productId) {
      return res.status(400).json({ message: "Invalid product ID" });
    }
    await pool.execute("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)", [
      req.user.userId,
      productId,
    ]);
    return res.json({ message: "Product added to wishlist", in_wishlist: true });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function removeWishlist(req, res) {
  try {
    const productId = Number(req.params.productId);
    await pool.execute("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?", [
      req.user.userId,
      productId,
    ]);
    return res.json({ message: "Product removed from wishlist", in_wishlist: false });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function toggleWishlist(req, res) {
  try {
    const productId = Number(req.body.product_id || req.body.productId);
    if (!productId) {
      return res.status(400).json({ message: "Invalid product ID" });
    }

    const [rows] = await pool.execute(
      "SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1",
      [req.user.userId, productId]
    );

    if (rows.length) {
      await pool.execute("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?", [
        req.user.userId,
        productId,
      ]);
      return res.json({ message: "Product removed from wishlist", in_wishlist: false });
    }

    await pool.execute("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)", [
      req.user.userId,
      productId,
    ]);
    return res.json({ message: "Product added to wishlist", in_wishlist: true });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

module.exports = {
  getWishlist,
  getWishlistCount,
  addWishlist,
  removeWishlist,
  toggleWishlist,
};
