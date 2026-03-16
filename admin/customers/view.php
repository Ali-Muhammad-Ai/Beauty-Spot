<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$s  = $db->prepare("SELECT * FROM customers WHERE id=?"); $s->execute([$id]); $cust = $s->fetch();
if (!$cust) aRedirect('customers/');
$orders = $db->prepare("SELECT * FROM orders WHERE customer_id=? ORDER BY created_at DESC LIMIT 10"); $orders->execute([$id]); $orders = $orders->fetchAll();
$apts   = $db->prepare("SELECT a.*,t.name t_name FROM appointments a LEFT JOIN treatments t ON a.treatment_id=t.id WHERE a.customer_id=? ORDER BY a.appointment_date DESC LIMIT 10"); $apts->execute([$id]); $apts = $apts->fetchAll();
$totalSpent = $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE customer_id=? AND status!='cancelled'"); $totalSpent->execute([$id]); $totalSpent = $totalSpent->fetchColumn();

$pageTitle  = h($cust['first_name'].' '.$cust['last_name']);
$breadcrumb = ['Customers' => ADMIN_URL.'/customers/', $pageTitle => null];
require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= ADMIN_URL ?>/customers/" class="btn btn-outline mb-16">← Back</a>

<div class="order-detail-grid">
  <div>
    <div class="card">
      <div class="card-header"><span class="card-title">Orders (<?= count($orders) ?>)</span></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Order #</th><th>Total</th><th>Date</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (empty($orders)): ?><tr><td colspan="4" class="text-center text-muted">No orders yet</td></tr>
          <?php else: ?>
          <?php foreach ($orders as $o): ?>
          <tr><td><a href="<?= ADMIN_URL ?>/orders/view.php?id=<?= $o['id'] ?>" class="text-pink fw-600"><?= h($o['order_number']) ?></a></td>
          <td class="fw-600"><?= formatPrice($o['total']) ?></td><td class="text-muted" style="font-size:.78rem"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
          <td><span class="badge badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td></tr>
          <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">Appointments (<?= count($apts) ?>)</span></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Treatment</th><th>Date</th><th>Price</th><th>Status</th></tr></thead>
          <tbody>
          <?php if (empty($apts)): ?><tr><td colspan="4" class="text-center text-muted">No appointments yet</td></tr>
          <?php else: ?>
          <?php foreach ($apts as $a): ?>
          <tr><td class="fw-600"><?= h($a['t_name']??'—') ?></td><td><?= date('M d, Y', strtotime($a['appointment_date'])) ?> <?= date('g:i A', strtotime($a['appointment_time'])) ?></td>
          <td><?= formatPrice($a['total_price']??0) ?></td><td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td></tr>
          <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-header"><span class="card-title">Customer Info</span></div>
      <div class="card-body">
        <div style="text-align:center;margin-bottom:16px">
          <div style="width:60px;height:60px;border-radius:50%;background:var(--pink-soft);margin:0 auto 10px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:700;color:var(--pink-dark)">
            <?= strtoupper(substr($cust['first_name'],0,1).substr($cust['last_name'],0,1)) ?>
          </div>
          <div class="fw-600" style="font-size:1rem"><?= h($cust['first_name'].' '.$cust['last_name']) ?></div>
          <div class="text-muted" style="font-size:.78rem"><?= h($cust['email']) ?></div>
        </div>
        <div class="detail-row"><span class="detail-label">Phone</span><span><?= h($cust['phone']??'—') ?></span></div>
        <div class="detail-row"><span class="detail-label">City</span><span><?= h($cust['city']??'—') ?></span></div>
        <div class="detail-row"><span class="detail-label">Joined</span><span><?= date('M d, Y', strtotime($cust['created_at'])) ?></span></div>
        <div class="detail-row"><span class="detail-label">Total Orders</span><span class="fw-600"><?= count($orders) ?></span></div>
        <div class="detail-row"><span class="detail-label">Total Spent</span><span class="fw-600 text-pink"><?= formatPrice($totalSpent) ?></span></div>
        <div class="detail-row"><span class="detail-label">Status</span><span class="badge <?= $cust['is_active']?'badge-active':'badge-inactive' ?>"><?= $cust['is_active']?'Active':'Inactive' ?></span></div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
