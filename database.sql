-- ============================================================
-- GLOWELLE BEAUTY — Full Database (Safe Re-import Version)
-- ✅ CREATE TABLE IF NOT EXISTS  — won't fail if tables exist
-- ✅ INSERT IGNORE                — won't duplicate seed rows
-- ✅ SET FOREIGN_KEY_CHECKS = 0  — handles any order issues
-- Run this once, or re-run any time safely.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS beauty_spot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE beauty_spot;

-- ── TABLES ────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  sort_order  INT DEFAULT 0,
  is_active   TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS products (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  category_id       INT DEFAULT NULL,
  name              VARCHAR(200) NOT NULL,
  slug              VARCHAR(200) NOT NULL UNIQUE,
  short_description VARCHAR(500),
  description       TEXT,
  ingredients       TEXT,
  how_to_use        TEXT,
  price             DECIMAL(10,2) NOT NULL,
  sale_price        DECIMAL(10,2) DEFAULT NULL,
  stock_qty         INT DEFAULT 0,
  sku               VARCHAR(100),
  image             VARCHAR(255),
  is_featured       TINYINT(1) DEFAULT 0,
  is_bestseller     TINYINT(1) DEFAULT 0,
  is_active         TINYINT(1) DEFAULT 1,
  rating            DECIMAL(3,2) DEFAULT 4.50,
  review_count      INT DEFAULT 0,
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS treatment_categories (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(100) NOT NULL,
  slug      VARCHAR(100) NOT NULL UNIQUE,
  is_active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS treatments (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  category_id       INT DEFAULT NULL,
  name              VARCHAR(200) NOT NULL,
  slug              VARCHAR(200) NOT NULL UNIQUE,
  short_description VARCHAR(500),
  description       TEXT,
  benefits          TEXT,
  duration_minutes  INT NOT NULL DEFAULT 60,
  price             DECIMAL(10,2) NOT NULL,
  image             VARCHAR(255),
  is_featured       TINYINT(1) DEFAULT 0,
  is_active         TINYINT(1) DEFAULT 1,
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES treatment_categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS customers (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(100) NOT NULL,
  last_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  address       TEXT,
  city          VARCHAR(100),
  is_active     TINYINT(1) DEFAULT 1,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cart (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  session_id  VARCHAR(100),
  customer_id INT DEFAULT NULL,
  product_id  INT NOT NULL,
  quantity    INT NOT NULL DEFAULT 1,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  customer_id      INT DEFAULT NULL,
  order_number     VARCHAR(50) NOT NULL UNIQUE,
  status           ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  subtotal         DECIMAL(10,2) NOT NULL,
  shipping_fee     DECIMAL(10,2) DEFAULT 0,
  total            DECIMAL(10,2) NOT NULL,
  payment_method   VARCHAR(50) DEFAULT 'Cash on Delivery',
  shipping_name    VARCHAR(200),
  shipping_phone   VARCHAR(20),
  shipping_email   VARCHAR(150),
  shipping_address TEXT,
  notes            TEXT,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS order_items (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  order_id     INT NOT NULL,
  product_id   INT DEFAULT NULL,
  product_name VARCHAR(200) NOT NULL,
  quantity     INT NOT NULL,
  unit_price   DECIMAL(10,2) NOT NULL,
  subtotal     DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS appointments (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  customer_id      INT DEFAULT NULL,
  treatment_id     INT DEFAULT NULL,
  customer_name    VARCHAR(200) NOT NULL,
  customer_email   VARCHAR(150) NOT NULL,
  customer_phone   VARCHAR(20),
  appointment_date DATE NOT NULL,
  appointment_time TIME NOT NULL,
  status           ENUM('pending','confirmed','completed','cancelled','no_show') DEFAULT 'pending',
  notes            TEXT,
  total_price      DECIMAL(10,2),
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id)  REFERENCES customers(id)  ON DELETE SET NULL,
  FOREIGN KEY (treatment_id) REFERENCES treatments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS faqs (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  question   TEXT NOT NULL,
  answer     TEXT NOT NULL,
  category   VARCHAR(100) DEFAULT 'General',
  sort_order INT DEFAULT 0,
  is_active  TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS settings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  setting_key   VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT
);

-- Admin panel tables
CREATE TABLE IF NOT EXISTS admin_users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reviews (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  customer_id   INT DEFAULT NULL,
  customer_name VARCHAR(150),
  product_id    INT DEFAULT NULL,
  product_name  VARCHAR(200),
  rating        TINYINT NOT NULL DEFAULT 5,
  message       TEXT,
  status        ENUM('pending','approved','rejected') DEFAULT 'pending',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  FOREIGN KEY (product_id)  REFERENCES products(id)  ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS about_us (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(200),
  content    LONGTEXT,
  image      VARCHAR(255),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- INSERT IGNORE skips any row that already exists (safe to re-run)
-- ============================================================

INSERT IGNORE INTO categories (id, name, slug, description, sort_order) VALUES
(1, 'Skincare',   'skincare',   'Nourish and protect your skin',       1),
(2, 'Hair Care',  'hair-care',  'Luxurious hair care for every type',  2),
(3, 'Makeup',     'makeup',     'Beautiful makeup for every occasion', 3),
(4, 'Body Care',  'body-care',  'Pamper your body',                    4),
(5, 'Fragrances', 'fragrances', 'Exquisite scents',                    5),
(6, 'Nail Care',  'nail-care',  'Professional nail products',          6);

INSERT IGNORE INTO treatment_categories (id, name, slug) VALUES
(1, 'Facial Treatments', 'facial-treatments'),
(2, 'Body Treatments',   'body-treatments'),
(3, 'Hair Treatments',   'hair-treatments'),
(4, 'Nail Services',     'nail-services'),
(5, 'Massage Therapy',   'massage-therapy'),
(6, 'Bridal Packages',   'bridal-packages');

INSERT IGNORE INTO products
  (id,category_id,name,slug,short_description,description,ingredients,how_to_use,
   price,sale_price,stock_qty,sku,is_featured,is_bestseller,rating,review_count)
VALUES
(1,1,'Rose Glow Hydrating Serum','rose-glow-hydrating-serum',
 'Deep hydration with rose hip oil and hyaluronic acid',
 'A luxurious hydrating serum infused with rose hip oil and hyaluronic acid to deeply moisturize and brighten your skin.',
 'Rose Hip Oil, Hyaluronic Acid, Vitamin C, Niacinamide, Aloe Vera Extract',
 'Apply 2-3 drops to cleansed face morning and evening. Gently pat into skin and follow with moisturizer.',
 2800.00,2200.00,50,'SKN-001',1,1,4.80,124),

(2,1,'Pearl Brightening Face Cream','pearl-brightening-face-cream',
 'Pearl powder and vitamin C for radiant skin',
 'Illuminate your complexion with our signature Pearl Brightening Cream. Formulated with pearl powder and vitamin C.',
 'Pearl Powder, Vitamin C, Shea Butter, Jojoba Oil, Hyaluronic Acid',
 'Apply to face and neck morning and night after serum. Use SPF during the day.',
 3200.00,NULL,35,'SKN-002',1,0,4.60,89),

(3,1,'Gentle Rose Cleanser','gentle-rose-cleanser',
 'Daily cleanser with real rose water',
 'Gentle rose-infused cleanser that removes impurities without stripping natural moisture.',
 'Rose Water, Glycerin, Aloe Vera, Chamomile Extract, Cucumber Extract',
 'Massage onto wet face in circular motions. Rinse with lukewarm water.',
 1200.00,950.00,80,'SKN-003',0,1,4.70,203),

(4,1,'Gold Eye Cream','gold-eye-cream',
 'Colloidal gold to brighten and firm under eyes',
 'Reduce dark circles and puffiness with our luxurious Gold Eye Cream.',
 'Colloidal Gold, Caffeine, Retinol, Vitamin K, Peptides',
 'Gently tap a small amount around the eye area morning and evening.',
 3800.00,NULL,25,'SKN-004',1,0,4.50,67),

(5,2,'Argan Oil Hair Mask','argan-oil-hair-mask',
 'Intensive repair with pure argan oil',
 'Restore shine and silky softness to damaged hair with 100% pure Moroccan argan oil.',
 'Moroccan Argan Oil, Keratin Protein, Coconut Oil, Vitamin E',
 'Apply generously to clean, damp hair. Leave for 20 minutes then rinse.',
 1800.00,1500.00,60,'HR-001',1,1,4.90,156),

(6,2,'Keratin Smoothing Shampoo','keratin-smoothing-shampoo',
 'Frizz control with keratin protein',
 'Transform frizzy, unmanageable hair into silky smooth locks.',
 'Hydrolyzed Keratin, Argan Oil, Panthenol, Silk Proteins',
 'Massage into wet hair, lather, rinse. Follow with conditioner.',
 1400.00,NULL,70,'HR-002',0,1,4.60,98),

(7,3,'Velvet Matte Lip Collection','velvet-matte-lip-collection',
 '12 gorgeous shades, all-day wear',
 '12 stunning matte shades with a comfortable long-wearing formula enriched with vitamin E.',
 'Vitamin E, Castor Oil, Beeswax, Shea Butter',
 'Apply directly to lips. Can be layered for more intensity.',
 2200.00,1800.00,45,'MKP-001',1,0,4.40,77),

(8,4,'Lavender Body Butter','lavender-body-butter',
 'Rich shea butter with lavender oil',
 'Rich, luxurious body butter that melts into skin leaving it deeply nourished.',
 'Shea Butter, Lavender Essential Oil, Cocoa Butter, Jojoba Oil',
 'Apply to skin after bathing while still slightly damp for best absorption.',
 1600.00,NULL,55,'BD-001',0,1,4.70,134);

INSERT IGNORE INTO treatments
  (id,category_id,name,slug,short_description,description,benefits,duration_minutes,price,is_featured)
VALUES
(1,1,'Signature Rose Facial','signature-rose-facial',
 'Deep cleanse and hydration with rose extracts',
 'Our most beloved facial uses fresh rose extracts to deeply cleanse, exfoliate, tone and hydrate.',
 'Deep pore cleansing\nSkin brightening\nLong-lasting hydration\nReduced appearance of fine lines',
 75,4500.00,1),

(2,1,'24K Gold Anti-Aging Facial','gold-anti-aging-facial',
 'Collagen boost with 24-karat gold technology',
 '24-karat gold leaf combined with potent anti-aging serums stimulates collagen production.',
 'Stimulates collagen\nReduces fine lines\nFirms and lifts skin\nLuminous golden glow',
 90,6800.00,1),

(3,1,'Hydra-Boost Express Facial','hydra-boost-express-facial',
 'Intense hydration in just 45 minutes',
 'For busy schedules or before a special event. Delivers immediate results.',
 'Instant hydration\nImmediate glow\nQuick results',
 45,2800.00,0),

(4,2,'Moroccan Hammam Ritual','moroccan-hammam-ritual',
 'Traditional Moroccan full-body cleansing ritual',
 'Ancient Moroccan hammam experience with steam, black soap exfoliation, and argan oil massage.',
 'Full body exfoliation\nDeep cleansing\nSoftened skin\nComplete relaxation',
 120,8500.00,1),

(5,2,'Hot Stone Body Massage','hot-stone-body-massage',
 'Deep relaxation with heated basalt stones',
 'Heated basalt stones release deep muscle tension while promoting circulation.',
 'Relieves muscle tension\nImproves circulation\nDeep relaxation\nStress relief',
 90,5500.00,1),

(6,3,'Keratin Smoothing Treatment','keratin-smoothing-treatment',
 'Professional frizz-free results lasting 4 months',
 'Professional keratin treatment that permanently smooths and de-frizzes hair.',
 'Permanently smooth hair\nFrizz-free for 4 months\nAdded shine and softness',
 150,9500.00,1),

(7,4,'Luxury Gel Manicure','luxury-gel-manicure',
 'Long-lasting gel polish with hand massage',
 'Complete nail shaping, cuticle care, hand exfoliation and long-lasting gel polish.',
 'Perfect nail shape\n3-4 week lasting polish\nSoft hands',
 60,2200.00,0),

(8,5,'Swedish Relaxation Massage','swedish-relaxation-massage',
 'Classic full-body relaxation massage',
 'Classic Swedish massage using long, flowing strokes to promote full-body relaxation.',
 'Full body relaxation\nRelieves tension\nImproves mood',
 60,3800.00,0),

(9,6,'Complete Bridal Package','complete-bridal-package',
 'Everything you need to glow on your big day',
 'Our most comprehensive package: facial, hair treatment, makeup trial, manicure, pedicure and massage.',
 'Complete bridal preparation\nProfessional styling\nRelaxation before the big day',
 360,28000.00,1);

INSERT IGNORE INTO faqs (id,question,answer,category,sort_order) VALUES
(1,'What are your store and salon hours?',
   'Our online store is open 24/7. Our physical salon is open Monday-Saturday 9AM-8PM and Sunday 10AM-6PM.',
   'General',1),
(2,'Do you offer free shipping?',
   'Yes! We offer free shipping on all orders above PKR 3,000. Orders below that amount have a flat PKR 250 fee.',
   'Shipping',2),
(3,'How long does delivery take?',
   'Standard delivery takes 3-5 business days. Express delivery (1-2 days) is available for an additional PKR 500.',
   'Shipping',3),
(4,'Can I return a product?',
   'We accept returns within 7 days of delivery for unopened, unused products in original packaging.',
   'Returns',4),
(5,'How do I book a spa appointment?',
   'You can book online, call us at +92-300-4569821, or visit our salon directly.',
   'Appointments',5),
(6,'What payment methods do you accept?',
   'We accept Cash on Delivery, Visa/Mastercard, EasyPaisa, JazzCash, and bank transfers.',
   'Payments',6),
(7,'Are your products cruelty-free?',
   'Yes! Every product we carry is certified cruelty-free.',
   'Products',7),
(8,'Can I cancel or reschedule my appointment?',
   'Appointments can be cancelled or rescheduled up to 24 hours in advance at no charge.',
   'Appointments',8),
(9,'Do you offer gift cards?',
   'Yes! Gift cards are available starting from PKR 1,000 and can be used for products and spa treatments.',
   'General',9),
(10,'Do you have a loyalty or rewards program?',
    'Yes - our Glow Rewards program lets you earn points on every purchase, redeemable for discounts.',
    'General',10);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('site_name',         'Glowelle Beauty'),
('site_tagline',      'Luxury Beauty & Spa'),
('site_email',        'hello@glowelle.com'),
('site_phone',        '+92-300-4569821'),
('site_address',      '15-B, MM Alam Road, Gulberg III, Lahore'),
('site_hours',        'Mon-Sat: 9AM-8PM | Sun: 10AM-6PM'),
('free_shipping_min', '3000'),
('shipping_fee',      '250'),
('instagram',         '#'),
('facebook',          '#'),
('whatsapp',          '+923004569821');

INSERT IGNORE INTO reviews (customer_name, product_name, rating, message, status) VALUES
('Sana Ahmed',   'Rose Glow Hydrating Serum',   5, 'Absolutely magical! My skin has never looked better.',  'approved'),
('Maria Khan',   'Argan Oil Hair Mask',          5, 'Transformed my hair completely. Highly recommend!',    'approved'),
('Fatima Raza',  'Lavender Body Butter',         4, 'Lovely scent and very moisturising. Will buy again.',  'approved'),
('Ayesha Tariq', 'Pearl Brightening Face Cream', 5, 'Noticed a real difference in 2 weeks. Love it!',      'pending');

INSERT IGNORE INTO about_us (id, title, content) VALUES (
  1,
  'About Glowelle Beauty',
  '<h2>Our Story</h2><p>Glowelle Beauty was born from a deep love of authentic, luxurious beauty. Founded in the heart of Lahore, we set out to create a sanctuary where every woman could discover her most radiant self.</p><p>Everything we do is guided by one belief: <em>you deserve to glow.</em></p>'
);

-- ── ADMIN ACCOUNT ─────────────────────────────────────────
-- Password for this account is: Admin@123
-- After import, ALSO run:  http://localhost/Beauty Spot/admin/setup_admin.php
-- That page will set the correct bcrypt hash and confirm everything is working.
INSERT IGNORE INTO admin_users (name, email, password_hash) VALUES (
  'Admin',
  'admin@glowelle.com',
  '$2y$10$TKh8H1.PfunDb5Jigte/1uo/Vf1YT84vMa8A.OHa6JZXLH5v6kW2'
);
