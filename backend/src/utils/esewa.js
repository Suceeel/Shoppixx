const crypto = require("crypto");

function generateEsewaSignature(totalAmount, transactionUuid, productCode, secretKey) {
  const message = `total_amount=${totalAmount},transaction_uuid=${transactionUuid},product_code=${productCode}`;
  return crypto.createHmac("sha256", secretKey).update(message).digest("base64");
}

function verifyEsewaSignature(payload, secretKey) {
  const signedFieldNames = String(payload.signed_field_names || "");
  const signature = String(payload.signature || "");
  if (!signedFieldNames || !signature) {
    return false;
  }

  const keys = signedFieldNames.split(",").map((key) => key.trim()).filter(Boolean);
  if (!keys.length) {
    return false;
  }

  const message = keys.map((key) => `${key}=${payload[key] ?? ""}`).join(",");
  const expected = crypto.createHmac("sha256", secretKey).update(message).digest("base64");
  return expected === signature;
}

function getEsewaConfig() {
  const mode = (process.env.ESEWA_MODE || "test").toLowerCase();
  const isProd = mode === "production";

  return {
    mode,
    merchantId: process.env.ESEWA_MERCHANT_ID || "EPAYTEST",
    secretKey: process.env.ESEWA_SECRET_KEY || "8gBm/:&EnhH.1/q",
    paymentUrl: isProd
      ? "https://epay.esewa.com.np/api/epay/main/v2/form"
      : "https://rc-epay.esewa.com.np/api/epay/main/v2/form",
    statusUrl:
      process.env.ESEWA_STATUS_URL ||
      (isProd
        ? "https://epay.esewa.com.np/api/epay/transaction/status/"
        : "https://rc.esewa.com.np/api/epay/transaction/status/"),
    strictVerify: String(process.env.ESEWA_VERIFY_STRICT || "false").toLowerCase() === "true",
  };
}

module.exports = {
  generateEsewaSignature,
  verifyEsewaSignature,
  getEsewaConfig,
};
