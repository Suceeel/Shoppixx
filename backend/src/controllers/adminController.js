const { pool } = require("../db");
const { sanitizeInput } = require("../utils/sanitize");

async function getDashboard(req, res) {
  try {
    const [[userCountRow]] = await pool.execute("SELECT COUNT(*) AS count FROM users WHERE is_admin = 0");
    const [[productCountRow]] = await pool.execute("SELECT COUNT(*) AS count FROM products");
    const [[orderCountRow]] = await pool.execute("SELECT COUNT(*) AS count FROM orders");
    const [[reviewCountRow]] = await pool.execute("SELECT COUNT(*) AS count FROM product_reviews");
    const [[pendingReviewCountRow]] = await pool.execute(
      "SELECT COUNT(*) AS count FROM product_reviews WHERE is_approved = 0"
    );
    const [[wishlistCountRow]] = await pool.execute("SELECT COUNT(*) AS count FROM wishlist");
    const [[faqCountRow]] = await pool.execute("SELECT COUNT(*) AS count FROM chatbot_faq WHERE is_active = 1");

    const [recentOrders] = await pool.execute(
      `
      SELECT o.*, u.first_name, u.last_name, COUNT(oi.id) AS item_count
      FROM orders o
      JOIN users u ON o.user_id = u.id
      LEFT JOIN order_items oi ON o.id = oi.order_id
      GROUP BY o.id
      ORDER BY o.created_at DESC
      LIMIT 5
      `
    );

    const [recentReviews] = await pool.execute(
      `
      SELECT r.*, u.first_name, u.last_name, p.name AS product_name
      FROM product_reviews r
      JOIN users u ON r.user_id = u.id
      JOIN products p ON r.product_id = p.id
      ORDER BY r.created_at DESC
      LIMIT 5
      `
    );

    return res.json({
      counts: {
        users: Number(userCountRow.count || 0),
        products: Number(productCountRow.count || 0),
        orders: Number(orderCountRow.count || 0),
        reviews: Number(reviewCountRow.count || 0),
        pendingReviews: Number(pendingReviewCountRow.count || 0),
        wishlistItems: Number(wishlistCountRow.count || 0),
        activeFaqs: Number(faqCountRow.count || 0),
      },
      recentOrders,
      recentReviews,
    });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function listUsers(_req, res) {
  try {
    const [users] = await pool.execute(
      `
      SELECT id, username, email, first_name, last_name, avatar, is_admin, role, created_at
      FROM users
      ORDER BY created_at DESC
      `
    );
    return res.json({ users });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function toggleUserAdmin(req, res) {
  try {
    const userId = Number(req.params.id);
    const [rows] = await pool.execute("SELECT is_admin FROM users WHERE id = ? LIMIT 1", [userId]);
    if (!rows.length) {
      return res.status(404).json({ message: "User not found" });
    }
    const nextAdmin = Number(rows[0].is_admin) ? 0 : 1;
    await pool.execute("UPDATE users SET is_admin = ? WHERE id = ?", [nextAdmin, userId]);
    return res.json({ message: "User admin status updated", is_admin: nextAdmin });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function deleteUser(req, res) {
  try {
    const userId = Number(req.params.id);
    await pool.execute("DELETE FROM users WHERE id = ?", [userId]);
    return res.json({ message: "User deleted successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function listAdminOrders(_req, res) {
  try {
    const [orders] = await pool.execute(
      `
      SELECT o.*, u.username, u.email
      FROM orders o
      JOIN users u ON o.user_id = u.id
      ORDER BY o.created_at DESC
      `
    );
    return res.json({ orders });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function updateOrderStatus(req, res) {
  try {
    const orderId = Number(req.params.id);
    const status = sanitizeInput(req.body.status);
    const allowed = ["Pending", "Processing", "Shipped", "Delivered", "Cancelled"];
    if (!allowed.includes(status)) {
      return res.status(400).json({ message: "Invalid order status" });
    }

    const [rows] = await pool.execute("SELECT order_status FROM orders WHERE id = ? LIMIT 1", [orderId]);
    if (!rows.length) {
      return res.status(404).json({ message: "Order not found" });
    }
    const current = rows[0].order_status;
    const transitionMap = {
      Pending: new Set(["Processing", "Cancelled"]),
      Processing: new Set(["Shipped", "Cancelled"]),
      Shipped: new Set(["Delivered"]),
      Delivered: new Set([]),
      Cancelled: new Set([]),
    };
    if (current === status) {
      return res.json({ message: "Order status unchanged" });
    }
    if (!transitionMap[current] || !transitionMap[current].has(status)) {
      return res.status(400).json({ message: `Invalid status transition from ${current} to ${status}` });
    }

    await pool.execute("UPDATE orders SET order_status = ? WHERE id = ?", [status, orderId]);
    return res.json({ message: "Order status updated successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getAdminOrderDetails(req, res) {
  try {
    const orderId = Number(req.params.id);
    const [orderRows] = await pool.execute(
      `
      SELECT o.*, u.username, u.email, u.first_name, u.last_name
      FROM orders o
      JOIN users u ON o.user_id = u.id
      WHERE o.id = ?
      LIMIT 1
      `,
      [orderId]
    );
    if (!orderRows.length) {
      return res.status(404).json({ message: "Order not found" });
    }
    const [items] = await pool.execute(
      `
      SELECT oi.*, p.name, p.image
      FROM order_items oi
      JOIN products p ON oi.product_id = p.id
      WHERE oi.order_id = ?
      `,
      [orderId]
    );
    return res.json({ order: orderRows[0], items });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function listProducts(_req, res) {
  try {
    const [products] = await pool.execute("SELECT * FROM products ORDER BY created_at DESC");
    return res.json({ products });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function upsertProduct(req, res) {
  try {
    const productId = Number(req.body.product_id || 0);
    const name = sanitizeInput(req.body.name);
    const description = sanitizeInput(req.body.description);
    const price = Number(req.body.price);
    const category = sanitizeInput(req.body.category);
    const stock = Number(req.body.stock);

    if (!name || price <= 0 || stock < 0) {
      return res.status(400).json({ message: "Invalid product data" });
    }

    const image = req.file?.filename || req.body.current_image || "default-product.jpg";
    if (productId > 0) {
      await pool.execute(
        "UPDATE products SET name = ?, description = ?, price = ?, category = ?, image = ?, stock = ? WHERE id = ?",
        [name, description, price, category, image, stock, productId]
      );
      return res.json({ message: "Product updated successfully" });
    }

    await pool.execute(
      "INSERT INTO products (name, description, price, category, image, stock) VALUES (?, ?, ?, ?, ?, ?)",
      [name, description, price, category, image, stock]
    );
    return res.status(201).json({ message: "Product added successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function deleteProduct(req, res) {
  const connection = await pool.getConnection();
  try {
    const productId = Number(req.params.id);
    await connection.beginTransaction();
    await connection.execute("DELETE FROM cart WHERE product_id = ?", [productId]);
    await connection.execute("DELETE FROM order_items WHERE product_id = ?", [productId]);
    await connection.execute("DELETE FROM products WHERE id = ?", [productId]);
    await connection.commit();
    return res.json({ message: "Product deleted successfully" });
  } catch (error) {
    await connection.rollback();
    return res.status(500).json({ message: error.message });
  } finally {
    connection.release();
  }
}

async function listReviews(req, res) {
  try {
    const status = String(req.query.status || "all");
    const page = Math.max(1, Number(req.query.page || 1));
    const limit = Math.max(1, Math.min(100, Number(req.query.limit || 20)));
    const offset = (page - 1) * limit;

    let whereClause = "";
    if (status === "pending") {
      whereClause = "WHERE r.is_approved = 0";
    } else if (status === "approved") {
      whereClause = "WHERE r.is_approved = 1";
    }

    const [reviews] = await pool.execute(
      `
      SELECT r.*, u.first_name, u.last_name, u.email, p.name AS product_name, p.image AS product_image
      FROM product_reviews r
      JOIN users u ON r.user_id = u.id
      JOIN products p ON r.product_id = p.id
      ${whereClause}
      ORDER BY r.created_at DESC
      LIMIT ? OFFSET ?
      `,
      [limit, offset]
    );

    const [countRows] = await pool.execute(
      `SELECT COUNT(*) AS total FROM product_reviews r ${whereClause}`
    );
    return res.json({
      reviews,
      total: Number(countRows[0].total || 0),
      page,
      limit,
    });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function approveReview(req, res) {
  try {
    const reviewId = Number(req.params.id);
    await pool.execute("UPDATE product_reviews SET is_approved = 1 WHERE id = ?", [reviewId]);
    return res.json({ message: "Review approved successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function deleteReview(req, res) {
  try {
    const reviewId = Number(req.params.id);
    await pool.execute("DELETE FROM product_reviews WHERE id = ?", [reviewId]);
    return res.json({ message: "Review deleted successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function listFaqs(_req, res) {
  try {
    const [faqs] = await pool.execute("SELECT * FROM chatbot_faq ORDER BY category, priority DESC, id");
    const [categories] = await pool.execute(
      "SELECT DISTINCT category FROM chatbot_faq WHERE category IS NOT NULL AND category != '' ORDER BY category"
    );
    return res.json({ faqs, categories: categories.map((c) => c.category) });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function addFaq(req, res) {
  try {
    const question = sanitizeInput(req.body.question);
    const answer = sanitizeInput(req.body.answer);
    const category = sanitizeInput(req.body.category);
    const priority = Number(req.body.priority || 0);
    if (!question || !answer) {
      return res.status(400).json({ message: "Question and answer are required" });
    }
    await pool.execute(
      "INSERT INTO chatbot_faq (question, answer, category, priority) VALUES (?, ?, ?, ?)",
      [question, answer, category, priority]
    );
    return res.status(201).json({ message: "FAQ entry added successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function updateFaq(req, res) {
  try {
    const id = Number(req.params.id);
    const question = sanitizeInput(req.body.question);
    const answer = sanitizeInput(req.body.answer);
    const category = sanitizeInput(req.body.category);
    const priority = Number(req.body.priority || 0);
    const isActive = Number(req.body.is_active) === 1 ? 1 : 0;
    if (!question || !answer) {
      return res.status(400).json({ message: "Question and answer are required" });
    }
    await pool.execute(
      "UPDATE chatbot_faq SET question = ?, answer = ?, category = ?, priority = ?, is_active = ? WHERE id = ?",
      [question, answer, category, priority, isActive, id]
    );
    return res.json({ message: "FAQ entry updated successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function deleteFaq(req, res) {
  try {
    const id = Number(req.params.id);
    await pool.execute("DELETE FROM chatbot_faq WHERE id = ?", [id]);
    return res.json({ message: "FAQ entry deleted successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getSalesReport(req, res) {
  try {
    const fromDate = sanitizeInput(req.query.from || "");
    const toDate = sanitizeInput(req.query.to || "");
    let where = "";
    const params = [];
    if (fromDate && toDate) {
      where = "WHERE DATE(o.created_at) BETWEEN ? AND ?";
      params.push(fromDate, toDate);
    }
    const [rows] = await pool.execute(
      `
      SELECT o.id, o.created_at, o.total, o.order_status, u.username, u.email
      FROM orders o
      JOIN users u ON o.user_id = u.id
      ${where}
      ORDER BY o.created_at DESC
      `,
      params
    );
    return res.json({ sales: rows });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getInventoryReport(_req, res) {
  try {
    const [rows] = await pool.execute(
      "SELECT id, name, category, stock FROM products ORDER BY created_at DESC"
    );
    return res.json({ inventory: rows });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getCategories(_req, res) {
  try {
    const [rows] = await pool.execute(
      "SELECT category, COUNT(*) AS product_count FROM products GROUP BY category ORDER BY category"
    );
    return res.json({ categories: rows });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

module.exports = {
  getDashboard,
  listUsers,
  toggleUserAdmin,
  deleteUser,
  listAdminOrders,
  updateOrderStatus,
  getAdminOrderDetails,
  listProducts,
  upsertProduct,
  deleteProduct,
  listReviews,
  approveReview,
  deleteReview,
  listFaqs,
  addFaq,
  updateFaq,
  deleteFaq,
  getSalesReport,
  getInventoryReport,
  getCategories,
};
