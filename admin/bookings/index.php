<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Appointments';
$breadcrumb = ['Appointments' => null];

// AJAX status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if (!aVerifyCsrf($_POST['csrf']??'')) { echo json_encode(['success'=>false,'msg'=>'Invalid CSRF']); exit; }
    $bid = (int)($_POST['id']??0);
    if ($_POST['action'] === 'update_status') {
        $st = $_POST['status']??'';
        $allowed = ['pending','confirmed','completed','cancelled','no_show'];
        if (in_array($st,$allowed)) {
            $db->prepare("UPDATE appointments SET status=? WHERE id=?")->execute([$st,$bid]);
            echo json_encode(['success'=>true,'msg'=>'Status updated to '.ucfirst($st)]);
        }
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM appointments WHERE id=?")->execute([$bid]);
        echo json_encode(['success'=>true,'msg'=>'Booking deleted']);
    }
    exit;
}

// Filters
$search = trim($_GET['q']??'');
$status = $_GET['status']??'';
$date   = $_GET['date']??'';
$page   = max(1,(int)($_GET['page']??1));
$perPage = 20;

$where=['1=1']; $params=[];
if ($search) { $where[]="(a.customer_name LIKE ? OR a.customer_email LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; }
if ($status) { $where[]="a.status=?"; $params[]=$status; }
if ($date)   { $where[]="a.appointment_date=?"; $params[]=$date; }
$whereStr=implode(' AND ',$where);

$countStmt=$db->prepare("SELECT COUNT(*) FROM appointments a WHERE $whereStr"); $countStmt->execute($params); $total=(int)$countStmt->fetchColumn();
['pages'=>$pages,'page'=>$page,'offset'=>$offset]=paginate($total,$perPage,$page,'');

$stmt=$db->prepare("SELECT a.*,t.name t_name FROM appointments a LEFT JOIN treatments t ON a.treatment_id=t.id WHERE $whereStr ORDER BY a.appointment_date DESC,a.appointment_time DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params); $bookings=$stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between mb-16">
  <div style="font-size:.83rem;color:var(--text-lt)"><?= $total ?> total appointments</div>
  <button class="export-btn" onclick="location.href='<?= ADMIN_URL ?>/ajax/export.php?type=bookings'">📥 Export CSV</button>
</div>

<div class="card mb-16">
  <div class="card-body" style="padding:14px 20px">
    <form method="GET" class="filters">
      <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search client name, email…">
      <input type="date" name="date" value="<?= h($date) ?>" class="form-control" style="width:auto">
      <select name="status" class="form-control" style="width:auto">
        <option value="">All Statuses</option>
        <?php foreach (['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
        <option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$st)) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <?php if ($search||$status||$date): ?><a href="<?= ADMIN_URL ?>/bookings/" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Client</th><th>Treatment</th><th>Date</th><th>Time</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($bookings)): ?>
      <tr><td colspan="7"><div class="empty-state"><div class="ei">📅</div><h3>No appointments found</h3></div></td></tr>
      <?php else: ?>
      <?php foreach ($bookings as $b): ?>
      <tr id="brow-<?= $b['id'] ?>">
        <td>
          <div class="fw-600"><?= h($b['customer_name']) ?></div>
          <div class="text-muted" style="font-size:.7rem"><?= h($b['customer_email']) ?></div>
          <div class="text-muted" style="font-size:.7rem"><?= h($b['customer_phone']??'') ?></div>
        </td>
        <td><?= h($b['t_name']??'—') ?></td>
        <td class="fw-600"><?= date('D M d, Y', strtotime($b['appointment_date'])) ?></td>
        <td><?= date('g:i A', strtotime($b['appointment_time'])) ?></td>
        <td class="text-pink fw-600"><?= formatPrice($b['total_price']??0) ?></td>
        <td>
          <select class="form-control" style="padding:4px 8px;font-size:.73rem;width:auto" onchange="quickBookStatus(<?= $b['id'] ?>,this.value)">
            <?php foreach (['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
            <option value="<?= $st ?>" <?= $b['status']===$st?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$st)) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td>
          <div class="action-btns">
            <a href="view.php?id=<?= $b['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="View">👁</a>
            <button onclick="delBooking(<?= $b['id'] ?>)" class="btn btn-danger btn-sm btn-icon" title="Delete">🗑</button>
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
function quickBookStatus(id, status) {
  updateStatus(ADMIN_URL + '/bookings/index.php', {action:'update_status', id, status});
}
function delBooking(id) {
  if (!confirmDelete('Delete this appointment?')) return;
  updateStatus(ADMIN_URL + '/bookings/index.php', {action:'delete', id}, () => {
    document.getElementById('brow-' + id)?.remove();
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
