const express = require("express");
const { requireAuth } = require("../middleware/authMiddleware");
const { requireAdmin } = require("../middleware/adminMiddleware");
const { uploadAvatar } = require("../middleware/uploadMiddleware");
const {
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
} = require("../controllers/adminController");

const router = express.Router();

router.use(requireAuth, requireAdmin);

router.get("/dashboard", getDashboard);

router.get("/users", listUsers);
router.post("/users/:id/toggle-admin", toggleUserAdmin);
router.delete("/users/:id", deleteUser);

router.get("/orders", listAdminOrders);
router.get("/orders/:id", getAdminOrderDetails);
router.post("/orders/:id/status", updateOrderStatus);

router.get("/products", listProducts);
router.post("/products", uploadAvatar.single("image"), upsertProduct);
router.put("/products/:id", uploadAvatar.single("image"), (req, res, next) => {
  req.body.product_id = req.params.id;
  next();
}, upsertProduct);
router.delete("/products/:id", deleteProduct);

router.get("/reviews", listReviews);
router.post("/reviews/:id/approve", approveReview);
router.delete("/reviews/:id", deleteReview);

router.get("/faqs", listFaqs);
router.post("/faqs", addFaq);
router.put("/faqs/:id", updateFaq);
router.delete("/faqs/:id", deleteFaq);

router.get("/reports/sales", getSalesReport);
router.get("/reports/inventory", getInventoryReport);
router.get("/categories", getCategories);

module.exports = router;
