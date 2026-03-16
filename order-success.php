<?php
require_once 'includes/config.php';
$db = getDB(); $pageTitle = 'Order Confirmed';
$id = (int)($_GET['id'] ?? 0);
$s = $db->prepare("SELECT * FROM orders WHERE id=?"); $s->execute([$id]); $order = $s->fetch();
require_once 'includes/header.php';
?>
<div style="min-height:70vh;display:flex;align-items:center;justify-content:center;padding:60px 24px;background:linear-gradient(135deg,var(--pink-soft),var(--cream-warm))">
  <div style="text-align:center;max-width:520px">
    <div style="font-size:5rem;margin-bottom:18px">🎉</div>
    <h1 style="color:var(--pink-dark);margin-bottom:10px">Order Confirmed!</h1>
    <?php if ($order): ?>
    <p style="color:var(--text-mid);margin-bottom:6px">Order <strong><?= h($order['order_number']) ?></strong> placed successfully.</p>
    <p style="color:var(--text-lt);font-size:.88rem;margin-bottom:28px">Total: <strong><?= formatPrice($order['total']) ?></strong> · Payment: <?= h($order['payment_method']) ?></p>
    <?php endif; ?>
    <div class="form-card" style="text-align:left;margin-bottom:24px">
      <h4 style="font-family:var(--fd);margin-bottom:12px">What Happens Next?</h4>
      <?php foreach (['We\'ll confirm your order within 24 hours','Order packed and dispatched within 1–2 business days','Delivery in 3–5 business days across Pakistan'] as $i=>$step): ?>
      <div style="display:flex;gap:10px;align-items:start;margin-bottom:10px">
        <span style="background:var(--pink-dark);color:#fff;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center;font-size:.72rem;flex-shrink:0"><?= $i+1 ?></span>
        <span style="font-size:.86rem;color:var(--text-mid)"><?= $step ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a href="<?= SITE_URL ?>" class="btn btn-primary">Continue Shopping</a>
      <?php if (isLoggedIn()): ?><a href="account.php?tab=orders" class="btn btn-outline">My Orders</a><?php endif; ?>
    </div>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>
