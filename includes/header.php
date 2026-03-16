<?php
if (!defined('SITE_NAME')) require_once __DIR__.'/config.php';
$cartCount = getCartCount();
$currentFile = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= isset($pageTitle) ? h($pageTitle).' | '.SITE_NAME : SITE_NAME.' — Luxury Beauty &amp; Spa' ?></title>
<meta name="description" content="<?= h($pageDesc ?? 'Glowelle Beauty — Premium beauty products and luxury spa treatments in Lahore.') ?>">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<link rel="icon" href="<?= SITE_URL ?>/assets/images/logo.png" type="image/png">
</head>
<body>

<!-- Topbar -->
<div class="topbar">✦ Free shipping on orders over PKR 3,000 &nbsp;|&nbsp; <a href="<?= SITE_URL ?>/booking.php">Book a Spa Treatment →</a></div>

<!-- Header -->
<header class="site-header">
  <div class="container">
    <div class="header-inner">

      <!-- LOGO: Drop your logo.png into /assets/images/ -->
      <a href="<?= SITE_URL ?>" class="logo">
        <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= SITE_NAME ?>"
             onerror="this.style.display='none'; document.getElementById('logo-fb').style.display='block'">
        <span class="logo-fallback" id="logo-fb" style="display:none">Glowelle<em>✦</em></span>
      </a>

      <!-- Desktop nav -->
      <nav class="main-nav">
        <a href="<?= SITE_URL ?>" class="nav-link <?= $currentFile==='index.php'?'active':'' ?>">Home</a>

        <div class="nav-drop">
          <a href="<?= SITE_URL ?>/shop.php" class="nav-link <?= in_array($currentFile,['shop.php','product.php'])?'active':'' ?>">Products ▾</a>
          <div class="drop-menu">
            <a href="<?= SITE_URL ?>/shop.php">All Products</a>
            <?php
            try {
              $db = getDB();
              $cats = $db->query("SELECT name,slug FROM categories WHERE is_active=1 ORDER BY sort_order LIMIT 6")->fetchAll();
              foreach ($cats as $c):
            ?>
            <a href="<?= SITE_URL ?>/shop.php?cat=<?= urlencode($c['slug']) ?>"><?= h($c['name']) ?></a>
            <?php endforeach; } catch(Exception $e) {} ?>
          </div>
        </div>

        <div class="nav-drop">
          <a href="<?= SITE_URL ?>/treatments.php" class="nav-link <?= in_array($currentFile,['treatments.php','booking.php'])?'active':'' ?>">Spa &amp; Salon ▾</a>
          <div class="drop-menu">
            <a href="<?= SITE_URL ?>/treatments.php">All Treatments</a>
            <a href="<?= SITE_URL ?>/booking.php">📅 Book Appointment</a>
            <?php
            try {
              $tCats = $db->query("SELECT name,slug FROM treatment_categories WHERE is_active=1 LIMIT 6")->fetchAll();
              foreach ($tCats as $tc):
            ?>
            <a href="<?= SITE_URL ?>/treatments.php?cat=<?= urlencode($tc['slug']) ?>"><?= h($tc['name']) ?></a>
            <?php endforeach; } catch(Exception $e) {} ?>
          </div>
        </div>

        <a href="<?= SITE_URL ?>/about.php"   class="nav-link <?= $currentFile==='about.php'?'active':'' ?>">About</a>
        <a href="<?= SITE_URL ?>/faq.php"     class="nav-link <?= $currentFile==='faq.php'?'active':'' ?>">FAQ</a>
        <a href="<?= SITE_URL ?>/contact.php" class="nav-link <?= $currentFile==='contact.php'?'active':'' ?>">Contact</a>
      </nav>

      <!-- Actions -->
      <div class="header-actions">
        <a href="<?= SITE_URL ?>/search.php" class="hbtn" title="Search">🔍</a>
        <?php if (isLoggedIn()): ?>
          <a href="<?= SITE_URL ?>/account.php" class="hbtn" title="Account">👤</a>
        <?php else: ?>
          <a href="<?= SITE_URL ?>/login.php" class="hbtn" title="Login">👤</a>
        <?php endif; ?>
        <a href="<?= SITE_URL ?>/cart.php" class="hbtn" title="Cart">
          🛒
          <span class="cart-count" id="cartCount"><?= $cartCount ?: '' ?></span>
        </a>
        <button class="hamburger" onclick="document.getElementById('mobMenu').classList.add('open')" aria-label="Open menu">
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
  </div>
</header>

<!-- Mobile menu -->
<div class="mob-menu" id="mobMenu">
  <button class="mob-close" onclick="document.getElementById('mobMenu').classList.remove('open')">✕</button>
  <div class="mob-nav" style="margin-top:40px">
    <?php if (isLoggedIn()): ?>
    <div style="padding:10px 0 14px;border-bottom:2px solid var(--pink-soft);margin-bottom:8px;font-size:.82rem;color:var(--text-lt)">
      Hello, <?= h($_SESSION['cust_name'] ?? 'Friend') ?> ✨
    </div>
    <?php endif; ?>
    <a href="<?= SITE_URL ?>">Home</a>
    <a href="<?= SITE_URL ?>/shop.php">Shop Products</a>
    <a href="<?= SITE_URL ?>/treatments.php">Spa &amp; Salon</a>
    <a href="<?= SITE_URL ?>/booking.php">Book Appointment</a>
    <a href="<?= SITE_URL ?>/about.php">About Us</a>
    <a href="<?= SITE_URL ?>/faq.php">FAQ</a>
    <a href="<?= SITE_URL ?>/contact.php">Contact</a>
    <a href="<?= SITE_URL ?>/cart.php">Cart (<?= $cartCount ?>)</a>
    <?php if (isLoggedIn()): ?>
      <a href="<?= SITE_URL ?>/account.php">My Account</a>
      <a href="<?= SITE_URL ?>/logout.php" style="color:var(--pink-dark)">Logout</a>
    <?php else: ?>
      <a href="<?= SITE_URL ?>/login.php" style="color:var(--pink-dark)">Login / Register</a>
    <?php endif; ?>
  </div>
</div>

<!-- Scroll to top -->
<button class="scroll-top" id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})">↑</button>

<main>
