<?php
require_once 'includes/config.php';
$db = getDB(); $q = trim($_GET['q'] ?? ''); $pageTitle = 'Search';
$prods = $treats = [];
if ($q) {
  $like = "%$q%";
  $ps = $db->prepare("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.is_active=1 AND (p.name LIKE ? OR p.short_description LIKE ?) LIMIT 12"); $ps->execute([$like,$like]); $prods = $ps->fetchAll();
  $ts = $db->prepare("SELECT t.*,tc.name cat_name FROM treatments t LEFT JOIN treatment_categories tc ON t.category_id=tc.id WHERE t.is_active=1 AND (t.name LIKE ? OR t.short_description LIKE ?) LIMIT 6"); $ts->execute([$like,$like]); $treats = $ts->fetchAll();
}
require_once 'includes/header.php';
?>
<div class="page-hdr"><div class="container">
  <h1>Search</h1>
  <form action="search.php" method="GET" style="max-width:460px;margin:14px auto 0;display:flex;gap:8px">
    <input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Search products, treatments…" autofocus>
    <button type="submit" class="btn btn-primary">Search</button>
  </form>
</div></div>
<div class="container section">
<?php if (!$q): ?><div class="empty"><span class="empty-icon">🔍</span><h3 class="empty-title">Search our store</h3></div>
<?php elseif (empty($prods) && empty($treats)): ?>
<div class="empty"><span class="empty-icon">😔</span><h3 class="empty-title">No results for "<?= h($q) ?>"</h3><p class="empty-desc">Try different keywords</p><a href="shop.php" class="btn btn-primary">Browse All Products</a></div>
<?php else: ?>
<?php if (!empty($prods)): ?>
<h2 style="margin-bottom:20px">Products (<?= count($prods) ?>)</h2>
<div class="products-grid" style="margin-bottom:44px">
  <?php foreach ($prods as $p): $s=!empty($p['sale_price'])&&$p['sale_price']<$p['price']; $dp=$s?$p['sale_price']:$p['price']; ?>
  <div class="prod-card"><div class="pc-img"><?php if(!empty($p['image'])): ?><img src="<?= UPLOADS_URL.h($p['image']) ?>" alt="<?= h($p['name']) ?>"><?php else: ?><div class="pc-placeholder"><span>🌸</span></div><?php endif; ?><div class="pc-actions"><button class="pa-btn" onclick="addToCart(<?= $p['id'] ?>)">🛒</button><a class="pa-btn" href="product.php?id=<?= $p['id'] ?>">👁</a></div></div><div class="pc-body"><div class="pc-cat"><?= h($p['cat_name']??'') ?></div><h3 class="pc-name"><a href="product.php?id=<?= $p['id'] ?>"><?= h($p['name']) ?></a></h3><div class="pc-price"><span class="price-now"><?= formatPrice($dp) ?></span><?php if($s): ?><span class="price-was"><?= formatPrice($p['price']) ?></span><?php endif; ?></div></div><div class="pc-foot"><button class="btn btn-primary btn-sm btn-block" onclick="addToCart(<?= $p['id'] ?>)">Add to Cart</button></div></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if (!empty($treats)): ?>
<h2 style="margin-bottom:20px">Treatments (<?= count($treats) ?>)</h2>
<div class="grid-3">
  <?php foreach ($treats as $t): ?>
  <div class="treat-card"><div class="tc-img"><div class="tc-placeholder"><span>💆</span></div><div class="dur-tag">⏱ <?= $t['duration_minutes'] ?> min</div></div><div class="tc-body"><div class="tc-cat"><?= h($t['cat_name']??'') ?></div><h3 class="tc-name"><?= h($t['name']) ?></h3><p class="tc-desc"><?= h($t['short_description']??'') ?></p></div><div class="tc-foot"><span class="tc-price"><?= formatPrice($t['price']) ?></span><a href="booking.php?treatment=<?= $t['id'] ?>" class="btn btn-primary btn-sm">Book Now</a></div></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
