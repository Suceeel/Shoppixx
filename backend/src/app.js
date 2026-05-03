const express = require("express");
const cors = require("cors");
const cookieParser = require("cookie-parser");
const path = require("path");
const helmet = require("helmet");
const { checkDbConnection } = require("./db");
const { ensureCsrfCookie, verifyCsrfToken } = require("./middleware/csrfMiddleware");
const authRoutes = require("./routes/authRoutes");
const productRoutes = require("./routes/productRoutes");
const cartRoutes = require("./routes/cartRoutes");
const wishlistRoutes = require("./routes/wishlistRoutes");
const orderRoutes = require("./routes/orderRoutes");
const paymentRoutes = require("./routes/paymentRoutes");
const adminRoutes = require("./routes/adminRoutes");
const chatbotRoutes = require("./routes/chatbotRoutes");

const app = express();

app.use(
  cors({
    origin: process.env.CLIENT_URL || "http://localhost:5173",
    credentials: true,
  })
);
app.use(
  helmet({
    crossOriginResourcePolicy: false,
  })
);
app.use(express.json());
app.use(cookieParser());
app.use(ensureCsrfCookie);
app.use(verifyCsrfToken);
app.use("/assets", express.static(path.resolve(__dirname, "..", "..", "assets")));
app.use("/uploads", express.static(path.resolve(__dirname, "..", "..", "assets", "uploads")));
app.use("/api/auth", authRoutes);
app.use("/api/products", productRoutes);
app.use("/api/cart", cartRoutes);
app.use("/api/wishlist", wishlistRoutes);
app.use("/api/orders", orderRoutes);
app.use("/api/payments", paymentRoutes);
app.use("/api/admin", adminRoutes);
app.use("/api/chatbot", chatbotRoutes);

app.get("/api/health", async (_req, res) => {
  try {
    await checkDbConnection();
    return res.json({
      status: "ok",
      service: "shoppixx-backend",
      database: "connected",
    });
  } catch (error) {
    return res.status(500).json({
      status: "error",
      service: "shoppixx-backend",
      database: "disconnected",
      message: error.message,
    });
  }
});

app.use((req, res) => {
  return res.status(404).json({ message: "Endpoint not found" });
});

app.use((err, _req, res, _next) => {
  console.error("Unhandled API error:", err);
  return res.status(500).json({ message: "Internal server error" });
});

module.exports = app;
