-- ============================================================
-- GLOWELLE ADMIN — Additional Tables
-- Run this AFTER the main database.sql
-- OR just run setup_admin.php which handles it automatically
-- ============================================================
USE beauty_spot;

-- Admin users table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Reviews / testimonials table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    customer_name VARCHAR(150),
    product_id INT DEFAULT NULL,
    product_name VARCHAR(200),
    rating TINYINT NOT NULL DEFAULT 5,
    message TEXT,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- About us content table
CREATE TABLE IF NOT EXISTS about_us (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200),
    content LONGTEXT,
    image VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Default admin account (password: Admin@123)
INSERT IGNORE INTO admin_users (name, email, password_hash) VALUES (
    'Admin',
    'admin@glowelle.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);
-- NOTE: The hash above is a placeholder. Run setup_admin.php to create
-- a proper account with the correct password hash.

-- Sample reviews
INSERT IGNORE INTO reviews (customer_name, product_name, rating, message, status) VALUES
('Sana Ahmed', 'Rose Glow Hydrating Serum', 5, 'Absolutely magical! My skin has never looked better. I''m on my third bottle!', 'approved'),
('Maria Khan', 'Argan Oil Hair Mask', 5, 'Transformed my hair completely. Highly recommend to everyone!', 'approved'),
('Fatima Raza', 'Lavender Body Butter', 4, 'Lovely scent and very moisturising. Will definitely buy again.', 'approved'),
('Ayesha Tariq', 'Pearl Brightening Face Cream', 5, 'Noticed a real difference in 2 weeks. Absolutely love it!', 'pending');

-- Default about us content
INSERT IGNORE INTO about_us (title, content) VALUES (
    'About Glowelle Beauty',
    '<h2>Our Story</h2>
<p>Glowelle Beauty was born from a deep love of authentic, luxurious beauty. Founded in the heart of Lahore, we set out to create a sanctuary — a place where every woman could discover her most radiant self.</p>
<p>From our curated collection of cruelty-free products to our indulgent spa treatments performed by certified therapists, everything we do is guided by one belief: <em>you deserve to glow.</em></p>
<h2>Our Values</h2>
<ul>
  <li><strong>Clean Beauty</strong> — All products certified cruelty-free and free from harmful chemicals</li>
  <li><strong>Quality First</strong> — We never compromise on quality</li>
  <li><strong>Personalized Care</strong> — Every client is unique</li>
  <li><strong>Sustainability</strong> — Eco-conscious packaging and local artisan support</li>
</ul>'
);
