-- Wishlist table
CREATE TABLE IF NOT EXISTS wishlist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist_item (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Product reviews table
CREATE TABLE IF NOT EXISTS product_reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    review_text TEXT,
    is_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product_review (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Brands table
CREATE TABLE IF NOT EXISTS brands (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    logo VARCHAR(255),
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add brand_id to products table if not exists
ALTER TABLE products ADD COLUMN IF NOT EXISTS brand_id INT;
ALTER TABLE products ADD FOREIGN KEY IF NOT EXISTS (brand_id) REFERENCES brands(id);

-- Chatbot conversations table
CREATE TABLE IF NOT EXISTS chatbot_conversations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    session_id VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    response TEXT NOT NULL,
    message_type ENUM('user', 'bot') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Chatbot FAQ table
CREATE TABLE IF NOT EXISTS chatbot_faq (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    priority INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample brands
INSERT INTO brands (name, description) VALUES 
('Apple', 'Premium smartphones and electronics'),
('Samsung', 'Innovative mobile devices and accessories'),
('Sony', 'Gaming consoles and entertainment systems'),
('Xbox', 'Microsoft gaming products'),
('Generic', 'General electronics and accessories')
ON DUPLICATE KEY UPDATE name = name;

-- Insert sample FAQ data
INSERT INTO chatbot_faq (question, answer, category, priority) VALUES 
('How do I track my order?', 'You can track your order by logging into your account and visiting the "My Orders" section. Click on any order to view its current status and tracking details.', 'Orders', 1),
('What payment methods do you accept?', 'We accept Cash on Delivery (COD) and eSewa digital payments. More payment options are coming soon!', 'Payment', 2),
('How long does delivery take?', 'Standard delivery takes 2-3 business days within Kathmandu Valley and 3-5 days for other areas. Express delivery is available for select locations.', 'Delivery', 3),
('Can I cancel my order?', 'Yes, you can cancel orders that are still in "Pending" or "Processing" status. Go to "My Orders" and click the cancel button.', 'Orders', 4),
('What is your return policy?', 'We offer a 30-day return policy for most products. Items must be in original condition with all packaging intact.', 'Returns', 5),
('Do you offer warranty?', 'Yes, all our products come with manufacturer warranty. Extended warranty options are available for select products.', 'Warranty', 6),
('How can I contact customer support?', 'You can reach us through our contact form, email, or phone. Our support team is available Monday to Friday, 9 AM to 6 PM.', 'Support', 7),
('Are your products genuine?', 'Yes, we only sell 100% genuine products from authorized dealers and manufacturers.', 'Products', 8)
ON DUPLICATE KEY UPDATE question = question; 