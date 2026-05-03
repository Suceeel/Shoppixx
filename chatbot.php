<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'send_message':
            $message = sanitizeInput($_POST['message']);
            $sessionId = $_POST['session_id'] ?? uniqid();
            $userId = isLoggedIn() ? $_SESSION['user_id'] : null;
            
            if (empty($message)) {
                echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
                exit;
            }
            
            $response = getChatbotResponse($message);
            saveChatbotConversation($userId, $sessionId, $message, $response['answer']);
            
            echo json_encode([
                'success' => true,
                'response' => $response['answer'],
                'confidence' => $response['confidence'],
                'session_id' => $sessionId
            ]);
            exit;
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }
}

// Get FAQ categories for quick responses
$faqCategories = $db->query("
    SELECT DISTINCT category, COUNT(*) as count 
    FROM chatbot_faq 
    WHERE is_active = 1 
    GROUP BY category 
    ORDER BY category
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Support Chat | <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .chat-container {
            height: 70vh;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            background: #f8f9fa;
        }
        .chat-messages {
            height: calc(100% - 120px);
            overflow-y: auto;
            padding: 1rem;
        }
        .message {
            margin-bottom: 1rem;
            display: flex;
        }
        .message.user {
            justify-content: flex-end;
        }
        .message.bot {
            justify-content: flex-start;
        }
        .message-content {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 15px;
            word-wrap: break-word;
        }
        .message.user .message-content {
            background: #007bff;
            color: white;
        }
        .message.bot .message-content {
            background: white;
            border: 1px solid #dee2e6;
        }
        .chat-input {
            border-top: 1px solid #dee2e6;
            padding: 1rem;
            background: white;
        }
        .quick-replies {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .quick-reply {
            background: #e9ecef;
            border: none;
            border-radius: 20px;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .quick-reply:hover {
            background: #007bff;
            color: white;
        }
        .typing-indicator {
            display: none;
            padding: 0.75rem 1rem;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 15px;
            max-width: 70%;
        }
        .typing-dots {
            display: flex;
            gap: 0.25rem;
        }
        .typing-dot {
            width: 8px;
            height: 8px;
            background: #6c757d;
            border-radius: 50%;
            animation: typing 1.4s infinite ease-in-out;
        }
        .typing-dot:nth-child(1) { animation-delay: -0.32s; }
        .typing-dot:nth-child(2) { animation-delay: -0.16s; }
        @keyframes typing {
            0%, 80%, 100% { transform: scale(0); }
            40% { transform: scale(1); }
        }
        .chat-header {
            background: #007bff;
            color: white;
            padding: 1rem;
            border-radius: 10px 10px 0 0;
        }
        .confidence-indicator {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="mb-0">
                            <i class="fas fa-robot me-2"></i>Customer Support Chat
                        </h3>
                        <p class="text-muted mb-0">Ask me anything about our products, orders, or policies</p>
                    </div>
                    <div class="card-body p-0">
                        <div class="chat-container">
                            <div class="chat-header">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="fas fa-robot fa-2x"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0">Shoppixx Assistant</h6>
                                        <small>Online • Ready to help</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="chat-messages" id="chatMessages">
                                <!-- Welcome message -->
                                <div class="message bot">
                                    <div class="message-content">
                                        <p class="mb-2">Hello! 👋 I'm your Shoppixx assistant. How can I help you today?</p>
                                        <div class="quick-replies">
                                            <?php foreach ($faqCategories as $category): ?>
                                                <button class="quick-reply" onclick="sendQuickReply('<?php echo htmlspecialchars($category['category']); ?>')">
                                                    <?php echo htmlspecialchars($category['category']); ?>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="typing-indicator" id="typingIndicator">
                                <div class="typing-dots">
                                    <div class="typing-dot"></div>
                                    <div class="typing-dot"></div>
                                    <div class="typing-dot"></div>
                                </div>
                            </div>
                            
                            <div class="chat-input">
                                <form id="chatForm" class="d-flex gap-2">
                                    <input type="text" 
                                           class="form-control" 
                                           id="messageInput" 
                                           placeholder="Type your message here..."
                                           autocomplete="off">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- FAQ Section -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Frequently Asked Questions</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($faqCategories as $category): ?>
                            <div class="mb-4">
                                <h6><?php echo htmlspecialchars($category['category']); ?></h6>
                                <?php 
                                $faqs = $db->prepare("
                                    SELECT question, answer 
                                    FROM chatbot_faq 
                                    WHERE category = ? AND is_active = 1 
                                    ORDER BY priority DESC
                                ");
                                $faqs->bind_param("s", $category['category']);
                                $faqs->execute();
                                $categoryFaqs = $faqs->get_result()->fetch_all(MYSQLI_ASSOC);
                                ?>
                                <div class="accordion" id="accordion<?php echo str_replace(' ', '', $category['category']); ?>">
                                    <?php foreach ($categoryFaqs as $index => $faq): ?>
                                        <div class="accordion-item">
                                            <h2 class="accordion-header">
                                                <button class="accordion-button collapsed" type="button" 
                                                        data-bs-toggle="collapse" 
                                                        data-bs-target="#collapse<?php echo str_replace(' ', '', $category['category']) . $index; ?>">
                                                    <?php echo htmlspecialchars($faq['question']); ?>
                                                </button>
                                            </h2>
                                            <div id="collapse<?php echo str_replace(' ', '', $category['category']) . $index; ?>" 
                                                 class="accordion-collapse collapse">
                                                <div class="accordion-body">
                                                    <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let sessionId = '<?php echo uniqid(); ?>';
        
        // Chat form submission
        document.getElementById('chatForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const input = document.getElementById('messageInput');
            const message = input.value.trim();
            
            if (message) {
                sendMessage(message);
                input.value = '';
            }
        });
        
        // Send message function
        function sendMessage(message) {
            // Add user message to chat
            addMessage(message, 'user');
            
            // Show typing indicator
            showTypingIndicator();
            
            // Send to server
            fetch('chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=send_message&message=${encodeURIComponent(message)}&session_id=${sessionId}`
            })
            .then(response => response.json())
            .then(data => {
                hideTypingIndicator();
                
                if (data.success) {
                    addMessage(data.response, 'bot', data.confidence);
                    sessionId = data.session_id;
                } else {
                    addMessage('Sorry, I encountered an error. Please try again.', 'bot');
                }
            })
            .catch(error => {
                hideTypingIndicator();
                addMessage('Sorry, I encountered an error. Please try again.', 'bot');
                console.error('Error:', error);
            });
        }
        
        // Quick reply function
        function sendQuickReply(category) {
            sendMessage(`Tell me about ${category.toLowerCase()}`);
        }
        
        // Add message to chat
        function addMessage(content, sender, confidence = null) {
            const chatMessages = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}`;
            
            let messageContent = `<div class="message-content">${content}`;
            if (confidence !== null && sender === 'bot') {
                messageContent += `<div class="confidence-indicator">Confidence: ${Math.round(confidence * 100)}%</div>`;
            }
            messageContent += '</div>';
            
            messageDiv.innerHTML = messageContent;
            chatMessages.appendChild(messageDiv);
            
            // Scroll to bottom
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        // Show typing indicator
        function showTypingIndicator() {
            const indicator = document.getElementById('typingIndicator');
            indicator.style.display = 'block';
            document.getElementById('chatMessages').scrollTop = document.getElementById('chatMessages').scrollHeight;
        }
        
        // Hide typing indicator
        function hideTypingIndicator() {
            document.getElementById('typingIndicator').style.display = 'none';
        }
        
        // Auto-focus on input
        document.getElementById('messageInput').focus();
    </script>
</body>
</html> 