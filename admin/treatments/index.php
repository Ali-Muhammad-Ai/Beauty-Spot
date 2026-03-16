<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Treatments';
$breadcrumb = ['Treatments' => null];

// AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if (!aVerifyCsrf($_POST['csrf']??'')) { echo json_encode(['success'=>false,'msg'=>'Invalid CSRF']); exit; }
    $tid = (int)($_POST['id']??0);
    if ($_POST['action'] === 'toggle_active') {
        $db->prepare("UPDATE treatments SET is_active=NOT is_active WHERE id=?")->execute([$tid]);
        echo json_encode(['success'=>true,'msg'=>'Updated']);
    } elseif ($_POST['action'] === 'toggle_featured') {
        $db->prepare("UPDATE treatments SET is_featured=NOT is_featured WHERE id=?")->execute([$tid]);
        echo json_encode(['success'=>true,'msg'=>'Updated']);
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM treatments WHERE id=?")->execute([$tid]);
        echo json_encode(['success'=>true,'msg'=>'Treatment deleted']);
    }
    exit;
}

$search = trim($_GET['q']??'');
$catId  = (int)($_GET['cat']??0);
$page   = max(1,(int)($_GET['page']??1));
$perPage = 15;

$where=['1=1']; $params=[];
if ($search) { $where[]="t.name LIKE ?"; $params[]="%$search%"; }
if ($catId)  { $where[]="t.category_id=?"; $params[]=$catId; }
$whereStr=implode(' AND ',$where);

$countStmt=$db->prepare("SELECT COUNT(*) FROM treatments t WHERE $whereStr"); $countStmt->execute($params); $total=(int)$countStmt->fetchColumn();
['pages'=>$pages,'page'=>$page,'offset'=>$offset]=paginate($total,$perPage,$page,'');
$stmt=$db->prepare("SELECT t.*,tc.name cat_name FROM treatments t LEFT JOIN treatment_categories tc ON t.category_id=tc.id WHERE $whereStr ORDER BY t.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params); $treatments=$stmt->fetchAll();
$tCats=$db->query("SELECT * FROM treatment_categories WHERE is_active=1 ORDER BY name")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between mb-16">
  <div class="flex gap-10">
    <a href="<?= ADMIN_URL ?>/treatments/add.php" class="btn btn-primary">➕ Add Treatment</a>
  </div>
</div>

<div class="card mb-16"><div class="card-body" style="padding:14px 20px">
  <form method="GET" class="filters">
    <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search treatments…">
    <select name="cat" class="form-control" style="width:auto">
      <option value="">All Categories</option>
      <?php foreach ($tCats as $c): ?><option value="<?= $c['id'] ?>" <?= $catId===$c['id']?'selected':'' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <?php if ($search||$catId): ?><a href="<?= ADMIN_URL ?>/treatments/" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
    <span class="text-muted" style="font-size:.78rem"><?= $total ?> treatments</span>
  </form>
</div></div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table" id="treatTable">
      <thead><tr><th style="width:48px"></th><th>Treatment</th><th>Category</th><th>Duration</th><th>Price</th><th>Status</th><th>Featured</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($treatments)): ?>
      <tr><td colspan="8"><div class="empty-state"><div class="ei">💆</div><h3>No treatments found</h3><a href="add.php" class="btn btn-primary btn-sm">Add First Treatment</a></div></td></tr>
      <?php else: ?>
      <?php foreach ($treatments as $t): ?>
      <tr id="trow-<?= $t['id'] ?>">
        <td><?php if (!empty($t['image'])): ?><img src="<?= UPLOADS_URL.h($t['image']) ?>" class="thumb" alt=""><?php else: ?><div class="no-img">💆</div><?php endif; ?></td>
        <td>
          <div class="fw-600"><?= h($t['name']) ?></div>
          <div class="text-muted" style="font-size:.7rem"><?= h(substr($t['short_description']??'',0,55)) ?></div>
        </td>
        <td><?= h($t['cat_name']??'—') ?></td>
        <td><?= $t['duration_minutes'] ?> min</td>
        <td class="fw-600 text-pink"><?= formatPrice($t['price']) ?></td>
        <td>
          <button onclick="toggleT(<?= $t['id'] ?>,'toggle_active',this)" class="badge <?= $t['is_active']?'badge-active':'badge-inactive' ?>" style="cursor:pointer;border:none">
            <?= $t['is_active']?'Active':'Inactive' ?>
          </button>
        </td>
        <td>
          <button onclick="toggleT(<?= $t['id'] ?>,'toggle_featured',this)" class="badge <?= $t['is_featured']?'badge-featured':'badge-inactive' ?>" style="cursor:pointer;border:none">
            <?= $t['is_featured']?'⭐ Yes':'No' ?>
          </button>
        </td>
        <td>
          <div class="action-btns">
            <a href="add.php?edit=<?= $t['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="Edit">✏️</a>
            <button onclick="delTreatment(<?= $t['id'] ?>)" class="btn btn-danger btn-sm btn-icon" title="Delete">🗑</button>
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
function toggleT(id, action, btn) {
  updateStatus(ADMIN_URL + '/treatments/index.php', {action, id}, () => {
    if (action === 'toggle_active') {
      const on = btn.classList.contains('badge-inactive');
      btn.className = 'badge ' + (on ? 'badge-active' : 'badge-inactive');
      btn.textContent = on ? 'Active' : 'Inactive';
    } else {
      const on = btn.classList.contains('badge-inactive');
      btn.className = 'badge ' + (on ? 'badge-featured' : 'badge-inactive');
      btn.textContent = on ? '⭐ Yes' : 'No';
    }
  });
}
function delTreatment(id) {
  if (!confirmDelete('Delete this treatment?')) return;
  updateStatus(ADMIN_URL + '/treatments/index.php', {action:'delete', id}, () => {
    document.getElementById('trow-' + id)?.remove();
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
