<?php
require_once 'includes/config.php';
$db = getDB(); $pageTitle = 'Spa & Salon Treatments';
$catSlug = $_GET['cat'] ?? '';
$currentCat = null;
if ($catSlug) { $s=$db->prepare("SELECT * FROM treatment_categories WHERE slug=? AND is_active=1"); $s->execute([$catSlug]); $currentCat=$s->fetch(); }

$where = "t.is_active=1"; $params = [];
if ($currentCat) { $where .= " AND t.category_id=?"; $params[] = $currentCat['id']; }
$treats = $db->prepare("SELECT t.*,tc.name cat_name FROM treatments t LEFT JOIN treatment_categories tc ON t.category_id=tc.id WHERE $where ORDER BY t.is_featured DESC,t.price ASC");
$treats->execute($params); $treats = $treats->fetchAll();
$tCats = $db->query("SELECT tc.*,COUNT(t.id) cnt FROM treatment_categories tc LEFT JOIN treatments t ON tc.id=t.category_id AND t.is_active=1 WHERE tc.is_active=1 GROUP BY tc.id")->fetchAll();
require_once 'includes/header.php';
?>

<div class="page-hdr">
  <div class="container">
    <h1><?= $currentCat ? h($currentCat['name']) : 'Spa &amp; Salon Treatments' ?></h1>
    <p>Indulge in luxurious treatments designed for your wellbeing</p>
    <nav class="breadcrumb" style="justify-content:center">
      <a href="<?= SITE_URL ?>">Home</a><span class="bsep">›</span>
      <?php if ($currentCat): ?><a href="treatments.php">Treatments</a><span class="bsep">›</span><span><?= h($currentCat['name']) ?></span>
      <?php else: ?><span>Treatments</span><?php endif; ?>
    </nav>
  </div>
</div>

<div class="container section">
  <!-- Category filter tabs -->
  <div class="faq-tabs">
    <a href="treatments.php" class="faq-tab <?= !$catSlug?'active':'' ?>">All</a>
    <?php foreach ($tCats as $tc): ?>
    <a href="treatments.php?cat=<?= urlencode($tc['slug']) ?>" class="faq-tab <?= $catSlug===$tc['slug']?'active':'' ?>"><?= h($tc['name']) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($treats)): ?>
  <div class="empty"><span class="empty-icon">💆</span><h3 class="empty-title">No treatments found</h3><a href="treatments.php" class="btn btn-primary">View All</a></div>
  <?php else: ?>
  <div class="grid-3">
    <?php foreach ($treats as $t): ?>
    <div class="treat-card">
      <div class="tc-img">
        <?php if (!empty($t['image'])): ?><img src="<?= UPLOADS_URL.h($t['image']) ?>" alt="<?= h($t['name']) ?>">
        <?php else: ?><div class="tc-placeholder"><span>💆</span></div><?php endif; ?>
        <div class="dur-tag">⏱ <?= $t['duration_minutes'] ?> min</div>
        <?php if ($t['is_featured']): ?><div style="position:absolute;top:10px;left:10px"><span class="badge badge-best">Featured</span></div><?php endif; ?>
      </div>
      <div class="tc-body">
        <div class="tc-cat"><?= h($t['cat_name']??'') ?></div>
        <h3 class="tc-name"><?= h($t['name']) ?></h3>
        <p class="tc-desc"><?= h($t['short_description']??'') ?></p>
        <?php if ($t['benefits']): ?>
        <ul style="font-size:.77rem;color:var(--text-mid);margin:0 0 14px 14px;display:flex;flex-direction:column;gap:3px">
          <?php foreach (array_slice(array_filter(array_map('trim',explode("\n",$t['benefits']))),0,3) as $b): ?>
          <li><?= h($b) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
      <div class="tc-foot">
        <span class="tc-price"><?= formatPrice($t['price']) ?></span>
        <a href="booking.php?treatment=<?= $t['id'] ?>" class="btn btn-primary btn-sm">Book Now</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- CTA block -->
  <div style="text-align:center;margin-top:60px;padding:48px;background:var(--pink-soft);border-radius:var(--r)">
    <span class="eyebrow">Ready to Glow?</span>
    <h2 style="margin-bottom:8px">Book Your Appointment Today</h2>
    <p style="color:var(--text-lt);margin-bottom:22px">Our certified therapists are ready to give you an unforgettable experience</p>
    <a href="booking.php" class="btn btn-primary btn-lg">Book Now</a>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
