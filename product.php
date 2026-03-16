<?php
require_once 'includes/config.php';
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT p.*,c.name cat_name,c.slug cat_slug FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.id=? AND p.is_active=1");
$stmt->execute([$id]); $p = $stmt->fetch();
if (!$p) redirect(SITE_URL.'/shop.php');

$sale  = !empty($p['sale_price']) && $p['sale_price'] < $p['price'];
$dp    = $sale ? $p['sale_price'] : $p['price'];
$disc  = $sale ? round(($p['price']-$p['sale_price'])/$p['price']*100) : 0;
$stars = str_repeat('★', round($p['rating'])).str_repeat('☆', 5-round($p['rating']));

$related = $db->prepare("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.category_id=? AND p.id!=? AND p.is_active=1 LIMIT 4");
$related->execute([$p['category_id'], $id]); $relProds = $related->fetchAll();

$pageTitle = h($p['name']);
require_once 'includes/header.php';
?>

<div class="container">
  <nav class="breadcrumb">
    <a href="<?= SITE_URL ?>">Home</a><span class="bsep">›</span>
    <a href="shop.php">Shop</a><span class="bsep">›</span>
    <?php if ($p['cat_name']): ?><a href="shop.php?cat=<?= h($p['cat_slug']) ?>"><?= h($p['cat_name']) ?></a><span class="bsep">›</span><?php endif; ?>
    <span><?= h($p['name']) ?></span>
  </nav>

  <div class="prod-single">
    <!-- Gallery -->
    <div>
      <div class="gal-main">
        <?php if (!empty($p['image'])): ?>
        <img src="<?= UPLOADS_URL.h($p['image']) ?>" alt="<?= h($p['name']) ?>" id="mainImg" style="width:100%;height:100%;object-fit:cover">
        <?php else: ?>
        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--pink-soft);font-size:5rem">🌸</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Info -->
    <div>
      <div class="pc-cat" style="margin-bottom:6px"><?= h($p['cat_name']??'') ?></div>
      <h1 style="font-size:2rem;margin-bottom:10px"><?= h($p['name']) ?></h1>

      <div class="pc-stars" style="margin-bottom:14px">
        <span class="stars" style="font-size:.9rem"><?= $stars ?></span>
        <span style="font-size:.82rem;color:var(--text-mid)"><?= number_format($p['rating'],1) ?> (<?= $p['review_count'] ?> reviews)</span>
      </div>

      <div class="pc-price" style="margin-bottom:18px;gap:12px">
        <span class="price-now" style="font-size:1.6rem"><?= formatPrice($dp) ?></span>
        <?php if ($sale): ?>
        <span class="price-was" style="font-size:.95rem"><?= formatPrice($p['price']) ?></span>
        <span class="badge badge-sale"><?= $disc ?>% OFF</span>
        <?php endif; ?>
      </div>

      <p style="color:var(--text-mid);font-size:.88rem;line-height:1.9;margin-bottom:18px"><?= nl2br(h($p['description'])) ?></p>

      <div style="background:var(--cream);border-radius:var(--rsm);padding:13px 15px;margin-bottom:18px">
        <?php if ($p['sku']): ?><div class="meta-row"><span class="meta-l">SKU:</span><span class="meta-v"><?= h($p['sku']) ?></span></div><?php endif; ?>
        <div class="meta-row">
          <span class="meta-l">Availability:</span>
          <span class="<?= $p['stock_qty']>0?'stock-in':'stock-out' ?>"><?= $p['stock_qty']>0 ? '✓ In Stock ('.$p['stock_qty'].')' : '✗ Out of Stock' ?></span>
        </div>
      </div>

      <?php if ($p['stock_qty'] > 0): ?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">
        <span class="form-label" style="margin:0;white-space:nowrap">Qty:</span>
        <div class="qty-ctrl">
          <button class="qty-btn" onclick="updateQtyLocal('sp',-1)">−</button>
          <input type="number" id="qty-sp" class="qty-inp" value="1" min="1" max="<?= $p['stock_qty'] ?>" style="width:46px">
          <button class="qty-btn" onclick="updateQtyLocal('sp',1)">+</button>
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-bottom:22px;flex-wrap:wrap">
        <button class="btn btn-primary btn-lg" style="flex:1" onclick="addToCart(<?= $p['id'] ?>, document.getElementById('qty-sp').value)">🛒 Add to Cart</button>
        <button class="btn btn-gold btn-lg" style="flex:1" onclick="buyNow(<?= $p['id'] ?>)">Buy Now</button>
      </div>
      <?php else: ?>
      <div class="flash flash-error" style="margin-bottom:18px"><span>✗</span>Out of stock — check back soon!</div>
      <?php endif; ?>

      <div style="display:flex;gap:14px;font-size:.76rem;color:var(--text-lt);margin-bottom:24px;flex-wrap:wrap">
        <span>🚚 Free shipping over PKR 3,000</span>
        <span>🔄 7-day returns</span>
        <span>💎 100% authentic</span>
      </div>

      <!-- Tabs -->
      <div class="tab-nav">
        <button class="tab-btn active" data-tab="desc">Description</button>
        <?php if ($p['ingredients']): ?><button class="tab-btn" data-tab="ing">Ingredients</button><?php endif; ?>
        <?php if ($p['how_to_use']): ?><button class="tab-btn" data-tab="htu">How to Use</button><?php endif; ?>
      </div>
      <div id="tab-desc" class="tab-pane active"><?= nl2br(h($p['description'])) ?></div>
      <?php if ($p['ingredients']): ?><div id="tab-ing" class="tab-pane"><?= nl2br(h($p['ingredients'])) ?></div><?php endif; ?>
      <?php if ($p['how_to_use']): ?><div id="tab-htu" class="tab-pane"><?= nl2br(h($p['how_to_use'])) ?></div><?php endif; ?>
    </div>
  </div>

  <!-- Related products -->
  <?php if (!empty($relProds)): ?>
  <section style="padding:50px 0;border-top:1px solid var(--cream-mid)">
    <h2 style="margin-bottom:24px">You May Also Like</h2>
    <div class="grid-4">
      <?php foreach ($relProds as $rp):
        $rs = !empty($rp['sale_price']) && $rp['sale_price'] < $rp['price'];
        $rdp = $rs ? $rp['sale_price'] : $rp['price'];
      ?>
      <div class="prod-card">
        <div class="pc-img">
          <?php if (!empty($rp['image'])): ?><img src="<?= UPLOADS_URL.h($rp['image']) ?>" alt="<?= h($rp['name']) ?>">
          <?php else: ?><div class="pc-placeholder"><span>🌸</span></div><?php endif; ?>
          <div class="pc-actions"><button class="pa-btn" onclick="addToCart(<?= $rp['id'] ?>)">🛒</button></div>
        </div>
        <div class="pc-body">
          <h3 class="pc-name"><a href="product.php?id=<?= $rp['id'] ?>"><?= h($rp['name']) ?></a></h3>
          <div class="pc-price">
            <span class="price-now"><?= formatPrice($rdp) ?></span>
            <?php if ($rs): ?><span class="price-was"><?= formatPrice($rp['price']) ?></span><?php endif; ?>
          </div>
        </div>
        <div class="pc-foot"><button class="btn btn-primary btn-sm btn-block" onclick="addToCart(<?= $rp['id'] ?>)">Add to Cart</button></div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</div>

<script>
function buyNow(id) {
  const qty = document.getElementById('qty-sp').value;
  fetch('<?= SITE_URL ?>/cart-action.php', {
    method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: 'action=add&product_id=' + id + '&qty=' + qty + '&csrf=<?= csrf() ?>'
  }).then(r=>r.json()).then(d => { if (d.success) location.href = '<?= SITE_URL ?>/cart.php'; });
}
</script>

<?php require_once 'includes/footer.php'; ?>
