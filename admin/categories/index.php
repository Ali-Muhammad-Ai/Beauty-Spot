<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Categories';
$breadcrumb = ['Categories' => null];

// Handle all POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aVerifyCsrf($_POST['csrf']??'')) { aFlash('error','Invalid request'); aRedirect('categories/'); }
    $action = $_POST['action']??'';
    $type   = $_POST['type']??'product'; // product | treatment

    if ($action === 'save') {
        $id   = (int)($_POST['id']??0);
        $name = trim($_POST['name']??'');
        $desc = trim($_POST['description']??'');
        $sort = (int)($_POST['sort_order']??0);
        $act  = isset($_POST['is_active'])?1:0;
        if (!$name) { aFlash('error','Category name required'); aRedirect('categories/'); }
        $slug = generateSlug($name);

        if ($type === 'treatment') {
            if ($id) { $db->prepare("UPDATE treatment_categories SET name=?,slug=?,is_active=? WHERE id=?")->execute([$name,$slug,$act,$id]); }
            else     { $db->prepare("INSERT INTO treatment_categories(name,slug,is_active) VALUES(?,?,?)")->execute([$name,$slug,$act]); }
        } else {
            if ($id) { $db->prepare("UPDATE categories SET name=?,slug=?,description=?,sort_order=?,is_active=? WHERE id=?")->execute([$name,$slug,$desc,$sort,$act,$id]); }
            else     { $db->prepare("INSERT INTO categories(name,slug,description,sort_order,is_active) VALUES(?,?,?,?,?)")->execute([$name,$slug,$desc,$sort,$act]); }
        }
        aFlash('success', ($id?'Updated':'Added').' category successfully');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id']??0);
        if ($type === 'treatment') $db->prepare("DELETE FROM treatment_categories WHERE id=?")->execute([$id]);
        else $db->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        aFlash('success','Category deleted');
    }
    aRedirect('categories/');
}

$prodCats  = $db->query("SELECT c.*,(SELECT COUNT(*) FROM products WHERE category_id=c.id) prod_count FROM categories c ORDER BY sort_order,name")->fetchAll();
$treatCats = $db->query("SELECT tc.*,(SELECT COUNT(*) FROM treatments WHERE category_id=tc.id) treat_count FROM treatment_categories tc ORDER BY name")->fetchAll();

// Edit prefill
$editProd = $editTreat = null;
if (isset($_GET['edit_prod']))  { foreach ($prodCats  as $c) { if ($c['id']==(int)$_GET['edit_prod'])  { $editProd=$c;  break; } } }
if (isset($_GET['edit_treat'])) { foreach ($treatCats as $c) { if ($c['id']==(int)$_GET['edit_treat']) { $editTreat=$c; break; } } }

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid-2" style="gap:20px;align-items:start">

  <!-- Product Categories -->
  <div>
    <div class="card">
      <div class="card-header">
        <span class="card-title">Product Categories</span>
        <?php if ($editProd): ?><a href="<?= ADMIN_URL ?>/categories/" class="btn btn-outline btn-sm">Cancel Edit</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="type" value="product">
          <?php if ($editProd): ?><input type="hidden" name="id" value="<?= $editProd['id'] ?>"><?php endif; ?>
          <div class="form-group"><label class="form-label">Category Name <span class="req">*</span></label><input type="text" name="name" class="form-control" required value="<?= h($editProd['name']??'') ?>" placeholder="e.g. Skincare"></div>
          <div class="form-group"><label class="form-label">Description</label><input type="text" name="description" class="form-control" value="<?= h($editProd['description']??'') ?>" placeholder="Brief description"></div>
          <div class="form-row form-row-2">
            <div class="form-group"><label class="form-label">Sort Order</label><input type="number" name="sort_order" class="form-control" value="<?= h($editProd['sort_order']??0) ?>" min="0"></div>
            <div class="form-group" style="padding-top:22px"><label class="form-check"><input type="checkbox" name="is_active" value="1" <?= ($editProd['is_active']??1)?'checked':'' ?>> Active</label></div>
          </div>
          <button type="submit" class="btn btn-primary btn-block"><?= $editProd ? '💾 Update' : '➕ Add' ?> Product Category</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">Product Categories (<?= count($prodCats) ?>)</span></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Name</th><th>Products</th><th>Sort</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php if (empty($prodCats)): ?><tr><td colspan="5"><div class="empty-state"><div class="ei">🏷️</div><h3>No categories</h3></div></td></tr>
          <?php else: ?>
          <?php foreach ($prodCats as $c): ?>
          <tr>
            <td class="fw-600"><?= h($c['name']) ?></td>
            <td><?= $c['prod_count'] ?></td>
            <td><?= $c['sort_order'] ?></td>
            <td><span class="badge <?= $c['is_active']?'badge-active':'badge-inactive' ?>"><?= $c['is_active']?'Active':'Inactive' ?></span></td>
            <td>
              <div class="action-btns">
                <a href="?edit_prod=<?= $c['id'] ?>" class="btn btn-outline btn-sm btn-icon">✏️</a>
                <?php if ($c['prod_count'] == 0): ?>
                <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
                  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="type" value="product">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm btn-icon">🗑</button>
                </form>
                <?php else: ?>
                <button class="btn btn-danger btn-sm btn-icon" disabled title="Has products" style="opacity:.4">🗑</button>
                <?php endif; ?>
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

  <!-- Treatment Categories -->
  <div>
    <div class="card">
      <div class="card-header">
        <span class="card-title">Treatment Categories</span>
        <?php if ($editTreat): ?><a href="<?= ADMIN_URL ?>/categories/" class="btn btn-outline btn-sm">Cancel Edit</a><?php endif; ?>
      </div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="type" value="treatment">
          <?php if ($editTreat): ?><input type="hidden" name="id" value="<?= $editTreat['id'] ?>"><?php endif; ?>
          <div class="form-group"><label class="form-label">Category Name <span class="req">*</span></label><input type="text" name="name" class="form-control" required value="<?= h($editTreat['name']??'') ?>" placeholder="e.g. Facial Treatments"></div>
          <div class="form-group" style="padding-top:4px"><label class="form-check"><input type="checkbox" name="is_active" value="1" <?= ($editTreat['is_active']??1)?'checked':'' ?>> Active</label></div>
          <button type="submit" class="btn btn-primary btn-block" style="margin-top:10px"><?= $editTreat ? '💾 Update' : '➕ Add' ?> Treatment Category</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title">Treatment Categories (<?= count($treatCats) ?>)</span></div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Name</th><th>Treatments</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
          <?php if (empty($treatCats)): ?><tr><td colspan="4"><div class="empty-state"><div class="ei">💆</div><h3>No categories</h3></div></td></tr>
          <?php else: ?>
          <?php foreach ($treatCats as $c): ?>
          <tr>
            <td class="fw-600"><?= h($c['name']) ?></td>
            <td><?= $c['treat_count'] ?></td>
            <td><span class="badge <?= $c['is_active']?'badge-active':'badge-inactive' ?>"><?= $c['is_active']?'Active':'Inactive' ?></span></td>
            <td>
              <div class="action-btns">
                <a href="?edit_treat=<?= $c['id'] ?>" class="btn btn-outline btn-sm btn-icon">✏️</a>
                <?php if ($c['treat_count'] == 0): ?>
                <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
                  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="type" value="treatment">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm btn-icon">🗑</button>
                </form>
                <?php else: ?>
                <button class="btn btn-danger btn-sm btn-icon" disabled title="Has treatments" style="opacity:.4">🗑</button>
                <?php endif; ?>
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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
