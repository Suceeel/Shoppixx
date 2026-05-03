const express = require("express");
const {
  listProducts,
  getFilters,
  getProductDetails,
  getHomeCollections,
} = require("../controllers/productController");

const router = express.Router();

router.get("/", listProducts);
router.get("/filters", getFilters);
router.get("/home", getHomeCollections);
router.get("/:id", getProductDetails);

module.exports = router;
