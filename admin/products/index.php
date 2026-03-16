<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Products';
$breadcrumb = ['Products' => null];

// Filters
$search = trim($_GET['q'] ?? '');
$catId  = (int)($_GET['cat'] ?? 0);
$filter = $_GET['filter'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

// Handle quick toggle active/featured via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if (!aVerifyCsrf($_POST['csrf'] ?? '')) { echo json_encode(['success'=>false,'msg'=>'Invalid CSRF']); exit; }
    $pid = (int)($_POST['id'] ?? 0);
    if ($_POST['action'] === 'toggle_active') {
        $db->prepare("UPDATE products SET is_active = NOT is_active WHERE id=?")->execute([$pid]);
    } elseif ($_POST['action'] === 'toggle_featured') {
        $db->prepare("UPDATE products SET is_featured = NOT is_featured WHERE id=?")->execute([$pid]);
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM products WHERE id=?")->execute([$pid]);
        echo json_encode(['success'=>true,'msg'=>'Product deleted']); exit;
    }
    echo json_encode(['success'=>true,'msg'=>'Updated']); exit;
}

// Build query
$where = ['1=1']; $params = [];
if ($search)    { $where[] = "(p.name LIKE ? OR p.sku LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($catId)     { $where[] = "p.category_id=?";  $params[] = $catId; }
if ($filter === 'low_stock') { $where[] = "p.stock_qty<=5"; }
if ($filter === 'inactive')  { $where[] = "p.is_active=0"; }
if ($filter === 'featured')  { $where[] = "p.is_featured=1"; }
$whereStr = implode(' AND ', $where);

$total = (int)$db->prepare("SELECT COUNT(*) FROM products p WHERE $whereStr")->execute($params) ? $db->prepare("SELECT COUNT(*) FROM products p WHERE $whereStr")->execute($params) : 0;
$countStmt = $db->prepare("SELECT COUNT(*) FROM products p WHERE $whereStr"); $countStmt->execute($params); $total = (int)$countStmt->fetchColumn();
['pages'=>$pages,'page'=>$page,'offset'=>$offset] = paginate($total, $perPage, $page, '');

$stmt = $db->prepare("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE $whereStr ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();

$cats = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between mb-16">
  <div class="flex gap-10">
    <a href="<?= ADMIN_URL ?>/products/add.php" class="btn btn-primary">➕ Add Product</a>
    <a href="<?= ADMIN_URL ?>/categories/" class="btn btn-outline">🏷️ Categories</a>
  </div>
  <div class="flex gap-10">
    <button class="export-btn" onclick="exportProducts()">📥 Export CSV</button>
  </div>
</div>

<!-- Filters -->
<div class="card mb-16">
  <div class="card-body" style="padding:14px 20px">
    <form method="GET" class="filters">
      <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search products, SKU…">
      <select name="cat" class="form-control" style="width:auto">
        <option value="">All Categories</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $catId===$c['id']?'selected':'' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
      </select>
      <select name="filter" class="form-control" style="width:auto">
        <option value="">All Products</option>
        <option value="low_stock" <?= $filter==='low_stock'?'selected':'' ?>>⚠ Low Stock</option>
        <option value="inactive"  <?= $filter==='inactive'?'selected':'' ?>>Inactive</option>
        <option value="featured"  <?= $filter==='featured'?'selected':'' ?>>Featured</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
      <?php if ($search||$catId||$filter): ?><a href="<?= ADMIN_URL ?>/products/" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
      <span class="text-muted" style="margin-left:4px;font-size:.78rem"><?= $total ?> products</span>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data-table" id="prodTable">
      <thead>
        <tr>
          <th style="width:48px"></th>
          <th>Product</th>
          <th>Category</th>
          <th>Price</th>
          <th>Stock</th>
          <th>Status</th>
          <th>Featured</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($products)): ?>
      <tr><td colspan="8"><div class="empty-state"><div class="ei">💄</div><h3>No products found</h3><a href="add.php" class="btn btn-primary btn-sm">Add First Product</a></div></td></tr>
      <?php else: ?>
      <?php foreach ($products as $p): ?>
      <tr id="prow-<?= $p['id'] ?>" class="<?= $p['stock_qty']<=5&&$p['is_active']?'highlight-row':'' ?>">
        <td>
          <?php if (!empty($p['image'])): ?>
          <img src="<?= UPLOADS_URL . h($p['image']) ?>" class="thumb" alt="">
          <?php else: ?><div class="no-img">🌸</div><?php endif; ?>
        </td>
        <td>
          <div class="fw-600"><?= h($p['name']) ?></div>
          <div class="text-muted" style="font-size:.7rem"><?= h($p['sku']??'—') ?></div>
        </td>
        <td><?= h($p['cat_name']??'—') ?></td>
        <td>
          <div class="fw-600 text-pink"><?= formatPrice(!empty($p['sale_price'])&&$p['sale_price']<$p['price'] ? $p['sale_price'] : $p['price']) ?></div>
          <?php if (!empty($p['sale_price'])&&$p['sale_price']<$p['price']): ?><div class="text-muted" style="font-size:.7rem;text-decoration:line-through"><?= formatPrice($p['price']) ?></div><?php endif; ?>
        </td>
        <td><span class="<?= $p['stock_qty']<=5?'low-stock':'' ?>"><?= $p['stock_qty'] ?></span></td>
        <td>
          <button onclick="toggleField(<?= $p['id'] ?>,'toggle_active',this)" class="badge <?= $p['is_active']?'badge-active':'badge-inactive' ?>" style="cursor:pointer;border:none">
            <?= $p['is_active']?'Active':'Inactive' ?>
          </button>
        </td>
        <td>
          <button onclick="toggleField(<?= $p['id'] ?>,'toggle_featured',this)" class="badge <?= $p['is_featured']?'badge-featured':'badge-inactive' ?>" style="cursor:pointer;border:none">
            <?= $p['is_featured']?'⭐ Yes':'No' ?>
          </button>
        </td>
        <td>
          <div class="action-btns">
            <a href="add.php?edit=<?= $p['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="Edit">✏️</a>
            <button onclick="delProduct(<?= $p['id'] ?>)" class="btn btn-danger btn-sm btn-icon" title="Delete">🗑</button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pages > 1): ?>
  <div class="card-footer">
    <div class="pagi">
      <?php for ($i=1;$i<=$pages;$i++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="pagi-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function toggleField(id, action, btn) {
  updateStatus(ADMIN_URL + '/products/index.php', {action, id}, d => {
    if (action === 'toggle_active') {
      const isActive = btn.classList.contains('badge-inactive');
      btn.className = 'badge ' + (isActive ? 'badge-active' : 'badge-inactive');
      btn.textContent = isActive ? 'Active' : 'Inactive';
    } else {
      const isFeat = btn.classList.contains('badge-inactive');
      btn.className = 'badge ' + (isFeat ? 'badge-featured' : 'badge-inactive');
      btn.textContent = isFeat ? '⭐ Yes' : 'No';
    }
  });
}
function delProduct(id) {
  if (!confirmDelete('Delete this product permanently?')) return;
  updateStatus(ADMIN_URL + '/products/index.php', {action:'delete', id}, () => {
    document.getElementById('prow-' + id)?.remove();
  });
}
function exportProducts() {
  location.href = ADMIN_URL + '/ajax/export.php?type=products';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
