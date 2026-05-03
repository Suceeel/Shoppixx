ALTER TABLE orders 
ADD COLUMN payment_status VARCHAR(20) DEFAULT 'Pending' AFTER payment_method,
ADD COLUMN payment_ref VARCHAR(100) AFTER payment_status; 