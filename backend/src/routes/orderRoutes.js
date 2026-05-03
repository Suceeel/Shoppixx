const express = require("express");
const { requireAuth } = require("../middleware/authMiddleware");
const {
  getCheckoutSummary,
  placeOrder,
  listOrders,
  getOrderDetails,
  cancelOrder,
} = require("../controllers/orderController");

const router = express.Router();

router.use(requireAuth);
router.get("/checkout-summary", getCheckoutSummary);
router.post("/checkout", placeOrder);
router.get("/", listOrders);
router.get("/:id", getOrderDetails);
router.post("/:id/cancel", cancelOrder);

module.exports = router;
