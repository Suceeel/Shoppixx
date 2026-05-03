const express = require("express");
const { requireAuth } = require("../middleware/authMiddleware");
const {
  getWishlist,
  getWishlistCount,
  addWishlist,
  removeWishlist,
  toggleWishlist,
} = require("../controllers/wishlistController");

const router = express.Router();

router.use(requireAuth);
router.get("/", getWishlist);
router.get("/count", getWishlistCount);
router.post("/", addWishlist);
router.post("/toggle", toggleWishlist);
router.delete("/:productId", removeWishlist);

module.exports = router;
