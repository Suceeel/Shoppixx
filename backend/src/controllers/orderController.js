const { pool } = require("../db");
const { sanitizeInput } = require("../utils/sanitize");
const { generateEsewaSignature, getEsewaConfig } = require("../utils/esewa");

const BASE_SHIPPING = 200;
const FREE_SHIPPING_THRESHOLD = 5000;

function computeShipping(subtotal) {
  if (subtotal <= 0) {
    return 0;
  }
  return subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : BASE_SHIPPING;
}

function buildShippingAddress({ ward, tole, area, city }) {
  return `Ward ${ward}, ${tole}, ${area}, ${city}`;
}

function parsePositiveInt(value, fallback = 0) {
  const parsed = Number(value);
  if (!Number.isFinite(parsed) || !Number.isInteger(parsed) || parsed <= 0) {
    return fallback;
  }
  return parsed;
}

async function getCheckoutItems(userId, productId, quantity, db = pool) {
  if (productId) {
    const [rows] = await db.execute(
      "SELECT id, name, price, image, stock FROM products WHERE id = ? LIMIT 1",
      [productId]
    );
    if (!rows.length) {
      throw new Error("Product not found");
    }
    const product = rows[0];
    const requestedQty = parsePositiveInt(quantity, 1);
    const safeQty = Math.max(1, Math.min(requestedQty, Number(product.stock)));
    if (safeQty <= 0) {
      throw new Error("Product is out of stock");
    }
    return [{ ...product, quantity: safeQty }];
  }

  const [rows] = await db.execute(
    `
    SELECT p.id, p.name, p.price, p.image, p.stock, c.quantity
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
    `,
    [userId]
  );
  if (!rows.length) {
    return [];
  }
  for (const item of rows) {
    if (Number(item.quantity) <= 0) {
      throw new Error("Invalid cart quantity detected");
    }
  }
  return rows;
}

function computeTotals(items) {
  const subtotal = items.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);
  const shipping = computeShipping(subtotal);
  return { subtotal, shipping, total: subtotal + shipping };
}

async function getCheckoutSummary(req, res) {
  try {
    const productId = parsePositiveInt(req.query.product_id, 0);
    const quantity = parsePositiveInt(req.query.quantity, 1);
    const items = await getCheckoutItems(req.user.userId, productId, quantity);
    if (!items.length) {
      return res.status(400).json({ message: "No items available for checkout" });
    }
    const totals = computeTotals(items);
    return res.json({
      items,
      ...totals,
      freeShippingThreshold: FREE_SHIPPING_THRESHOLD,
    });
  } catch (error) {
    return res.status(400).json({ message: error.message });
  }
}

async function placeOrder(req, res) {
  const requiredFields = ["phone", "city", "area", "ward", "tole", "delivery_date", "payment_method"];
  for (const field of requiredFields) {
    if (!req.body[field]) {
      return res.status(400).json({ message: `${field} is required.` });
    }
  }

  const productId = Number(req.body.product_id || 0);
  const quantity = parsePositiveInt(req.body.quantity, 1);
  const safeProductId = parsePositiveInt(productId, 0);
  const paymentMethod = sanitizeInput(req.body.payment_method).toLowerCase();
  if (!["cod", "esewa"].includes(paymentMethod)) {
    return res.status(400).json({ message: "Invalid payment method" });
  }

  const connection = await pool.getConnection();
  try {
    await connection.beginTransaction();

    const items = await getCheckoutItems(req.user.userId, safeProductId, quantity, connection);
    if (!items.length) {
      throw new Error("No items available for checkout");
    }

    for (const item of items) {
      const [stockRows] = await connection.execute("SELECT stock FROM products WHERE id = ? FOR UPDATE", [
        item.id,
      ]);
      if (!stockRows.length) {
        throw new Error(`Product not found (${item.id})`);
      }
      if (Number(item.quantity) > Number(stockRows[0].stock)) {
        throw new Error(`Insufficient stock for ${item.name}`);
      }

      const [updateResult] = await connection.execute(
        "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?",
        [Number(item.quantity), item.id, Number(item.quantity)]
      );
      if (updateResult.affectedRows !== 1) {
        throw new Error(`Unable to reserve stock for ${item.name}`);
      }
    }

    const totals = computeTotals(items);
    const shippingAddress = buildShippingAddress({
      ward: sanitizeInput(req.body.ward),
      tole: sanitizeInput(req.body.tole),
      area: sanitizeInput(req.body.area),
      city: sanitizeInput(req.body.city),
    });

    const [orderResult] = await connection.execute(
      `
      INSERT INTO orders (
        user_id, total, shipping_address, phone_number, delivery_date, delivery_instructions,
        payment_method, payment_status, order_status
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
      `,
      [
        req.user.userId,
        totals.total,
        shippingAddress,
        sanitizeInput(req.body.phone),
        req.body.delivery_date,
        sanitizeInput(req.body.instructions || ""),
        paymentMethod,
        paymentMethod === "esewa" ? "Pending" : "Pending",
        "Pending",
      ]
    );

    const orderId = orderResult.insertId;
    for (const item of items) {
      await connection.execute(
        "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)",
        [orderId, item.id, Number(item.quantity), Number(item.price)]
      );
    }

    if (!safeProductId) {
      await connection.execute("DELETE FROM cart WHERE user_id = ?", [req.user.userId]);
    }

    let esewaForm = null;
    if (paymentMethod === "esewa") {
      const esewa = getEsewaConfig();
      const backendBaseUrl = process.env.BACKEND_PUBLIC_URL || "http://localhost:5000";
      const totalAmount = Number(totals.total).toFixed(2);
      const transactionUuid = `ORD-${orderId}-${Date.now()}`;
      const successUrl = `${backendBaseUrl}/api/payments/esewa/success?order_id=${orderId}`;
      const failureUrl = `${backendBaseUrl}/api/payments/esewa/failure?order_id=${orderId}`;
      const signature = generateEsewaSignature(
        totalAmount,
        transactionUuid,
        esewa.merchantId,
        esewa.secretKey
      );

      await connection.execute("UPDATE orders SET payment_ref = ? WHERE id = ?", [
        transactionUuid,
        orderId,
      ]);

      esewaForm = {
        action: esewa.paymentUrl,
        fields: {
          amount: totalAmount,
          tax_amount: "0.00",
          total_amount: totalAmount,
          transaction_uuid: transactionUuid,
          product_code: esewa.merchantId,
          product_service_charge: "0.00",
          product_delivery_charge: "0.00",
          success_url: successUrl,
          failure_url: failureUrl,
          signed_field_names: "total_amount,transaction_uuid,product_code",
          signature,
        },
      };
    }

    await connection.commit();
    return res.status(201).json({
      message: paymentMethod === "cod" ? "Order placed successfully" : "Order created. Continue to eSewa payment.",
      orderId,
      paymentMethod,
      total: totals.total,
      esewaForm,
    });
  } catch (error) {
    await connection.rollback();
    return res.status(400).json({ message: error.message });
  } finally {
    connection.release();
  }
}

async function listOrders(req, res) {
  try {
    const showCancelled = String(req.query.show_cancelled || "0") === "1";
    const [rows] = await pool.execute(
      `
      SELECT
        o.id, o.total, o.order_status, o.payment_method, o.created_at,
        COUNT(oi.id) AS item_count
      FROM orders o
      LEFT JOIN order_items oi ON o.id = oi.order_id
      WHERE o.user_id = ? AND o.order_status ${showCancelled ? "= 'Cancelled'" : "!= 'Cancelled'"}
      GROUP BY o.id, o.total, o.order_status, o.payment_method, o.created_at
      ORDER BY o.created_at DESC
      `,
      [req.user.userId]
    );
    return res.json({ orders: rows });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function getOrderDetails(req, res) {
  try {
    const orderId = Number(req.params.id);
    const [orderRows] = await pool.execute(
      `
      SELECT o.*, u.first_name, u.last_name, u.email
      FROM orders o
      JOIN users u ON o.user_id = u.id
      WHERE o.id = ? AND o.user_id = ?
      LIMIT 1
      `,
      [orderId, req.user.userId]
    );
    if (!orderRows.length) {
      return res.status(404).json({ message: "Order not found" });
    }

    const [itemRows] = await pool.execute(
      `
      SELECT oi.*, p.name AS product_name, p.image AS product_image
      FROM order_items oi
      JOIN products p ON oi.product_id = p.id
      WHERE oi.order_id = ?
      `,
      [orderId]
    );
    return res.json({ order: orderRows[0], items: itemRows });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

async function cancelOrder(req, res) {
  try {
    const orderId = Number(req.params.id);
    let reason = sanitizeInput(req.body.cancel_reason || "");
    if (reason === "Other" && req.body.other_reason) {
      reason = sanitizeInput(req.body.other_reason);
    }

    const [rows] = await pool.execute(
      `
      SELECT order_status, payment_status
      FROM orders
      WHERE id = ? AND user_id = ? AND order_status IN ('Pending', 'Processing')
      `,
      [orderId, req.user.userId]
    );
    if (!rows.length) {
      return res.status(400).json({ message: "Order cannot be cancelled" });
    }
    if (String(rows[0].payment_status || "").toLowerCase() === "paid") {
      return res.status(400).json({ message: "Paid orders cannot be cancelled automatically. Please contact support." });
    }

    await pool.execute(
      `
      UPDATE orders
      SET order_status = 'Cancelled', cancel_reason = ?, cancelled_at = CURRENT_TIMESTAMP
      WHERE id = ? AND user_id = ?
      `,
      [reason, orderId, req.user.userId]
    );

    return res.json({ message: "Order cancelled successfully" });
  } catch (error) {
    return res.status(500).json({ message: error.message });
  }
}

module.exports = {
  getCheckoutSummary,
  placeOrder,
  listOrders,
  getOrderDetails,
  cancelOrder,
};
