const express = require("express");
const {
  esewaSuccessCallback,
  esewaFailureCallback,
} = require("../controllers/paymentController");

const router = express.Router();

router.get("/esewa/success", esewaSuccessCallback);
router.get("/esewa/failure", esewaFailureCallback);

module.exports = router;
