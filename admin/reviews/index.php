<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Reviews & Testimonials';
$breadcrumb = ['Reviews' => null];

// AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if (!aVerifyCsrf($_POST['csrf']??'')) { echo json_encode(['success'=>false,'msg'=>'Invalid CSRF']); exit; }
    $rid = (int)($_POST['id']??0);
    $action = $_POST['action'];
    if (in_array($action, ['approve','reject','delete'])) {
        if ($action === 'delete') {
            $db->prepare("DELETE FROM reviews WHERE id=?")->execute([$rid]);
        } else {
            $st = $action === 'approve' ? 'approved' : 'rejected';
            $db->prepare("UPDATE reviews SET status=? WHERE id=?")->execute([$st,$rid]);
        }
        echo json_encode(['success'=>true,'msg'=>ucfirst($action).'d successfully']);
    }
    exit;
}

$status = $_GET['status']??'';
$page   = max(1,(int)($_GET['page']??1));
$perPage = 20;

$where=['1=1']; $params=[];
if ($status) { $where[]="r.status=?"; $params[]=$status; }
$whereStr=implode(' AND ',$where);

$countStmt=$db->prepare("SELECT COUNT(*) FROM reviews r WHERE $whereStr"); $countStmt->execute($params); $total=(int)$countStmt->fetchColumn();
['pages'=>$pages,'page'=>$page,'offset'=>$offset]=paginate($total,$perPage,$page,'');

$stmt=$db->prepare("SELECT r.* FROM reviews r WHERE $whereStr ORDER BY r.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params); $reviews=$stmt->fetchAll();

$counts = [
    'all'      => $db->query("SELECT COUNT(*) FROM reviews")->fetchColumn(),
    'pending'  => $db->query("SELECT COUNT(*) FROM reviews WHERE status='pending'")->fetchColumn(),
    'approved' => $db->query("SELECT COUNT(*) FROM reviews WHERE status='approved'")->fetchColumn(),
    'rejected' => $db->query("SELECT COUNT(*) FROM reviews WHERE status='rejected'")->fetchColumn(),
];

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Status tab filters -->
<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
  <?php foreach ([''=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k=>$l): ?>
  <a href="?status=<?= $k ?>" class="btn <?= $status===$k?'btn-primary':'btn-outline' ?> btn-sm">
    <?= $l ?> <span style="background:rgba(255,255,255,.25);border-radius:var(--pill);padding:1px 7px;font-size:.67rem;margin-left:4px"><?= $counts[$k?:'all'] ?></span>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <?php if (empty($reviews)): ?>
  <div class="card-body"><div class="empty-state"><div class="ei">⭐</div><h3>No reviews found</h3></div></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Reviewer</th><th>Product</th><th>Rating</th><th>Review</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($reviews as $r): ?>
      <tr id="rrow-<?= $r['id'] ?>">
        <td>
          <div class="fw-600"><?= h($r['customer_name']??'Anonymous') ?></div>
        </td>
        <td style="font-size:.78rem;color:var(--text-mid)"><?= h($r['product_name']??'General') ?></td>
        <td>
          <span class="star-gold"><?= str_repeat('★',(int)$r['rating']) ?></span>
          <span style="color:var(--cream-mid)"><?= str_repeat('★',5-(int)$r['rating']) ?></span>
          <span style="font-size:.7rem;color:var(--text-lt);margin-left:3px"><?= $r['rating'] ?>/5</span>
        </td>
        <td style="max-width:260px">
          <div style="font-size:.81rem;color:var(--text-mid);font-style:italic;line-height:1.5">
            "<?= h(mb_substr($r['message']??'',0,100)).(mb_strlen($r['message']??'')>100?'…':'') ?>"
          </div>
        </td>
        <td style="font-size:.75rem;color:var(--text-lt)"><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
        <td>
          <span class="badge badge-<?= $r['status'] ?>" id="rbadge-<?= $r['id'] ?>"><?= ucfirst($r['status']) ?></span>
        </td>
        <td>
          <div class="action-btns">
            <?php if ($r['status'] !== 'approved'): ?>
            <button onclick="reviewAction(<?= $r['id'] ?>,'approve')" class="btn btn-success btn-sm btn-icon" title="Approve">✓</button>
            <?php endif; ?>
            <?php if ($r['status'] !== 'rejected'): ?>
            <button onclick="reviewAction(<?= $r['id'] ?>,'reject')" class="btn btn-outline btn-sm btn-icon" title="Reject">✗</button>
            <?php endif; ?>
            <button onclick="reviewAction(<?= $r['id'] ?>,'delete')" class="btn btn-danger btn-sm btn-icon" title="Delete">🗑</button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages>1): ?>
  <div class="card-footer"><div class="pagi">
    <?php for($i=1;$i<=$pages;$i++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="pagi-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
  </div></div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<script>
function reviewAction(id, action) {
  if (action === 'delete' && !confirmDelete('Delete this review?')) return;
  updateStatus(ADMIN_URL + '/reviews/index.php', {action, id}, d => {
    if (action === 'delete') {
      document.getElementById('rrow-' + id)?.remove();
    } else {
      const badge = document.getElementById('rbadge-' + id);
      if (badge) {
        badge.className = 'badge badge-' + (action === 'approve' ? 'approved' : 'rejected');
        badge.textContent = action === 'approve' ? 'Approved' : 'Rejected';
      }
    }
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
