<?php
/**
 * GLOWELLE ADMIN SETUP
 * Run this once at: http://localhost/YOUR-FOLDER-NAME/admin/setup_admin.php
 * DELETE this file after setup is complete!
 */
require_once __DIR__ . '/includes/init.php';
$db = getDB();
$done = [];
$errors = [];

// 1. Create admin_users table
try {
    $db->exec("CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $done[] = '✓ admin_users table created/verified';
} catch (Exception $e) { $errors[] = 'admin_users: ' . $e->getMessage(); }

// 2. Create reviews table
try {
    $db->exec("CREATE TABLE IF NOT EXISTS reviews (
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
    )");
    $done[] = '✓ reviews table created/verified';
} catch (Exception $e) { $errors[] = 'reviews: ' . $e->getMessage(); }

// 3. Create about_us table
try {
    $db->exec("CREATE TABLE IF NOT EXISTS about_us (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200),
        content LONGTEXT,
        image VARCHAR(255),
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    // Insert default row
    $exists = $db->query("SELECT COUNT(*) FROM about_us")->fetchColumn();
    if (!$exists) {
        $db->exec("INSERT INTO about_us(title,content) VALUES('About Glowelle Beauty','<h2>Our Story</h2><p>Glowelle Beauty was born from a deep love of authentic, luxurious beauty. Founded in the heart of Lahore, we set out to create a sanctuary — a place where every woman could discover her most radiant self.</p>')");
    }
    $done[] = '✓ about_us table created/verified';
} catch (Exception $e) { $errors[] = 'about_us: ' . $e->getMessage(); }

// 4. Seed some reviews
try {
    $cnt = $db->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    if (!$cnt) {
        $db->exec("INSERT INTO reviews(customer_name,product_name,rating,message,status) VALUES
            ('Sana Ahmed','Rose Glow Hydrating Serum',5,'Absolutely magical! My skin has never looked better.',  'approved'),
            ('Maria Khan','Argan Oil Hair Mask',5,'Transformed my hair completely. Highly recommend!','approved'),
            ('Fatima Raza','Lavender Body Butter',4,'Lovely scent and very moisturising. Will buy again.','approved'),
            ('Ayesha Tariq','Pearl Brightening Face Cream',5,'Noticed a real difference in 2 weeks. Love it!','pending')");
        $done[] = '✓ Sample reviews seeded';
    }
} catch (Exception $e) { $errors[] = 'reviews seed: ' . $e->getMessage(); }

// 5. Create or update admin account
$adminName  = 'Admin';
$adminEmail = 'admin@glowelle.com';
$adminPass  = 'Admin@123';

try {
    $exists = $db->prepare("SELECT id FROM admin_users WHERE email = ?");
    $exists->execute([$adminEmail]);
    if ($exists->fetch()) {
        $hash = password_hash($adminPass, PASSWORD_BCRYPT);
        $db->prepare("UPDATE admin_users SET password_hash=? WHERE email=?")->execute([$hash, $adminEmail]);
        $done[] = '✓ Admin password reset to: Admin@123';
    } else {
        $hash = password_hash($adminPass, PASSWORD_BCRYPT);
        $db->prepare("INSERT INTO admin_users(name,email,password_hash) VALUES(?,?,?)")->execute([$adminName, $adminEmail, $hash]);
        $done[] = '✓ Admin account created';
    }
} catch (Exception $e) { $errors[] = 'admin account: ' . $e->getMessage(); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Setup — Glowelle</title>
<link rel="stylesheet" href="<?= ADMIN_URL ?>/assets/admin.css">
</head>
<body style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--pink-soft),var(--cream-warm));padding:30px">
<div style="background:#fff;border-radius:20px;padding:40px;max-width:520px;width:100%;box-shadow:0 16px 48px rgba(196,96,126,.14)">
  <div style="text-align:center;margin-bottom:24px">
    <div style="font-size:2.5rem;margin-bottom:8px">⚙️</div>
    <h1 style="font-family:var(--fd);font-size:1.8rem;color:var(--text)">Admin Setup</h1>
  </div>

  <?php foreach ($done as $msg): ?>
  <div class="alert alert-success" style="margin-bottom:8px"><span>✓</span><?= h($msg) ?></div>
  <?php endforeach; ?>
  <?php foreach ($errors as $msg): ?>
  <div class="alert alert-error" style="margin-bottom:8px"><span>✗</span><?= h($msg) ?></div>
  <?php endforeach; ?>

  <div style="background:var(--pink-soft);border-radius:var(--r);padding:18px;margin-top:18px;border:1px solid var(--pink)">
    <h3 style="font-family:var(--fd);margin-bottom:10px;color:var(--pink-deep)">Login Credentials</h3>
    <div style="font-size:.85rem;line-height:2.2">
      <div>📧 <strong>Email:</strong> admin@glowelle.com</div>
      <div>🔑 <strong>Password:</strong> Admin@123</div>
    </div>
  </div>

  <div class="alert alert-warning" style="margin-top:14px"><span>⚠</span><strong>Security:</strong> Delete this file immediately after setup!</div>

  <a href="<?= ADMIN_URL ?>/" class="btn btn-primary btn-lg btn-block" style="margin-top:18px">Go to Admin Panel →</a>
</div>
</body>
</html>
