CREATE DATABASE IF NOT EXISTS mini_crm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mini_crm;

CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    city VARCHAR(60) DEFAULT 'Erbil',
    service_title VARCHAR(150) NOT NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending', 'In Progress', 'Completed', 'Cancelled') DEFAULT 'Pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data
INSERT INTO clients (name, phone, city, service_title, amount, paid, status, notes) VALUES
('Ari Mohammed', '0750 111 2233', 'Erbil', 'Instagram Ad Campaign', 150.00, 150.00, 'Completed', '3-week boosted campaign'),
('Sara Hassan', '0770 444 5566', 'Sulaymaniyah', 'E-Commerce Website Setup', 450.00, 200.00, 'In Progress', 'Dark theme landing page'),
('Karwan Ali', '0750 777 8899', 'Duhok', 'TikTok Marketing Package', 120.00, 0.00, 'Pending', 'Waiting for product videos');
