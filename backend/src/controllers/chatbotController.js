const { pool } = require("../db");
const { sanitizeInput } = require("../utils/sanitize");

function toTokenSet(value) {
  return new Set(
    String(value || "")
      .toLowerCase()
      .replace(/[^a-z0-9\s]/g, " ")
      .split(/\s+/)
      .map((part) => part.trim())
      .filter((part) => part.length >= 3)
  );
}

function scoreFaqMatch(message, faq) {
  const messageText = String(message || "").toLowerCase();
  const question = String(faq.question || "").toLowerCase();
  const category = String(faq.category || "").toLowerCase();

  let score = 0;
  if (messageText.includes(question)) {
    score += 10;
  }
  if (category && messageText.includes(category)) {
    score += 4;
  }

  const messageTokens = toTokenSet(messageText);
  const questionTokens = toTokenSet(question);
  questionTokens.forEach((token) => {
    if (messageTokens.has(token)) {
      score += 1;
    }
  });

  return score;
}

async function listChatbotCategories(_req, res) {
  try {
    const [rows] = await pool.execute(
      `
      SELECT category, COUNT(*) AS count
      FROM chatbot_faq
      WHERE is_active = 1
      GROUP BY category
      ORDER BY category
      `
    );
    return res.json({ categories: rows });
  } catch (error) {
    return res.status(500).json({ message: "Unable to load chatbot categories" });
  }
}

async function sendChatMessage(req, res) {
  try {
    const message = sanitizeInput(req.body.message);
    if (!message) {
      return res.status(400).json({ message: "Message cannot be empty" });
    }

    const [faqs] = await pool.execute(
      `
      SELECT id, question, answer, category, priority
      FROM chatbot_faq
      WHERE is_active = 1
      ORDER BY priority DESC, id DESC
      `
    );

    let best = null;
    let bestScore = -1;
    for (const faq of faqs) {
      const score = scoreFaqMatch(message, faq);
      if (score > bestScore) {
        best = faq;
        bestScore = score;
      }
    }

    if (!best || bestScore <= 0) {
      return res.json({
        response: "I could not find an exact answer right now. Please contact support for detailed help.",
        confidence: 0,
      });
    }

    const confidence = Math.max(0.2, Math.min(0.98, bestScore / 10));
    return res.json({
      response: best.answer,
      confidence,
      matchedCategory: best.category || "",
      matchedQuestion: best.question || "",
    });
  } catch (error) {
    return res.status(500).json({ message: "Unable to process chatbot message" });
  }
}

module.exports = {
  listChatbotCategories,
  sendChatMessage,
};
