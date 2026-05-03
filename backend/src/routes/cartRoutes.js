const express = require("express");
const { requireAuth } = require("../middleware/authMiddleware");
const {
  getCart,
  addToCart,
  updateCart,
  removeCartItem,
  getCartCount,
} = require("../controllers/cartController");

const router = express.Router();

router.use(requireAuth);
router.get("/", getCart);
router.get("/count", getCartCount);
router.post("/add", addToCart);
router.patch("/", updateCart);
router.delete("/:productId", removeCartItem);

module.exports = router;
