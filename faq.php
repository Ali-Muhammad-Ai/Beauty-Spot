<?php
require_once 'includes/config.php';
$db = getDB(); $pageTitle = 'FAQ';
$faqs = $db->query("SELECT * FROM faqs WHERE is_active=1 ORDER BY category,sort_order")->fetchAll();
$cats = array_unique(array_column($faqs,'category'));
require_once 'includes/header.php';
?>
<div class="page-hdr"><div class="container"><h1>Frequently Asked Questions</h1><p>Answers to common questions about products, orders, and appointments</p></div></div>
<section class="section"><div class="container">
  <div class="faq-tabs">
    <button class="faq-tab active" data-cat="all">All</button>
    <?php foreach ($cats as $cat): ?><button class="faq-tab" data-cat="<?= h($cat) ?>"><?= h($cat) ?></button><?php endforeach; ?>
  </div>
  <div class="faq-wrap">
    <?php foreach ($faqs as $faq): ?>
    <div class="faq-item" data-cat="<?= h($faq['category']) ?>">
      <button class="faq-q"><?= h($faq['question']) ?><span class="faq-icon">+</span></button>
      <div class="faq-ans"><?= h($faq['answer']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center;margin-top:52px;padding:38px;background:var(--pink-soft);border-radius:var(--r)">
    <h3 style="font-family:var(--fd);margin-bottom:8px">Still have questions?</h3>
    <p style="color:var(--text-lt);margin-bottom:18px">Our team is happy to help</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a href="contact.php" class="btn btn-primary">Contact Us</a>
      <a href="tel:+923004569821" class="btn btn-outline">📞 Call Us</a>
    </div>
  </div>
</div></section>
<?php require_once 'includes/footer.php'; ?>
