<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'FAQ Management';
$breadcrumb = ['FAQs' => null];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aVerifyCsrf($_POST['csrf']??'')) { aFlash('error','Invalid request'); aRedirect('faqs/'); }
    $action = $_POST['action']??'';

    if ($action === 'save') {
        $id   = (int)($_POST['id']??0);
        $q    = trim($_POST['question']??'');
        $a    = trim($_POST['answer']??'');
        $cat  = trim($_POST['category']??'General');
        $sort = (int)($_POST['sort_order']??0);
        $act  = isset($_POST['is_active'])?1:0;
        if (!$q||!$a) { aFlash('error','Question and answer are required'); aRedirect('faqs/'); }
        if ($id) {
            $db->prepare("UPDATE faqs SET question=?,answer=?,category=?,sort_order=?,is_active=? WHERE id=?")->execute([$q,$a,$cat,$sort,$act,$id]);
            aFlash('success','FAQ updated');
        } else {
            $db->prepare("INSERT INTO faqs(question,answer,category,sort_order,is_active) VALUES(?,?,?,?,?)")->execute([$q,$a,$cat,$sort,$act]);
            aFlash('success','FAQ added');
        }
    } elseif ($action === 'delete') {
        $db->prepare("DELETE FROM faqs WHERE id=?")->execute([(int)$_POST['id']]);
        aFlash('success','FAQ deleted');
    } elseif ($action === 'toggle') {
        $db->prepare("UPDATE faqs SET is_active=NOT is_active WHERE id=?")->execute([(int)$_POST['id']]);
        aFlash('success','FAQ status updated');
    }
    aRedirect('faqs/');
}

$faqs = $db->query("SELECT * FROM faqs ORDER BY category,sort_order,id")->fetchAll();
$editFaq = null;
if (isset($_GET['edit'])) { foreach ($faqs as $f) { if ($f['id']==(int)$_GET['edit']) { $editFaq=$f; break; } } }
$cats = array_unique(array_column($faqs,'category'));
if (!in_array('General',$cats)) $cats[]='General';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-2" style="gap:20px;align-items:start">
  <!-- Form -->
  <div class="card">
    <div class="card-header"><span class="card-title"><?= $editFaq ? 'Edit FAQ' : 'Add New FAQ' ?></span>
      <?php if ($editFaq): ?><a href="<?= ADMIN_URL ?>/faqs/" class="btn btn-outline btn-sm">Cancel</a><?php endif; ?>
    </div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
        <input type="hidden" name="action" value="save">
        <?php if ($editFaq): ?><input type="hidden" name="id" value="<?= $editFaq['id'] ?>"><?php endif; ?>
        <div class="form-group"><label class="form-label">Question <span class="req">*</span></label><textarea name="question" class="form-control" rows="2" required><?= h($editFaq['question']??'') ?></textarea></div>
        <div class="form-group"><label class="form-label">Answer <span class="req">*</span></label><textarea name="answer" class="form-control" rows="4" required><?= h($editFaq['answer']??'') ?></textarea></div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">Category</label>
            <input type="text" name="category" class="form-control" list="catList" value="<?= h($editFaq['category']??'General') ?>">
            <datalist id="catList"><?php foreach ($cats as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="form-group"><label class="form-label">Sort Order</label><input type="number" name="sort_order" class="form-control" value="<?= h($editFaq['sort_order']??0) ?>" min="0"></div>
        </div>
        <label class="form-check mb-16"><input type="checkbox" name="is_active" value="1" <?= ($editFaq['is_active']??1)?'checked':'' ?>> Active (visible on website)</label>
        <button type="submit" class="btn btn-primary btn-block"><?= $editFaq ? '💾 Update FAQ' : '➕ Add FAQ' ?></button>
      </form>
    </div>
  </div>

  <!-- FAQ List -->
  <div class="card">
    <div class="card-header"><span class="card-title">All FAQs (<?= count($faqs) ?>)</span></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Question</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($faqs)): ?>
        <tr><td colspan="4"><div class="empty-state"><div class="ei">❓</div><h3>No FAQs yet</h3></div></td></tr>
        <?php else: ?>
        <?php foreach ($faqs as $faq): ?>
        <tr>
          <td style="max-width:220px"><div style="font-size:.82rem;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="<?= h($faq['question']) ?>"><?= h(substr($faq['question'],0,60)).(strlen($faq['question'])>60?'…':'') ?></div></td>
          <td><span class="badge badge-pending"><?= h($faq['category']) ?></span></td>
          <td><span class="badge <?= $faq['is_active']?'badge-active':'badge-inactive' ?>"><?= $faq['is_active']?'Active':'Hidden' ?></span></td>
          <td>
            <div class="action-btns">
              <a href="?edit=<?= $faq['id'] ?>" class="btn btn-outline btn-sm btn-icon">✏️</a>
              <form method="POST" style="display:inline"><input type="hidden" name="csrf" value="<?= aCsrf() ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $faq['id'] ?>"><button type="submit" class="btn btn-outline btn-sm btn-icon" title="Toggle"><?= $faq['is_active']?'👁':'🙈' ?></button></form>
              <form method="POST" style="display:inline" onsubmit="return confirmDelete()"><input type="hidden" name="csrf" value="<?= aCsrf() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $faq['id'] ?>"><button type="submit" class="btn btn-danger btn-sm btn-icon">🗑</button></form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
