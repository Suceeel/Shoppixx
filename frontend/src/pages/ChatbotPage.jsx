import { useEffect, useRef, useState } from "react";
import { request } from "../lib/api";

function ChatbotPage() {
  const [messages, setMessages] = useState([
    {
      id: 1,
      sender: "bot",
      content: "Hello! I'm your Shoppixx assistant. How can I help you today?",
    },
  ]);
  const [input, setInput] = useState("");
  const [isTyping, setIsTyping] = useState(false);
  const [quickReplies, setQuickReplies] = useState(["Orders", "Shipping", "Returns", "Payments", "Products"]);
  const nextIdRef = useRef(2);

  useEffect(() => {
    async function loadCategories() {
      try {
        const data = await request("/api/chatbot/categories");
        const categories = Array.isArray(data.categories)
          ? data.categories.map((item) => String(item.category || "").trim()).filter(Boolean)
          : [];
        if (categories.length) {
          setQuickReplies(categories);
        }
      } catch {
        // Keep fallback quick replies
      }
    }
    loadCategories();
  }, []);

  async function sendMessage(value) {
    const message = String(value || "").trim();
    if (!message) return;

    const userMessage = { id: nextIdRef.current++, sender: "user", content: message };
    setMessages((prev) => [...prev, userMessage]);
    setInput("");
    setIsTyping(true);

    try {
      const data = await request("/api/chatbot/message", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ message }),
      });
      const confidenceValue = Number(data.confidence || 0);
      const confidenceLabel = confidenceValue > 0
        ? `\n\n(Confidence: ${Math.round(confidenceValue * 100)}%)`
        : "";
      const botContent = `${data.response || "Thanks for your question."}${confidenceLabel}`;
      setMessages((prev) => [...prev, { id: nextIdRef.current++, sender: "bot", content: botContent }]);
    } catch {
      setMessages((prev) => [
        ...prev,
        {
          id: nextIdRef.current++,
          sender: "bot",
          content: "Sorry, I encountered an error. Please try again.",
        },
      ]);
    } finally {
      setIsTyping(false);
    }
  }

  function onSubmit(event) {
    event.preventDefault();
    sendMessage(input);
  }

  return (
    <div className="container py-5">
      <div className="row justify-content-center">
        <div className="col-lg-8">
          <div className="card">
            <div className="card-header">
              <h3 className="mb-0"><i className="fas fa-robot me-2"></i>Customer Support Chat</h3>
              <p className="text-muted mb-0">Ask me anything about products, orders, or policies</p>
            </div>
            <div className="card-body p-0">
              <div className="chat-container">
                <div className="chat-header">
                  <div className="d-flex align-items-center">
                    <div className="me-3"><i className="fas fa-robot fa-2x"></i></div>
                    <div>
                      <h6 className="mb-0">Shoppixx Assistant</h6>
                      <small>Online - Ready to help</small>
                    </div>
                  </div>
                </div>

                <div className="chat-messages">
                  <div className="quick-replies px-3 pt-3">
                    {quickReplies.map((reply) => (
                      <button key={reply} type="button" className="quick-reply" onClick={() => sendMessage(`Tell me about ${reply.toLowerCase()}`)}>
                        {reply}
                      </button>
                    ))}
                  </div>
                  {messages.map((message) => (
                    <div key={message.id} className={`message ${message.sender}`}>
                      <div className="message-content" style={{ whiteSpace: "pre-line" }}>{message.content}</div>
                    </div>
                  ))}
                  {isTyping ? (
                    <div className="message bot">
                      <div className="typing-indicator" style={{ display: "block" }}>
                        <div className="typing-dots">
                          <div className="typing-dot"></div>
                          <div className="typing-dot"></div>
                          <div className="typing-dot"></div>
                        </div>
                      </div>
                    </div>
                  ) : null}
                </div>

                <div className="chat-input">
                  <form onSubmit={onSubmit} className="d-flex gap-2">
                    <input
                      className="form-control"
                      value={input}
                      onChange={(e) => setInput(e.target.value)}
                      placeholder="Type your message here..."
                    />
                    <button type="submit" className="btn btn-primary">
                      <i className="fas fa-paper-plane"></i>
                    </button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

export default ChatbotPage;
