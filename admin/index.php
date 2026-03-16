<?php
require_once __DIR__ . '/includes/init.php';
requireAdmin();
$db = getDB();

$pageTitle  = 'Dashboard';
$breadcrumb = [];

// ── Stats ──────────────────────────────────────────────────
$stats = [
    'products'    => $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn(),
    'orders'      => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'customers'   => $db->query("SELECT COUNT(*) FROM customers WHERE is_active=1")->fetchColumn(),
    'bookings'    => $db->query("SELECT COUNT(*) FROM appointments")->fetchColumn(),
    'revenue'     => $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN('cancelled')")->fetchColumn(),
    'pending_ord' => $db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
    'pending_bk'  => $db->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn(),
    'low_stock'   => $db->query("SELECT COUNT(*) FROM products WHERE stock_qty<=5 AND is_active=1")->fetchColumn(),
];

// ── Revenue last 7 days ────────────────────────────────────
$rev7 = $db->query("
    SELECT DATE(created_at) d, COALESCE(SUM(total),0) rev
    FROM orders WHERE status NOT IN('cancelled') AND created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)
    GROUP BY DATE(created_at) ORDER BY d")->fetchAll();

$bookings7 = $db->query("
    SELECT DATE(created_at) d, COUNT(*) cnt
    FROM appointments WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)
    GROUP BY DATE(created_at) ORDER BY d")->fetchAll();

// Fill in missing days
$chartDays = []; $chartRev = []; $chartBk = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $chartDays[] = date('D d', strtotime($day));
    $r = array_filter($rev7, fn($x) => $x['d'] === $day);
    $chartRev[] = $r ? (float)array_values($r)[0]['rev'] : 0;
    $b = array_filter($bookings7, fn($x) => $x['d'] === $day);
    $chartBk[] = $b ? (int)array_values($b)[0]['cnt'] : 0;
}

// ── Recent Orders ──────────────────────────────────────────
$recentOrders = $db->query("
    SELECT o.*, COALESCE(CONCAT(c.first_name,' ',c.last_name), o.shipping_name) cname
    FROM orders o LEFT JOIN customers c ON o.customer_id=c.id
    ORDER BY o.created_at DESC LIMIT 8")->fetchAll();

// ── Recent Bookings ────────────────────────────────────────
$recentBookings = $db->query("
    SELECT a.*, t.name t_name
    FROM appointments a LEFT JOIN treatments t ON a.treatment_id=t.id
    ORDER BY a.created_at DESC LIMIT 6")->fetchAll();

// ── Top Products ───────────────────────────────────────────
$topProducts = $db->query("
    SELECT p.name, p.stock_qty, COALESCE(SUM(oi.quantity),0) sold
    FROM products p LEFT JOIN order_items oi ON p.id=oi.product_id
    WHERE p.is_active=1 GROUP BY p.id ORDER BY sold DESC LIMIT 5")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Quick Actions -->
<div class="quick-actions">
  <a href="<?= ADMIN_URL ?>/products/add.php" class="qa-btn"><div class="qa-icon">➕</div><div class="qa-label">Add Product</div></a>
  <a href="<?= ADMIN_URL ?>/treatments/add.php" class="qa-btn"><div class="qa-icon">💆</div><div class="qa-label">Add Treatment</div></a>
  <a href="<?= ADMIN_URL ?>/orders/" class="qa-btn"><div class="qa-icon">📦</div><div class="qa-label">View Orders</div></a>
  <a href="<?= ADMIN_URL ?>/bookings/" class="qa-btn"><div class="qa-icon">📅</div><div class="qa-label">View Bookings</div></a>
</div>

<!-- Stat Cards -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon pink">💄</div>
    <div><div class="stat-val"><?= $stats['products'] ?></div><div class="stat-label">Active Products</div>
    <?php if ($stats['low_stock']): ?><div class="stat-trend down">⚠ <?= $stats['low_stock'] ?> low stock</div><?php endif; ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon gold">📦</div>
    <div><div class="stat-val"><?= $stats['orders'] ?></div><div class="stat-label">Total Orders</div>
    <?php if ($stats['pending_ord']): ?><div class="stat-trend down"><?= $stats['pending_ord'] ?> pending</div><?php endif; ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">👥</div>
    <div><div class="stat-val"><?= $stats['customers'] ?></div><div class="stat-label">Customers</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">📅</div>
    <div><div class="stat-val"><?= $stats['bookings'] ?></div><div class="stat-label">Appointments</div>
    <?php if ($stats['pending_bk']): ?><div class="stat-trend down"><?= $stats['pending_bk'] ?> pending</div><?php endif; ?></div>
  </div>
  <div class="stat-card" style="grid-column:span 2">
    <div class="stat-icon orange">💰</div>
    <div><div class="stat-val"><?= formatPrice($stats['revenue']) ?></div><div class="stat-label">Total Revenue</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple">⭐</div>
    <div><div class="stat-val"><?= $db->query("SELECT COUNT(*) FROM reviews WHERE status='pending'")->fetchColumn() ?></div><div class="stat-label">Pending Reviews</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon pink">❓</div>
    <div><div class="stat-val"><?= $db->query("SELECT COUNT(*) FROM faqs WHERE is_active=1")->fetchColumn() ?></div><div class="stat-label">Active FAQs</div></div>
  </div>
</div>

<!-- Charts -->
<div class="dash-grid-2">
  <div class="card">
    <div class="card-header"><span class="card-title">Revenue — Last 7 Days</span></div>
    <div class="card-body"><div class="chart-wrap"><canvas id="revenueChart"></canvas></div></div>
  </div>
  <div class="card">
    <div class="card-header"><span class="card-title">Bookings — Last 7 Days</span></div>
    <div class="card-body"><div class="chart-wrap"><canvas id="bookingChart"></canvas></div></div>
  </div>
</div>

<!-- Recent Orders + Top Products -->
<div class="dash-grid-2">
  <div class="card">
    <div class="card-header">
      <span class="card-title">Recent Orders</span>
      <a href="<?= ADMIN_URL ?>/orders/" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (empty($recentOrders)): ?>
        <tr><td colspan="4"><div class="empty-state"><div class="ei">📦</div><p>No orders yet</p></div></td></tr>
        <?php else: ?>
        <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td><a href="<?= ADMIN_URL ?>/orders/view.php?id=<?= $o['id'] ?>" style="color:var(--pink-dark);font-weight:600"><?= h($o['order_number']) ?></a><br><span class="text-muted" style="font-size:.68rem"><?= date('M d, Y', strtotime($o['created_at'])) ?></span></td>
          <td><?= h($o['cname'] ?? 'Guest') ?></td>
          <td class="fw-600"><?= formatPrice($o['total']) ?></td>
          <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="card-title">Top Selling Products</span>
      <a href="<?= ADMIN_URL ?>/products/" class="btn btn-outline btn-sm">All Products</a>
    </div>
    <div class="card-body">
      <?php if (empty($topProducts)): ?>
      <div class="empty-state"><div class="ei">💄</div><p>No sales data yet</p></div>
      <?php else: ?>
      <?php foreach ($topProducts as $tp): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--cream-mid)">
        <div>
          <div style="font-size:.83rem;font-weight:500"><?= h($tp['name']) ?></div>
          <div style="font-size:.7rem;color:var(--text-lt)"><?= $tp['sold'] ?> sold · <?= $tp['stock_qty'] ?> in stock</div>
        </div>
        <?php if ($tp['stock_qty'] <= 5): ?><span class="badge badge-cancelled">Low Stock</span><?php else: ?><span class="badge badge-active">OK</span><?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Recent Bookings -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Recent Appointments</span>
    <a href="<?= ADMIN_URL ?>/bookings/" class="btn btn-outline btn-sm">View All</a>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Client</th><th>Treatment</th><th>Date & Time</th><th>Status</th><th>Price</th><th></th></tr></thead>
      <tbody>
      <?php if (empty($recentBookings)): ?>
      <tr><td colspan="6"><div class="empty-state"><div class="ei">📅</div><p>No bookings yet</p></div></td></tr>
      <?php else: ?>
      <?php foreach ($recentBookings as $b): ?>
      <tr>
        <td><div class="fw-600"><?= h($b['customer_name']) ?></div><div class="text-muted" style="font-size:.7rem"><?= h($b['customer_phone']??'') ?></div></td>
        <td><?= h($b['t_name'] ?? '—') ?></td>
        <td><?= date('M d, Y', strtotime($b['appointment_date'])) ?><br><span class="text-muted" style="font-size:.7rem"><?= date('g:i A', strtotime($b['appointment_time'])) ?></span></td>
        <td><span class="badge badge-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
        <td class="fw-600"><?= formatPrice($b['total_price'] ?? 0) ?></td>
        <td><a href="<?= ADMIN_URL ?>/bookings/view.php?id=<?= $b['id'] ?>" class="btn btn-outline btn-sm">View</a></td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const days    = <?= json_encode($chartDays) ?>;
const revenue = <?= json_encode($chartRev) ?>;
const bkData  = <?= json_encode($chartBk) ?>;
const pink    = '#c4607e';
const pinkLt  = 'rgba(196,96,126,.12)';
const gold    = '#c9a96e';
const goldLt  = 'rgba(201,169,110,.12)';
const chartOpts = {responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{grid:{color:'rgba(0,0,0,.05)'},ticks:{font:{size:11},color:'#9e7a88'}},x:{grid:{display:false},ticks:{font:{size:11},color:'#9e7a88'}}}};

new Chart(document.getElementById('revenueChart'), {type:'line',data:{labels:days,datasets:[{data:revenue,borderColor:pink,backgroundColor:pinkLt,borderWidth:2.5,fill:true,tension:.4,pointRadius:4,pointHoverRadius:6,pointBackgroundColor:'#fff',pointBorderColor:pink,pointBorderWidth:2}]},options:{...chartOpts,plugins:{...chartOpts.plugins,tooltip:{callbacks:{label:v=>'PKR '+v.raw.toLocaleString()}}}}});

new Chart(document.getElementById('bookingChart'), {type:'bar',data:{labels:days,datasets:[{data:bkData,backgroundColor:gold,borderRadius:6,borderSkipped:false}]},options:chartOpts});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
