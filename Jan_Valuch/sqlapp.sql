-- Create and select the database
CREATE DATABASE IF NOT EXISTS techshop_db;
USE techshop_db;

-- 1. Users / Customers table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    address VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Products table (matches your catalog.html items)
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 10,
    image_url VARCHAR(255)
);

-- 3. Shopping Cart / Bin table (matches your cart.html)
CREATE TABLE cart_items (
    cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- 4. Orders table (matches your payment.html checkout)
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('Pending', 'Paid', 'Failed') DEFAULT 'Paid',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- 5. Order Items table (stores the specific products bought in each order)
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price_at_purchase DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE RESTRICT
);

-- ==========================================
-- Sample Data (Pre-populates your catalog)
-- ==========================================

INSERT INTO products (name, description, price, stock, image_url) VALUES
('Wireless Headphones', 'Over-ear wireless Bluetooth headphones with noise isolation.', 49.99, 25, 'https://via.placeholder.com/300x200?text=Headphones'),
('Mechanical Keyboard', 'Compact tactile mechanical keyboard with backlight.', 65.00, 15, 'https://via.placeholder.com/300x200?text=Keyboard'),
('Ergonomic Mouse', 'Wireless ergonomic mouse for comfortable all-day study.', 24.50, 40, 'https://via.placeholder.com/300x200?text=Mouse'),
('HD 1080p Webcam', 'Full HD USB webcam with built-in microphone.', 39.00, 20, 'https://via.placeholder.com/300x200?text=Webcam'),
('USB-C Multiport Hub', '4-in-1 USB-C adapter with HDMI and USB 3.0 ports.', 19.99, 35, 'https://via.placeholder.com/300x200?text=USB+Hub'),
('LED Desk Lamp', 'Adjustable brightness LED desk lamp with USB charging port.', 29.99, 30, 'https://via.placeholder.com/300x200?text=Desk+Lamp');

-- Sample test user
INSERT INTO users (full_name, email, password_hash, address) VALUES
('Jane Doe', 'jane@example.com', 'hashed_password_here', '123 Main Street, City');