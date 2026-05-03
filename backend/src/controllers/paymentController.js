const { pool } = require("../db");
const { getEsewaConfig, verifyEsewaSignature } = require("../utils/esewa");

function buildClientRedirect(path) {
  const clientUrl = process.env.CLIENT_URL || "http://localhost:5173";
  return `${clientUrl}${path}`;
}

async function ensurePaymentEventTable() {
  await pool.execute(`
    CREATE TABLE IF NOT EXISTS payment_callback_events (
      id INT PRIMARY KEY AUTO_INCREMENT,
      provider VARCHAR(50) NOT NULL,
      event_key VARCHAR(255) NOT NULL,
      order_id INT NOT NULL,
      status VARCHAR(50) NOT NULL,
      payload_json LONGTEXT,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_payment_event (provider, event_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
  `);
}

async function recordPaymentEvent(provider, eventKey, orderId, status, payload) {
  await ensurePaymentEventTable();
  const [result] = await pool.execute(
    `
    INSERT INTO payment_callback_events (provider, event_key, order_id, status, payload_json)
    VALUES (?, ?, ?, ?, ?)
    `,
    [provider, eventKey, orderId, status, JSON.stringify(payload || {})]
  );
  return result.affectedRows === 1;
}

async function verifyEsewaWithStatusApi(config, payload) {
  const transactionUuid = String(payload.transaction_uuid || "");
  const totalAmount = String(payload.total_amount || "");
  const productCode = String(payload.product_code || config.merchantId);
  if (!transactionUuid || !totalAmount || !productCode) {
    return false;
  }

  const verifyUrl = new URL(config.statusUrl);
  verifyUrl.searchParams.set("product_code", productCode);
  verifyUrl.searchParams.set("total_amount", totalAmount);
  verifyUrl.searchParams.set("transaction_uuid", transactionUuid);

  const response = await fetch(verifyUrl.toString(), { method: "GET" });
  if (!response.ok) {
    return false;
  }
  const data = await response.json();
  const status = String(data.status || data.transaction_status || "").toUpperCase();
  return status === "COMPLETE";
}

async function esewaSuccessCallback(req, res) {
  try {
    const orderId = Number(req.query.order_id || 0);
    const encodedData = String(req.query.data || "");
    if (!orderId || !encodedData) {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }

    let payload;
    try {
      payload = JSON.parse(Buffer.from(encodedData, "base64").toString("utf8"));
    } catch (_error) {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }

    const esewa = getEsewaConfig();
    const isSignatureValid = verifyEsewaSignature(payload, esewa.secretKey);
    if (!isSignatureValid) {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }

    const transactionUuid = String(payload.transaction_uuid || "");
    const transactionCode = String(payload.transaction_code || "");
    const status = String(payload.status || "").toUpperCase();
    const totalAmount = Number(payload.total_amount || 0).toFixed(2);
    if (!transactionUuid || !transactionCode || status !== "COMPLETE") {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }

    if (esewa.strictVerify) {
      const isVerified = await verifyEsewaWithStatusApi(esewa, payload);
      if (!isVerified) {
        return res.redirect(buildClientRedirect("/orders?payment=failed"));
      }
    }

    const [rows] = await pool.execute(
      "SELECT id, total, payment_method, payment_ref, payment_status, order_status FROM orders WHERE id = ? LIMIT 1",
      [orderId]
    );
    if (!rows.length) {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }
    const order = rows[0];
    if (String(order.payment_method).toLowerCase() !== "esewa") {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }
    if (order.payment_ref !== transactionUuid) {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }
    if (Number(order.total).toFixed(2) !== totalAmount) {
      return res.redirect(buildClientRedirect("/orders?payment=failed"));
    }
    if (String(order.payment_status).toLowerCase() === "paid") {
      return res.redirect(buildClientRedirect(`/orders/${orderId}?placed=1&payment=success`));
    }

    const inserted = await recordPaymentEvent(
      "esewa",
      transactionCode,
      orderId,
      "COMPLETE",
      payload
    );
    if (!inserted) {
      return res.redirect(buildClientRedirect(`/orders/${orderId}?placed=1&payment=success`));
    }

    await pool.execute(
      `
      UPDATE orders
      SET payment_status = 'Paid',
          order_status = CASE
            WHEN order_status IN ('Pending', 'Processing', 'Shipped', 'Delivered') THEN order_status
            ELSE order_status
          END
      WHERE id = ? AND payment_status != 'Paid'
      `,
      [orderId]
    );

    return res.redirect(buildClientRedirect(`/orders/${orderId}?placed=1&payment=success`));
  } catch (_error) {
    return res.redirect(buildClientRedirect("/orders?payment=failed"));
  }
}

async function esewaFailureCallback(req, res) {
  try {
    const orderId = Number(req.query.order_id || 0);
    let transactionUuid = String(req.query.transaction_uuid || "");
    const encodedData = String(req.query.data || "");
    let isSignatureValid = false;
    if (!transactionUuid && encodedData) {
      try {
        const payload = JSON.parse(Buffer.from(encodedData, "base64").toString("utf8"));
        transactionUuid = String(payload.transaction_uuid || "");
        const esewa = getEsewaConfig();
        isSignatureValid = verifyEsewaSignature(payload, esewa.secretKey);
      } catch (_error) {
        transactionUuid = "";
        isSignatureValid = false;
      }
    }
    if (orderId && transactionUuid && isSignatureValid) {
      const eventKey = `FAIL-${orderId}-${transactionUuid}`;
      const inserted = await recordPaymentEvent(
        "esewa",
        eventKey,
        orderId,
        "FAILED",
        encodedData ? { data: encodedData } : {}
      );
      if (!inserted) {
        return res.redirect(buildClientRedirect("/orders?payment=failed"));
      }

      await pool.execute(
        `
        UPDATE orders
        SET payment_status = 'Failed',
            order_status = CASE WHEN order_status IN ('Pending', 'Processing') THEN 'Cancelled' ELSE order_status END,
            cancel_reason = CASE WHEN order_status IN ('Pending', 'Processing') THEN 'Payment failed' ELSE cancel_reason END,
            cancelled_at = CASE WHEN order_status IN ('Pending', 'Processing') THEN CURRENT_TIMESTAMP ELSE cancelled_at END
        WHERE id = ? AND payment_method = 'esewa' AND payment_ref = ? AND payment_status != 'Paid'
        `,
        [orderId, transactionUuid]
      );
    }
  } catch (_error) {
    // Ignore callback update errors and redirect user.
  }

  return res.redirect(buildClientRedirect("/orders?payment=failed"));
}

module.exports = {
  esewaSuccessCallback,
  esewaFailureCallback,
};
