<?php
require_once 'includes/config.php';
$db = getDB();

$catSlug  = $_GET['cat'] ?? '';
$search   = trim($_GET['q'] ?? '');
$sort     = $_GET['sort'] ?? 'featured';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;

// Resolve category
$currentCat = null;
if ($catSlug) {
    $cs = $db->prepare("SELECT * FROM categories WHERE slug=? AND is_active=1");
    $cs->execute([$catSlug]); $currentCat = $cs->fetch();
}

$pageTitle = $currentCat ? h($currentCat['name']) : 'All Products';
$pageDesc  = 'Shop premium beauty products at Glowelle Beauty';

// Build query
$where = ["p.is_active=1"]; $params = [];
if ($currentCat) { $where[] = "p.category_id=?"; $params[] = $currentCat['id']; }
if ($search)     { $where[] = "(p.name LIKE ? OR p.short_description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereStr = implode(' AND ', $where);

$orderBy = match($sort) {
    'price_asc'  => 'COALESCE(p.sale_price,p.price) ASC',
    'price_desc' => 'COALESCE(p.sale_price,p.price) DESC',
    'rating'     => 'p.rating DESC',
    'newest'     => 'p.created_at DESC',
    default      => 'p.is_featured DESC, p.is_bestseller DESC, p.rating DESC'
};

$countStmt = $db->prepare("SELECT COUNT(*) FROM products p WHERE $whereStr");
$countStmt->execute($params); $total = (int)$countStmt->fetchColumn();
$pages  = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE $whereStr ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
$stmt->execute($params); $products = $stmt->fetchAll();

$allCats = $db->query("SELECT c.*,COUNT(p.id) cnt FROM categories c LEFT JOIN products p ON c.id=p.category_id AND p.is_active=1 WHERE c.is_active=1 GROUP BY c.id ORDER BY c.sort_order")->fetchAll();

require_once 'includes/header.php';
?>

<div class="page-hdr">
  <div class="container">
    <h1><?= $currentCat ? h($currentCat['name']) : ($search ? 'Results for "'.h($search).'"' : 'All Products') ?></h1>
    <nav class="breadcrumb" style="justify-content:center">
      <a href="<?= SITE_URL ?>">Home</a><span class="bsep">›</span>
      <?php if ($currentCat): ?><a href="shop.php">Shop</a><span class="bsep">›</span><span><?= h($currentCat['name']) ?></span>
      <?php else: ?><span>Shop</span><?php endif; ?>
    </nav>
  </div>
</div>

<div class="container">
  <div class="shop-layout">

    <!-- Sidebar -->
    <aside>
      <div class="sidebar-box">
        <h4 class="sb-title">Categories</h4>
        <a href="shop.php" style="display:flex;justify-content:space-between;padding:5px 0;font-size:.82rem;color:<?= !$catSlug?'var(--pink-dark)':'var(--text-mid)' ?>;font-weight:<?= !$catSlug?'600':'400' ?>;text-decoration:none">
          <span>All Products</span>
          <span style="color:var(--text-lt)"><?= $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn() ?></span>
        </a>
        <?php foreach ($allCats as $cat): ?>
        <a href="shop.php?cat=<?= urlencode($cat['slug']) ?>"
           style="display:flex;justify-content:space-between;padding:5px 0;font-size:.82rem;color:<?= $catSlug===$cat['slug']?'var(--pink-dark)':'var(--text-mid)' ?>;font-weight:<?= $catSlug===$cat['slug']?'600':'400' ?>;text-decoration:none">
          <span><?= h($cat['name']) ?></span>
          <span style="color:var(--text-lt)"><?= $cat['cnt'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>

      <div class="sidebar-box">
        <h4 class="sb-title">Search</h4>
        <form method="GET" action="shop.php">
          <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= h($catSlug) ?>"><?php endif; ?>
          <div style="display:flex;gap:6px">
            <input type="text" name="q" class="form-control" value="<?= h($search) ?>" placeholder="Search…" style="font-size:.82rem;padding:8px 11px">
            <button type="submit" class="btn btn-primary btn-sm">Go</button>
          </div>
        </form>
      </div>
    </aside>

    <!-- Products -->
    <div>
      <div class="toolbar">
        <span class="toolbar-res"><?= $total ?> product<?= $total!==1?'s':'' ?></span>
        <div style="display:flex;align-items:center;gap:9px">
          <span style="font-size:.78rem;color:var(--text-lt)">Sort:</span>
          <select class="form-control" style="width:auto;padding:6px 30px 6px 10px;font-size:.8rem" onchange="location.href=this.value">
            <?php foreach (['featured'=>'Featured','newest'=>'Newest','price_asc'=>'Price: Low to High','price_desc'=>'Price: High to Low','rating'=>'Top Rated'] as $v=>$l): ?>
            <option value="shop.php?<?= http_build_query(array_merge($_GET,['sort'=>$v,'page'=>1])) ?>" <?= $sort===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <?php if (empty($products)): ?>
      <div class="empty">
        <span class="empty-icon">🔍</span>
        <h3 class="empty-title">No products found</h3>
        <p class="empty-desc">Try different filters or search terms</p>
        <a href="shop.php" class="btn btn-primary">Browse All Products</a>
      </div>
      <?php else: ?>
      <div class="products-grid">
        <?php foreach ($products as $p):
          $sale  = !empty($p['sale_price']) && $p['sale_price'] < $p['price'];
          $dp    = $sale ? $p['sale_price'] : $p['price'];
          $stars = str_repeat('★', round($p['rating'])).str_repeat('☆', 5-round($p['rating']));
        ?>
        <div class="prod-card">
          <div class="pc-img">
            <?php if (!empty($p['image'])): ?><img src="<?= UPLOADS_URL.h($p['image']) ?>" alt="<?= h($p['name']) ?>" loading="lazy">
            <?php else: ?><div class="pc-placeholder"><span>🌸</span></div><?php endif; ?>
            <div class="badges">
              <?php if ($sale): ?><span class="badge badge-sale">Sale</span><?php endif; ?>
              <?php if ($p['is_bestseller']): ?><span class="badge badge-best">Best Seller</span><?php endif; ?>
            </div>
            <div class="pc-actions">
              <button class="pa-btn" onclick="addToCart(<?= $p['id'] ?>)">🛒</button>
              <a class="pa-btn" href="product.php?id=<?= $p['id'] ?>">👁</a>
            </div>
          </div>
          <div class="pc-body">
            <div class="pc-cat"><?= h($p['cat_name']??'') ?></div>
            <h3 class="pc-name"><a href="product.php?id=<?= $p['id'] ?>"><?= h($p['name']) ?></a></h3>
            <div class="pc-stars"><span class="stars"><?= $stars ?></span><span class="rcount">(<?= $p['review_count'] ?>)</span></div>
            <div class="pc-price">
              <span class="price-now"><?= formatPrice($dp) ?></span>
              <?php if ($sale): ?><span class="price-was"><?= formatPrice($p['price']) ?></span><?php endif; ?>
            </div>
          </div>
          <div class="pc-foot"><button class="btn btn-primary btn-sm btn-block" onclick="addToCart(<?= $p['id'] ?>)">Add to Cart</button></div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php if ($pages > 1): ?>
      <div class="pagi">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="shop.php?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="pagi-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
