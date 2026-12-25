CREATE DATABASE IF NOT EXISTS mini_crm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mini_crm;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY,
    agency_name VARCHAR(120) DEFAULT 'Rebin Marketing',
    currency VARCHAR(10) DEFAULT '$',
    invoice_note VARCHAR(255) DEFAULT 'Thank you for your business!'
);

CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    city VARCHAR(60) DEFAULT 'Erbil',
    lead_source ENUM('Instagram', 'TikTok', 'Facebook', 'Referral', 'Other') DEFAULT 'Instagram',
    tag ENUM('New', 'VIP', 'Returning') DEFAULT 'New',
    service_title VARCHAR(150) NOT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Pending',
    follow_up_date DATE NULL,
    notes TEXT,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    action VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default settings
INSERT IGNORE INTO settings (id, agency_name, currency, invoice_note)
VALUES (1, 'Rebin Marketing', '$', 'Thank you for your business!');

-- Default admin user: admin / admin123
INSERT IGNORE INTO users (username, password_hash, role)
VALUES ('admin', '$2y$10$wH6H3pM4j6pX0v9M2g4w6uY3u2aG7Q3qK8H6G0W9b6v9M2g4w6uY3', 'admin');

-- Sample clients
INSERT INTO clients (name, phone, city, lead_source, tag, service_title, amount, paid, status, follow_up_date, notes) VALUES
('Ari Mohammed', '07501112233', 'Erbil', 'Instagram', 'VIP', 'Instagram Ad Campaign', 150.00, 150.00, 'Completed', CURDATE(), '3-week targeted campaign'),
('Sara Hassan', '07704445566', 'Sulaymaniyah', 'TikTok', 'New', 'E-Commerce Website Setup', 450.00, 200.00, 'In Progress', CURDATE(), 'Dark theme landing page'),
('Karwan Ali', '07507778899', 'Duhok', 'Facebook', 'Returning', 'TikTok Marketing Package', 120.00, 0.00, 'Pending', NULL, 'Waiting for product videos');
