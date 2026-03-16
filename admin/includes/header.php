<?php
// Expects: $pageTitle, $breadcrumb (optional array)
if (!defined('ADMIN_URL')) require_once __DIR__ . '/init.php';
requireAdmin();
$db = getDB();
// Notification counts
$pendingOrders   = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$pendingBookings = (int)$db->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
$lowStock        = (int)$db->query("SELECT COUNT(*) FROM products WHERE stock_qty<=5 AND is_active=1")->fetchColumn();
$totalNotifs     = $pendingOrders + $pendingBookings;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($pageTitle ?? 'Dashboard') ?> — Glowelle Admin</title>
<link rel="stylesheet" href="<?= ADMIN_URL ?>/assets/admin.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js" defer></script>
</head>
<body>
<div class="admin-wrap">

<!-- ── SIDEBAR ──────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
  <div class="sb-brand">
    <a href="<?= ADMIN_URL ?>">
      <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="" onerror="this.style.display='none'">
      <span class="sb-brand-name">Glowelle<em>✦</em> <span class="sb-badge">Admin</span></span>
    </a>
  </div>

  <div class="sb-section">
    <div class="sb-label">Main</div>
    <a href="<?= ADMIN_URL ?>" class="sb-link <?= basename($_SERVER['PHP_SELF'])==='index.php'&&str_contains($_SERVER['REQUEST_URI'],'/admin/') && !str_contains($_SERVER['REQUEST_URI'],'/admin/products')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/orders')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/bookings')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/customers')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/faqs')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/treatments')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/categories')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/reviews')&&!str_contains($_SERVER['REQUEST_URI'],'/admin/settings') ? 'active':'' ?>">
      <span class="icon">📊</span> Dashboard
    </a>
  </div>

  <div class="sb-section">
    <div class="sb-label">Catalogue</div>
    <a href="<?= ADMIN_URL ?>/products/" class="sb-link <?= isActive('products') ?>">
      <span class="icon">💄</span> Products
      <?php if ($lowStock): ?><span class="badge"><?= $lowStock ?></span><?php endif; ?>
    </a>
    <a href="<?= ADMIN_URL ?>/categories/" class="sb-link <?= isActive('categories') ?>">
      <span class="icon">🏷️</span> Categories
    </a>
    <a href="<?= ADMIN_URL ?>/treatments/" class="sb-link <?= isActive('treatments') ?>">
      <span class="icon">💆</span> Treatments
    </a>
  </div>

  <div class="sb-section">
    <div class="sb-label">Commerce</div>
    <a href="<?= ADMIN_URL ?>/orders/" class="sb-link <?= isActive('orders') ?>">
      <span class="icon">📦</span> Orders
      <?php if ($pendingOrders): ?><span class="badge"><?= $pendingOrders ?></span><?php endif; ?>
    </a>
    <a href="<?= ADMIN_URL ?>/bookings/" class="sb-link <?= isActive('bookings') ?>">
      <span class="icon">📅</span> Bookings
      <?php if ($pendingBookings): ?><span class="badge"><?= $pendingBookings ?></span><?php endif; ?>
    </a>
    <a href="<?= ADMIN_URL ?>/customers/" class="sb-link <?= isActive('customers') ?>">
      <span class="icon">👥</span> Customers
    </a>
  </div>

  <div class="sb-section">
    <div class="sb-label">Content</div>
    <a href="<?= ADMIN_URL ?>/faqs/" class="sb-link <?= isActive('faqs') ?>">
      <span class="icon">❓</span> FAQs
    </a>
    <a href="<?= ADMIN_URL ?>/reviews/" class="sb-link <?= isActive('reviews') ?>">
      <span class="icon">⭐</span> Reviews
    </a>
  </div>

  <div class="sb-section">
    <div class="sb-label">System</div>
    <a href="<?= ADMIN_URL ?>/settings/" class="sb-link <?= isActive('settings') ?>">
      <span class="icon">⚙️</span> Settings
    </a>
    <a href="<?= SITE_URL ?>" target="_blank" class="sb-link">
      <span class="icon">🌐</span> View Website
    </a>
    <div class="sb-divider"></div>
    <a href="<?= ADMIN_URL ?>/logout.php" class="sb-link" style="color:rgba(255,100,100,.6)">
      <span class="icon">🚪</span> Logout
    </a>
  </div>

  <div class="sb-footer">
    <div class="sb-admin-info">
      <div class="sb-ava"><?= adminInitials() ?></div>
      <div>
        <div class="sb-admin-name"><?= h(adminName()) ?></div>
        <div class="sb-admin-role">Administrator</div>
      </div>
    </div>
  </div>
</aside>

<!-- ── MAIN AREA ─────────────────────────────────────────── -->
<div class="main-area">

  <!-- Topbar -->
  <div class="topbar">
    <div class="tb-left">
      <button class="tb-hamburger" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div>
        <div class="page-title"><?= h($pageTitle ?? 'Dashboard') ?></div>
        <?php if (!empty($breadcrumb)): ?>
        <nav class="breadcrumb">
          <a href="<?= ADMIN_URL ?>">Home</a>
          <?php foreach ($breadcrumb as $label => $url): ?>
          <span class="bsep">›</span>
          <?php if ($url): ?><a href="<?= h($url) ?>"><?= h($label) ?></a>
          <?php else: ?><span><?= h($label) ?></span><?php endif; ?>
          <?php endforeach; ?>
        </nav>
        <?php endif; ?>
      </div>
    </div>
    <div class="tb-right">
      <?php if ($totalNotifs > 0): ?>
      <a href="<?= ADMIN_URL ?>/orders/" class="tb-btn" title="<?= $pendingOrders ?> pending orders, <?= $pendingBookings ?> pending bookings">
        🔔<span class="tb-notif"><?= $totalNotifs ?></span>
      </a>
      <?php endif; ?>
      <a href="<?= SITE_URL ?>" target="_blank" class="tb-btn" title="View website">🌐</a>
      <div class="tb-profile">
        <div class="tb-profile-ava"><?= adminInitials() ?></div>
        <span class="tb-profile-name"><?= h(adminName()) ?></span> ▾
        <div class="profile-drop">
          <a href="<?= ADMIN_URL ?>/settings/">⚙️ Settings</a>
          <a href="<?= ADMIN_URL ?>/settings/?tab=password">🔒 Change Password</a>
          <a href="<?= SITE_URL ?>" target="_blank">🌐 View Site</a>
          <a href="<?= ADMIN_URL ?>/logout.php" style="color:#c0392b">🚪 Logout</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Page content starts -->
  <div class="page-body">
<?php if ($lowStock > 0): ?>
<div class="inv-alert">⚠️ <strong><?= $lowStock ?> product<?= $lowStock>1?'s':'' ?></strong> with low stock (≤5 units). <a href="<?= ADMIN_URL ?>/products/?filter=low_stock" style="color:var(--pink-dark);font-weight:600;margin-left:4px">Review →</a></div>
<?php endif; ?>
<?php aShowFlash(); ?>
