<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Orders';
$breadcrumb = ['Orders' => null];

// Handle status update via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if (!aVerifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['success'=>false,'msg'=>'Invalid CSRF']); exit; }
    $oid = (int)($_POST['id'] ?? 0);
    if ($_POST['action'] === 'update_status') {
        $st = $_POST['status'] ?? '';
        $allowed = ['pending','processing','shipped','delivered','cancelled'];
        if (in_array($st, $allowed)) {
            $db->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$st, $oid]);
            echo json_encode(['success'=>true,'msg'=>'Order status updated']);
        }
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM orders WHERE id=?")->execute([$oid]);
        echo json_encode(['success'=>true,'msg'=>'Order deleted']);
    }
    exit;
}

// Filters
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;

$where = ['1=1']; $params = [];
if ($search) { $where[] = "(o.order_number LIKE ? OR o.shipping_name LIKE ? OR o.shipping_email LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($status) { $where[] = "o.status=?"; $params[] = $status; }
$whereStr = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o WHERE $whereStr"); $countStmt->execute($params); $total = (int)$countStmt->fetchColumn();
['pages'=>$pages,'page'=>$page,'offset'=>$offset] = paginate($total, $perPage, $page, '');

$stmt = $db->prepare("SELECT o.*, COALESCE(CONCAT(c.first_name,' ',c.last_name),o.shipping_name) cname FROM orders o LEFT JOIN customers c ON o.customer_id=c.id WHERE $whereStr ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params); $orders = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between mb-16">
  <div style="font-size:.83rem;color:var(--text-lt)"><?= $total ?> total orders</div>
  <button class="export-btn" onclick="location.href='<?= ADMIN_URL ?>/ajax/export.php?type=orders'">📥 Export CSV</button>
</div>

<div class="card mb-16">
  <div class="card-body" style="padding:14px 20px">
    <form method="GET" class="filters">
      <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search order #, name, email…">
      <select name="status" class="form-control" style="width:auto">
        <option value="">All Statuses</option>
        <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?>
        <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <?php if ($search||$status): ?><a href="<?= ADMIN_URL ?>/orders/" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Order #</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Date</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php if (empty($orders)): ?>
      <tr><td colspan="8"><div class="empty-state"><div class="ei">📦</div><h3>No orders found</h3></div></td></tr>
      <?php else: ?>
      <?php foreach ($orders as $o):
        $itemCnt = $db->prepare("SELECT COUNT(*) FROM order_items WHERE order_id=?"); $itemCnt->execute([$o['id']]); $cnt = $itemCnt->fetchColumn();
      ?>
      <tr id="orow-<?= $o['id'] ?>">
        <td><a href="view.php?id=<?= $o['id'] ?>" class="text-pink fw-600"><?= h($o['order_number']) ?></a></td>
        <td>
          <div class="fw-600"><?= h($o['cname']??'Guest') ?></div>
          <div class="text-muted" style="font-size:.7rem"><?= h($o['shipping_email']??'') ?></div>
        </td>
        <td><?= $cnt ?></td>
        <td class="fw-600 text-pink"><?= formatPrice($o['total']) ?></td>
        <td style="font-size:.78rem"><?= h($o['payment_method']) ?></td>
        <td style="font-size:.78rem"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
        <td>
          <select class="form-control" style="padding:4px 8px;font-size:.75rem;width:auto" onchange="quickStatus(<?= $o['id'] ?>,this.value,this)">
            <?php foreach (['pending','processing','shipped','delivered','cancelled'] as $st): ?>
            <option value="<?= $st ?>" <?= $o['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td>
          <div class="action-btns">
            <a href="view.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="View">👁</a>
            <button onclick="delOrder(<?= $o['id'] ?>)" class="btn btn-danger btn-sm btn-icon" title="Delete">🗑</button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages>1): ?>
  <div class="card-footer">
    <div class="pagi">
      <?php for($i=1;$i<=$pages;$i++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="pagi-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function quickStatus(id, status, sel) {
  const oldCls = sel.className;
  updateStatus(ADMIN_URL + '/orders/index.php', {action:'update_status', id, status});
}
function delOrder(id) {
  if (!confirmDelete('Delete this order?')) return;
  updateStatus(ADMIN_URL + '/orders/index.php', {action:'delete', id}, () => {
    document.getElementById('orow-' + id)?.remove();
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
