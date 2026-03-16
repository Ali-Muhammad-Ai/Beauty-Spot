<?php
require_once 'includes/config.php';
requireLogin();
$db = getDB(); $pageTitle = 'My Account';
$cid = $_SESSION['cust_id'];
$cs = $db->prepare("SELECT * FROM customers WHERE id=?"); $cs->execute([$cid]); $cust = $cs->fetch();
$tab = $_GET['tab'] ?? 'dashboard';

// Handle profile update
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_profile'])) {
    $fn=trim($_POST['first_name']??''); $ln=trim($_POST['last_name']??'');
    $ph=trim($_POST['phone']??'');      $ad=trim($_POST['address']??''); $cy=trim($_POST['city']??'');
    $db->prepare("UPDATE customers SET first_name=?,last_name=?,phone=?,address=?,city=? WHERE id=?")->execute([$fn,$ln,$ph,$ad,$cy,$cid]);
    $_SESSION['cust_name'] = "$fn $ln";
    flash('success','Profile updated!'); redirect(SITE_URL.'/account.php?tab=profile');
}

// Fetch orders
$orders = $db->prepare("SELECT o.*,COUNT(oi.id) item_count FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id WHERE o.customer_id=? GROUP BY o.id ORDER BY o.created_at DESC LIMIT 10");
$orders->execute([$cid]); $orders = $orders->fetchAll();

// Fetch appointments
$apts = $db->prepare("SELECT a.*,t.name t_name FROM appointments a LEFT JOIN treatments t ON a.treatment_id=t.id WHERE a.customer_id=? ORDER BY a.appointment_date DESC,a.appointment_time DESC LIMIT 10");
$apts->execute([$cid]); $apts = $apts->fetchAll();

require_once 'includes/header.php';
?>

<div class="page-hdr">
  <div class="container">
    <h1>My Account</h1>
    <p>Welcome back, <?= h($cust['first_name']) ?> ✨</p>
  </div>
</div>

<div class="container">
<?php showFlash(); ?>
<div class="acct-layout">

  <!-- Sidebar nav -->
  <nav class="acct-nav">
    <?php foreach ([['dashboard','🏠','Dashboard'],['orders','📦','My Orders'],['appointments','📅','Appointments'],['profile','👤','Profile']] as [$t,$ic,$lb]): ?>
    <a href="account.php?tab=<?= $t ?>" class="acct-link <?= $tab===$t?'active':'' ?>"><?= $ic ?> <?= $lb ?></a>
    <?php endforeach; ?>
    <a href="logout.php" class="acct-link" style="margin-top:14px;color:var(--text-lt)">🚪 Logout</a>
  </nav>

  <!-- Main panel -->
  <div class="acct-panel">

    <?php if ($tab === 'dashboard'): ?>
    <h2 class="acct-title">Dashboard</h2>
    <?php
      $oc=$db->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=?"); $oc->execute([$cid]);
      $sp=$db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE customer_id=? AND status!='cancelled'"); $sp->execute([$cid]);
      $ac=$db->prepare("SELECT COUNT(*) FROM appointments WHERE customer_id=? AND appointment_date>=? AND status NOT IN('cancelled')"); $ac->execute([$cid,date('Y-m-d')]);
    ?>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:28px">
      <?php foreach ([['📦',$oc->fetchColumn(),'Total Orders'],['💰',formatPrice($sp->fetchColumn()),'Total Spent'],['📅',$ac->fetchColumn(),'Upcoming Appts']] as [$ic,$vl,$lb]): ?>
      <div style="background:var(--pink-soft);border-radius:var(--r);padding:18px;text-align:center;border:1px solid var(--pink)">
        <div style="font-size:1.8rem;margin-bottom:7px"><?= $ic ?></div>
        <div style="font-family:var(--fd);font-size:1.3rem;color:var(--pink-dark);font-weight:600"><?= $vl ?></div>
        <div style="font-size:.72rem;color:var(--text-lt)"><?= $lb ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a href="shop.php" class="btn btn-outline btn-sm">🛍 Shop Products</a>
      <a href="booking.php" class="btn btn-outline btn-sm">📅 Book Treatment</a>
      <a href="account.php?tab=orders" class="btn btn-outline btn-sm">📦 View Orders</a>
    </div>

    <?php elseif ($tab === 'orders'): ?>
    <h2 class="acct-title">My Orders</h2>
    <?php if (empty($orders)): ?>
    <div class="empty"><span class="empty-icon">📦</span><h3 class="empty-title">No orders yet</h3><a href="shop.php" class="btn btn-primary">Start Shopping</a></div>
    <?php else: ?>
    <div style="overflow-x:auto">
      <table style="width:100%;border-collapse:collapse">
        <thead><tr>
          <?php foreach (['Order #','Date','Items','Total','Status'] as $h): ?>
          <th style="text-align:left;padding:9px 12px;font-size:.72rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--text-lt);border-bottom:2px solid var(--cream-mid)"><?= $h ?></th>
          <?php endforeach; ?>
        </tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
          <tr style="border-bottom:1px solid var(--cream-mid)">
            <td style="padding:12px;font-weight:600;color:var(--pink-dark)"><?= h($o['order_number']) ?></td>
            <td style="padding:12px;font-size:.82rem;color:var(--text-mid)"><?= date('M d, Y',strtotime($o['created_at'])) ?></td>
            <td style="padding:12px;font-size:.82rem"><?= $o['item_count'] ?></td>
            <td style="padding:12px;font-weight:600"><?= formatPrice($o['total']) ?></td>
            <td style="padding:12px"><span class="status status-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <?php elseif ($tab === 'appointments'): ?>
    <h2 class="acct-title">My Appointments</h2>
    <?php if (empty($apts)): ?>
    <div class="empty"><span class="empty-icon">📅</span><h3 class="empty-title">No appointments yet</h3><a href="booking.php" class="btn btn-primary">Book a Treatment</a></div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php foreach ($apts as $a): ?>
      <div style="border:1px solid var(--cream-mid);border-radius:var(--r);padding:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
        <div>
          <div style="font-family:var(--fd);font-size:.97rem;font-weight:500;margin-bottom:3px"><?= h($a['t_name'] ?? 'Treatment') ?></div>
          <div style="font-size:.78rem;color:var(--text-lt)">📅 <?= date('D, M d Y', strtotime($a['appointment_date'])) ?> at <?= date('g:i A', strtotime($a['appointment_time'])) ?></div>
        </div>
        <div style="display:flex;gap:8px;align-items:center">
          <span class="status status-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span>
          <span style="font-weight:600;color:var(--pink-dark)"><?= formatPrice($a['total_price']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php elseif ($tab === 'profile'): ?>
    <h2 class="acct-title">My Profile</h2>
    <form method="POST">
      <input type="hidden" name="update_profile" value="1">
      <div class="form-row">
        <div class="form-group"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" value="<?= h($cust['first_name']) ?>"></div>
        <div class="form-group"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="<?= h($cust['last_name']) ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Email (cannot be changed)</label><input type="email" class="form-control" value="<?= h($cust['email']) ?>" disabled style="background:var(--cream)"></div>
      <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" value="<?= h($cust['phone']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= h($cust['address']??'') ?>"></div>
      <div class="form-group"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?= h($cust['city']??'') ?>"></div>
      <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
    <?php endif; ?>

  </div>
</div>
</div>

<?php require_once 'includes/footer.php'; ?>
