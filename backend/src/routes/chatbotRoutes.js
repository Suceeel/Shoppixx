const express = require("express");
const { listChatbotCategories, sendChatMessage } = require("../controllers/chatbotController");

const router = express.Router();

router.get("/categories", listChatbotCategories);
router.post("/message", sendChatMessage);

module.exports = router;
