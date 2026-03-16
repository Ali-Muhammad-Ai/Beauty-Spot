<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$order = $db->prepare("SELECT o.*, COALESCE(CONCAT(c.first_name,' ',c.last_name),o.shipping_name) cname, c.email c_email, c.id c_id FROM orders o LEFT JOIN customers c ON o.customer_id=c.id WHERE o.id=?");
$order->execute([$id]); $order = $order->fetch();
if (!$order) aRedirect('orders/');

$items = $db->prepare("SELECT oi.*,p.image FROM order_items oi LEFT JOIN products p ON oi.product_id=p.id WHERE oi.order_id=?");
$items->execute([$id]); $items = $items->fetchAll();

// Handle status update
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['status'])) {
    if (!aVerifyCsrf($_POST['csrf']??'')) { aFlash('error','Invalid request'); } else {
        $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$_POST['status'],$id]);
        aFlash('success','Order status updated to '.ucfirst($_POST['status']));
        redirect($_SERVER['REQUEST_URI']);
    }
}

$pageTitle = 'Order ' . h($order['order_number']);
$breadcrumb = ['Orders' => ADMIN_URL.'/orders/', $order['order_number'] => null];
$statuses = ['pending','processing','shipped','delivered','cancelled'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between mb-16">
  <a href="<?= ADMIN_URL ?>/orders/" class="btn btn-outline">← Back</a>
  <button onclick="window.print()" class="btn btn-outline">🖨 Print</button>
</div>

<div class="order-detail-grid">
  <!-- Left: items + summary -->
  <div>
    <div class="card">
      <div class="card-header"><span class="card-title">Order Items</span></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th></th><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): ?>
          <tr>
            <td><?php if (!empty($it['image'])): ?><img src="<?= UPLOADS_URL.h($it['image']) ?>" class="thumb"><?php else: ?><div class="no-img">🌸</div><?php endif; ?></td>
            <td class="fw-600"><?= h($it['product_name']) ?></td>
            <td><?= $it['quantity'] ?></td>
            <td><?= formatPrice($it['unit_price']) ?></td>
            <td class="fw-600 text-pink"><?= formatPrice($it['subtotal']) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card-footer">
        <div style="max-width:260px;margin-left:auto">
          <div class="detail-row"><span class="detail-label">Subtotal</span><span class="detail-val"><?= formatPrice($order['subtotal']) ?></span></div>
          <div class="detail-row"><span class="detail-label">Shipping</span><span class="detail-val"><?= $order['shipping_fee']>0?formatPrice($order['shipping_fee']):'Free' ?></span></div>
          <div class="detail-row" style="font-size:.95rem;font-weight:700;color:var(--pink-dark)"><span>Total</span><span><?= formatPrice($order['total']) ?></span></div>
        </div>
      </div>
    </div>

    <!-- Shipping info -->
    <div class="card">
      <div class="card-header"><span class="card-title">Shipping Information</span></div>
      <div class="card-body">
        <div class="grid-2">
          <div>
            <div class="text-muted" style="font-size:.7rem;margin-bottom:4px">SHIP TO</div>
            <div class="fw-600"><?= h($order['shipping_name']??$order['cname']) ?></div>
            <div style="font-size:.83rem;color:var(--text-mid);line-height:1.7"><?= h($order['shipping_address']??'—') ?></div>
          </div>
          <div>
            <div class="text-muted" style="font-size:.7rem;margin-bottom:4px">CONTACT</div>
            <div style="font-size:.83rem;color:var(--text-mid);line-height:1.8">
              <?= h($order['shipping_email']??$order['c_email']??'—') ?><br>
              <?= h($order['shipping_phone']??'—') ?>
            </div>
            <div class="text-muted" style="font-size:.7rem;margin-top:8px">PAYMENT</div>
            <div style="font-size:.83rem;font-weight:500"><?= h($order['payment_method']) ?></div>
          </div>
        </div>
        <?php if ($order['notes']): ?><div style="margin-top:12px;padding:10px;background:var(--cream);border-radius:var(--rsm);font-size:.82rem;color:var(--text-mid)">📝 <?= h($order['notes']) ?></div><?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Right: status + customer -->
  <div>
    <div class="card">
      <div class="card-header"><span class="card-title">Order Status</span></div>
      <div class="card-body">
        <div style="text-align:center;margin-bottom:16px">
          <span class="badge badge-<?= $order['status'] ?>" style="font-size:.85rem;padding:7px 18px"><?= ucfirst($order['status']) ?></span>
        </div>
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
          <div class="form-group"><label class="form-label">Update Status</label>
            <select name="status" class="form-control">
              <?php foreach ($statuses as $st): ?><option value="<?= $st ?>" <?= $order['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-block">Update Status</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">Order Info</span></div>
      <div class="card-body">
        <div class="detail-row"><span class="detail-label">Order #</span><span class="fw-600"><?= h($order['order_number']) ?></span></div>
        <div class="detail-row"><span class="detail-label">Date</span><span><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></span></div>
        <div class="detail-row"><span class="detail-label">Customer</span>
          <span><?php if ($order['c_id']): ?><a href="<?= ADMIN_URL ?>/customers/view.php?id=<?= $order['c_id'] ?>" class="text-pink"><?= h($order['cname']) ?></a><?php else: ?><?= h($order['cname']??'Guest') ?><?php endif; ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
