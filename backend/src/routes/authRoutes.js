const express = require("express");
const rateLimit = require("express-rate-limit");
const { login, register, me, logout } = require("../controllers/authController");
const { requireAuth } = require("../middleware/authMiddleware");
const { uploadAvatar } = require("../middleware/uploadMiddleware");

const router = express.Router();
const authWriteLimiter = rateLimit({
  windowMs: 10 * 60 * 1000,
  max: 30,
  standardHeaders: true,
  legacyHeaders: false,
  message: { message: "Too many authentication requests. Please try again later." },
});

router.post("/login", authWriteLimiter, login);
router.post("/register", authWriteLimiter, uploadAvatar.single("avatar"), register);
router.get("/me", requireAuth, me);
router.post("/logout", authWriteLimiter, logout);

module.exports = router;
