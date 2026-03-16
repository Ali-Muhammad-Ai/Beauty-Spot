<?php
require_once 'includes/config.php';
$db = getDB();
$pageTitle = 'Home';

$featuredProds  = $db->query("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.is_featured=1 AND p.is_active=1 LIMIT 8")->fetchAll();
$bestsellers    = $db->query("SELECT p.*,c.name cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.is_bestseller=1 AND p.is_active=1 LIMIT 4")->fetchAll();
$featuredTreats = $db->query("SELECT t.*,tc.name cat_name FROM treatments t LEFT JOIN treatment_categories tc ON t.category_id=tc.id WHERE t.is_featured=1 AND t.is_active=1 LIMIT 6")->fetchAll();
$cats           = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();

$catIcons = ['skincare'=>'🌸','hair-care'=>'💆','makeup'=>'💄','body-care'=>'🧴','fragrances'=>'🌺','nail-care'=>'💅'];

require_once 'includes/header.php';
?>

<!-- ── HERO ─────────────────────────────────────────────── -->
<section class="hero">
  <div class="container">
    <div class="hero-grid">
      <div>
        <div class="hero-tag">✦ New Collection 2025</div>
        <h1>Unveil Your<br><em>Natural Glow</em> &amp;<br>Inner Beauty</h1>
        <p class="hero-sub">Premium cruelty-free beauty products and luxury spa treatments — crafted for the woman who deserves nothing less.</p>
        <div class="hero-cta">
          <a href="shop.php" class="btn btn-primary btn-lg">Shop Products</a>
          <a href="booking.php" class="btn btn-outline btn-lg">Book Spa Treatment</a>
        </div>
        <div class="hero-stats">
          <div><div class="hstat-n">500+</div><div class="hstat-l">Products</div></div>
          <div class="hstat-div"></div>
          <div><div class="hstat-n">50+</div><div class="hstat-l">Treatments</div></div>
          <div class="hstat-div"></div>
          <div><div class="hstat-n">10K+</div><div class="hstat-l">Happy Clients</div></div>
        </div>
      </div>
      <div class="hero-visual">
        <div class="hero-img-wrap">
          <div class="hero-placeholder">
            <span>🌸</span>
            <p style="font-size:.82rem">Add your hero image</p>
          </div>
        </div>
        <div class="hero-float f1"><div class="hf-n">4.9 ⭐</div><div class="hf-l">Avg Rating</div></div>
        <div class="hero-float f2"><div class="hf-n">100%</div><div class="hf-l">Cruelty Free</div></div>
      </div>
    </div>
  </div>
</section>

<!-- ── FEATURES ───────────────────────────────────────────── -->
<section class="features">
  <div class="container">
    <div class="feat-grid">
      <div class="feat-item"><div class="feat-icon">🚚</div><div class="feat-title">Free Shipping</div><div class="feat-desc">Orders over PKR 3,000</div></div>
      <div class="feat-item"><div class="feat-icon">💎</div><div class="feat-title">100% Authentic</div><div class="feat-desc">Genuine cruelty-free products</div></div>
      <div class="feat-item"><div class="feat-icon">🔄</div><div class="feat-title">Easy Returns</div><div class="feat-desc">7-day hassle-free returns</div></div>
      <div class="feat-item"><div class="feat-icon">💬</div><div class="feat-title">Expert Support</div><div class="feat-desc">Beauty consultants ready</div></div>
    </div>
  </div>
</section>

<!-- ── CATEGORIES ─────────────────────────────────────────── -->
<section class="section-sm bg-warm">
  <div class="container">
    <div class="sec-head center" style="margin-bottom:28px">
      <span class="eyebrow">Browse By</span>
      <h2>Shop by Category</h2>
    </div>
    <div style="display:flex;gap:18px;overflow-x:auto;padding-bottom:6px;scrollbar-width:none;-webkit-overflow-scrolling:touch">
      <?php foreach ($cats as $cat):
        $icon = $catIcons[$cat['slug']] ?? '✨';
      ?>
      <a href="shop.php?cat=<?= urlencode($cat['slug']) ?>"
         style="flex-shrink:0;text-align:center;text-decoration:none;transition:var(--tr)"
         onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
        <div style="width:75px;height:75px;border-radius:50%;background:#fff;box-shadow:var(--sh);display:flex;align-items:center;justify-content:center;margin:0 auto 8px;font-size:1.7rem;border:2px solid var(--cream-mid)"><?= $icon ?></div>
        <div style="font-size:.73rem;font-weight:500;color:var(--text-mid)"><?= h($cat['name']) ?></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── FEATURED PRODUCTS ──────────────────────────────────── -->
<section class="section bg-soft">
  <div class="container">
    <div class="sec-head-row">
      <div><span class="eyebrow">Our Picks</span><h2>Featured Products</h2></div>
      <a href="shop.php" class="btn btn-outline">View All →</a>
    </div>
    <div class="grid-4">
      <?php foreach ($featuredProds as $p):
        $sale = !empty($p['sale_price']) && $p['sale_price'] < $p['price'];
        $dp   = $sale ? $p['sale_price'] : $p['price'];
        $stars = str_repeat('★', round($p['rating'])).str_repeat('☆', 5-round($p['rating']));
      ?>
      <div class="prod-card">
        <div class="pc-img">
          <?php if (!empty($p['image'])): ?><img src="<?= UPLOADS_URL.h($p['image']) ?>" alt="<?= h($p['name']) ?>" loading="lazy">
          <?php else: ?><div class="pc-placeholder"><span>🌸</span><?= h($p['name']) ?></div><?php endif; ?>
          <div class="badges">
            <?php if ($sale): ?><span class="badge badge-sale">Sale</span><?php endif; ?>
            <?php if ($p['is_bestseller']): ?><span class="badge badge-best">Best Seller</span><?php endif; ?>
          </div>
          <div class="pc-actions">
            <button class="pa-btn" onclick="addToCart(<?= $p['id'] ?>)" title="Add to cart">🛒</button>
            <a class="pa-btn" href="product.php?id=<?= $p['id'] ?>" title="View">👁</a>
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
  </div>
</section>

<!-- ── SPA BANNER ─────────────────────────────────────────── -->
<section style="background:linear-gradient(135deg,var(--pink-deep),#6a2040);padding:80px 0;position:relative;overflow:hidden">
  <div style="position:absolute;inset:0;background:radial-gradient(circle at 20% 50%,rgba(255,255,255,.05),transparent 60%),radial-gradient(circle at 80% 50%,rgba(255,255,255,.05),transparent 60%)"></div>
  <div class="container" style="position:relative;text-align:center;color:#fff">
    <span class="eyebrow" style="color:var(--gold-lt)">✦ Luxury Spa &amp; Salon ✦</span>
    <h2 style="color:#fff;margin-bottom:10px">Experience Pure Bliss</h2>
    <p style="color:rgba(255,255,255,.8);max-width:500px;margin:0 auto 28px">From rejuvenating facials to indulgent body rituals — our certified therapists craft every experience just for you.</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a href="treatments.php" class="btn btn-gold btn-lg">Explore Treatments</a>
      <a href="booking.php" class="btn btn-outline btn-lg" style="color:#fff;border-color:rgba(255,255,255,.4)">Book Now</a>
    </div>
  </div>
</section>

<!-- ── FEATURED TREATMENTS ────────────────────────────────── -->
<section class="section">
  <div class="container">
    <div class="sec-head-row">
      <div><span class="eyebrow">Spa &amp; Salon</span><h2>Popular Treatments</h2></div>
      <a href="treatments.php" class="btn btn-outline">View All →</a>
    </div>
    <div class="grid-3">
      <?php foreach ($featuredTreats as $t): ?>
      <div class="treat-card">
        <div class="tc-img">
          <?php if (!empty($t['image'])): ?><img src="<?= UPLOADS_URL.h($t['image']) ?>" alt="<?= h($t['name']) ?>">
          <?php else: ?><div class="tc-placeholder"><span>💆</span></div><?php endif; ?>
          <div class="dur-tag">⏱ <?= $t['duration_minutes'] ?> min</div>
        </div>
        <div class="tc-body">
          <div class="tc-cat"><?= h($t['cat_name']??'') ?></div>
          <h3 class="tc-name"><?= h($t['name']) ?></h3>
          <p class="tc-desc"><?= h($t['short_description']??'') ?></p>
        </div>
        <div class="tc-foot">
          <span class="tc-price"><?= formatPrice($t['price']) ?></span>
          <a href="booking.php?treatment=<?= $t['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── BESTSELLERS ────────────────────────────────────────── -->
<?php if (!empty($bestsellers)): ?>
<section class="section bg-warm">
  <div class="container">
    <div class="sec-head center" style="margin-bottom:32px">
      <span class="eyebrow">Most Loved</span>
      <h2>Bestsellers</h2>
      <p class="sub">What our customers can't stop buying</p>
    </div>
    <div class="grid-4">
      <?php foreach ($bestsellers as $p):
        $sale = !empty($p['sale_price']) && $p['sale_price'] < $p['price'];
        $dp   = $sale ? $p['sale_price'] : $p['price'];
        $stars = str_repeat('★', round($p['rating'])).str_repeat('☆', 5-round($p['rating']));
      ?>
      <div class="prod-card">
        <div class="pc-img">
          <?php if (!empty($p['image'])): ?><img src="<?= UPLOADS_URL.h($p['image']) ?>" alt="<?= h($p['name']) ?>">
          <?php else: ?><div class="pc-placeholder"><span>⭐</span><?= h($p['name']) ?></div><?php endif; ?>
          <div class="badges"><span class="badge badge-best">Best Seller</span></div>
          <div class="pc-actions"><button class="pa-btn" onclick="addToCart(<?= $p['id'] ?>)">🛒</button></div>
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
  </div>
</section>
<?php endif; ?>

<!-- ── TESTIMONIALS ───────────────────────────────────────── -->
<section class="section bg-soft">
  <div class="container">
    <div class="sec-head center" style="margin-bottom:36px">
      <span class="eyebrow">Happy Clients</span>
      <h2>What Our Customers Say</h2>
    </div>
    <div class="grid-3">
      <div class="test-card">
        <div class="test-stars">★★★★★</div>
        <p class="test-text">"The Rose Glow Serum is absolutely magical. My skin has never looked better — it's glowing, hydrated, and so even. I'm on my third bottle!"</p>
        <div class="test-author"><div class="ava">SA</div><div><div class="aname">Sana Ahmed</div><div class="arole">Verified Customer</div></div></div>
      </div>
      <div class="test-card">
        <div class="test-stars">★★★★★</div>
        <p class="test-text">"The Gold Facial was the most luxurious thing I've ever done for myself. My skin glowed for weeks. The staff was so warm and professional!"</p>
        <div class="test-author"><div class="ava">MK</div><div><div class="aname">Maria Khan</div><div class="arole">Spa Client</div></div></div>
      </div>
      <div class="test-card">
        <div class="test-stars">★★★★★</div>
        <p class="test-text">"Amazing products and excellent service. The Argan Hair Mask completely transformed my hair. Fast delivery and beautiful packaging — love everything!"</p>
        <div class="test-author"><div class="ava">FR</div><div><div class="aname">Fatima Raza</div><div class="arole">Loyal Customer</div></div></div>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>
