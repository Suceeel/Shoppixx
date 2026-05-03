const { pool } = require("../db");

const BASE_SHIPPING = 200;
const FREE_SHIPPING_THRESHOLD = 5000;

async function getCart(req, res) {
  try {
    const userId = req.user.userId;
    const [rows] = await pool.execute(
      `
      SELECT p.id, p.name, p.price, p.image, p.stock, c.quantity
      FROM cart c
      JOIN products p ON c.product_id = p.id
      WHERE c.user_id = ?
      ORDER BY c.created_at DESC
      `,
      [userId]
    );

    const subtotal = rows.reduce((acc, item) => acc + Number(item.price) * Number(item.quantity), 0);
    const shipping = subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : BASE_SHIPPING;

    return res.json({
      items: rows,
      subtotal,
      shipping,
      total: subtotal + shipping,
      freeShippingThreshold: FREE_SHIPPING_THRESHOLD,
    });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function addToCart(req, res) {
  const userId = req.user.userId;
  const productId = Number(req.body.product_id || req.body.productId);
  const quantity = Number(req.body.quantity || 1);

  if (!productId || quantity <= 0) {
    return res.status(400).json({ message: "Invalid product ID or quantity" });
  }

  const connection = await pool.getConnection();
  try {
    await connection.beginTransaction();

    const [productRows] = await connection.execute(
      "SELECT stock, price FROM products WHERE id = ? FOR UPDATE",
      [productId]
    );
    if (!productRows.length) {
      throw new Error("Product not found");
    }
    const product = productRows[0];
    if (Number(product.stock) < quantity) {
      throw new Error("Insufficient stock");
    }

    const [cartRows] = await connection.execute(
      "SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?",
      [userId, productId]
    );

    if (cartRows.length) {
      const newQuantity = Number(cartRows[0].quantity) + quantity;
      if (newQuantity > Number(product.stock)) {
        throw new Error("Cannot add more items than available in stock");
      }
      await connection.execute(
        "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?",
        [newQuantity, userId, productId]
      );
    } else {
      await connection.execute(
        "INSERT INTO cart (user_id, product_id, quantity, price) VALUES (?, ?, ?, ?)",
        [userId, productId, quantity, Number(product.price)]
      );
    }

    const [countRows] = await connection.execute(
      "SELECT COALESCE(SUM(quantity), 0) AS cart_count FROM cart WHERE user_id = ?",
      [userId]
    );

    await connection.commit();
    return res.json({
      message: "Product added to cart successfully",
      cartCount: Number(countRows[0].cart_count || 0),
    });
  } catch (error) {
    await connection.rollback();
    return res.status(400).json({ message: error.message });
  } finally {
    connection.release();
  }
}

async function updateCart(req, res) {
  const userId = req.user.userId;
  const quantities = req.body.quantities || {};
  const connection = await pool.getConnection();

  try {
    await connection.beginTransaction();
    const productIds = Object.keys(quantities);

    for (const productIdKey of productIds) {
      const productId = Number(productIdKey);
      const quantity = Number(quantities[productIdKey]);

      const [stockRows] = await connection.execute(
        "SELECT stock FROM products WHERE id = ? FOR UPDATE",
        [productId]
      );
      if (!stockRows.length) {
        throw new Error("Product not found");
      }
      const stock = Number(stockRows[0].stock);
      if (quantity > stock) {
        throw new Error("Cannot add more items than available in stock");
      }

      if (quantity <= 0) {
        await connection.execute("DELETE FROM cart WHERE user_id = ? AND product_id = ?", [
          userId,
          productId,
        ]);
      } else {
        await connection.execute(
          "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?",
          [quantity, userId, productId]
        );
      }
    }

    await connection.commit();
    return res.json({ message: "Cart updated successfully" });
  } catch (error) {
    await connection.rollback();
    return res.status(400).json({ message: error.message });
  } finally {
    connection.release();
  }
}

async function removeCartItem(req, res) {
  try {
    const userId = req.user.userId;
    const productId = Number(req.params.productId);
    await pool.execute("DELETE FROM cart WHERE user_id = ? AND product_id = ?", [userId, productId]);
    return res.json({ message: "Item removed from cart" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getCartCount(req, res) {
  try {
    const [rows] = await pool.execute(
      "SELECT COALESCE(SUM(quantity), 0) AS cart_count FROM cart WHERE user_id = ?",
      [req.user.userId]
    );
    return res.json({ cart_count: Number(rows[0].cart_count || 0) });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

module.exports = {
  getCart,
  addToCart,
  updateCart,
  removeCartItem,
  getCartCount,
};
