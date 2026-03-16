<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Customers';
$breadcrumb = ['Customers' => null];

// AJAX delete
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete') {
    header('Content-Type: application/json');
    if (!aVerifyCsrf($_POST['csrf']??'')) { echo json_encode(['success'=>false,'msg'=>'Invalid CSRF']); exit; }
    $db->prepare("DELETE FROM customers WHERE id=?")->execute([(int)$_POST['id']]);
    echo json_encode(['success'=>true,'msg'=>'Customer deleted']); exit;
}

$search = trim($_GET['q']??'');
$page   = max(1,(int)($_GET['page']??1));
$perPage = 20;

$where=['1=1']; $params=[];
if ($search) { $where[]="(CONCAT(c.first_name,' ',c.last_name) LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)"; $like="%$search%"; $params=[$like,$like,$like]; }
$whereStr=implode(' AND ',$where);

$countStmt=$db->prepare("SELECT COUNT(*) FROM customers c WHERE $whereStr"); $countStmt->execute($params); $total=(int)$countStmt->fetchColumn();
['pages'=>$pages,'page'=>$page,'offset'=>$offset]=paginate($total,$perPage,$page,'');

$stmt=$db->prepare("SELECT c.*,COUNT(DISTINCT o.id) order_count,COALESCE(SUM(o.total),0) total_spent FROM customers c LEFT JOIN orders o ON c.id=o.customer_id WHERE $whereStr GROUP BY c.id ORDER BY c.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params); $customers=$stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card mb-16"><div class="card-body" style="padding:14px 20px">
  <form method="GET" class="filters">
    <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search name, email, phone…">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?><a href="<?= ADMIN_URL ?>/customers/" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
    <span class="text-muted" style="font-size:.78rem"><?= $total ?> customers</span>
  </form>
</div></div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Customer</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($customers)): ?>
      <tr><td colspan="6"><div class="empty-state"><div class="ei">👥</div><h3>No customers yet</h3></div></td></tr>
      <?php else: ?>
      <?php foreach ($customers as $c): ?>
      <tr id="crow-<?= $c['id'] ?>">
        <td>
          <div style="display:flex;align-items:center;gap:9px">
            <div style="width:34px;height:34px;border-radius:50%;background:var(--pink-soft);display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:700;color:var(--pink-dark);flex-shrink:0">
              <?= strtoupper(substr($c['first_name'],0,1).substr($c['last_name'],0,1)) ?>
            </div>
            <div>
              <div class="fw-600"><?= h($c['first_name'].' '.$c['last_name']) ?></div>
              <div class="text-muted" style="font-size:.7rem"><?= h($c['email']) ?></div>
            </div>
          </div>
        </td>
        <td class="text-muted"><?= h($c['phone']??'—') ?></td>
        <td><span class="fw-600"><?= $c['order_count'] ?></span></td>
        <td class="text-pink fw-600"><?= formatPrice($c['total_spent']) ?></td>
        <td class="text-muted" style="font-size:.78rem"><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
        <td>
          <div class="action-btns">
            <a href="view.php?id=<?= $c['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="View">👁</a>
            <button onclick="delCustomer(<?= $c['id'] ?>)" class="btn btn-danger btn-sm btn-icon" title="Delete">🗑</button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages>1): ?>
  <div class="card-footer"><div class="pagi">
    <?php for($i=1;$i<=$pages;$i++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="pagi-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
  </div></div>
  <?php endif; ?>
</div>

<script>
function delCustomer(id) {
  if (!confirmDelete('Delete this customer and all their data?')) return;
  updateStatus(ADMIN_URL + '/customers/index.php', {action:'delete', id}, () => {
    document.getElementById('crow-' + id)?.remove();
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
