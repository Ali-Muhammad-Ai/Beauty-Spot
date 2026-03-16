<?php
require_once 'includes/config.php';
$db        = getDB();
$pageTitle = 'Shopping Cart';
$cid       = $_SESSION['cust_id'] ?? null;
$sid       = session_id();

if ($cid) {
    $s = $db->prepare("SELECT c.*,p.name,p.image,p.price,p.sale_price,p.stock_qty,cat.name cat_name
                        FROM cart c JOIN products p ON c.product_id=p.id LEFT JOIN categories cat ON p.category_id=cat.id
                        WHERE c.customer_id=?");
    $s->execute([$cid]);
} else {
    $s = $db->prepare("SELECT c.*,p.name,p.image,p.price,p.sale_price,p.stock_qty,cat.name cat_name
                        FROM cart c JOIN products p ON c.product_id=p.id LEFT JOIN categories cat ON p.category_id=cat.id
                        WHERE c.session_id=?");
    $s->execute([$sid]);
}
$items = $s->fetchAll();

$subtotal = 0;
foreach ($items as $it) {
    $pr = (!empty($it['sale_price']) && $it['sale_price'] < $it['price']) ? $it['sale_price'] : $it['price'];
    $subtotal += $pr * $it['quantity'];
}
$freeMin = (float)(getSetting('free_shipping_min') ?: 3000);
$shipFee = $subtotal >= $freeMin ? 0 : (float)(getSetting('shipping_fee') ?: 250);
$total   = $subtotal + $shipFee;

require_once 'includes/header.php';
?>

<div class="page-hdr">
  <div class="container">
    <h1>Shopping Cart</h1>
    <nav class="breadcrumb" style="justify-content:center">
      <a href="<?= SITE_URL ?>">Home</a><span class="bsep">›</span><span>Cart</span>
    </nav>
  </div>
</div>

<div class="container" style="padding:40px 24px">
<?php showFlash(); ?>

<?php if (empty($items)): ?>
<div class="empty">
  <span class="empty-icon">🛒</span>
  <h2 class="empty-title">Your cart is empty</h2>
  <p class="empty-desc">Looks like you haven't added anything yet</p>
  <a href="shop.php" class="btn btn-primary btn-lg">Start Shopping</a>
</div>

<?php else: ?>
<div style="display:grid;grid-template-columns:1fr 330px;gap:28px;align-items:start">
  <!-- Cart table -->
  <div style="background:#fff;border-radius:var(--r);border:1px solid var(--cream-mid);overflow:hidden">
    <table class="cart-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>Price</th>
          <th>Quantity</th>
          <th>Total</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="cartRows">
        <?php foreach ($items as $it):
          $pr = (!empty($it['sale_price']) && $it['sale_price'] < $it['price']) ? $it['sale_price'] : $it['price'];
          $lineTotal = $pr * $it['quantity'];
        ?>
        <tr data-cid="<?= $it['id'] ?>" data-price="<?= $pr ?>">
          <td>
            <div class="ci-wrap">
              <div class="ci-img">
                <?php if (!empty($it['image'])): ?><img src="<?= UPLOADS_URL.h($it['image']) ?>" alt="">
                <?php else: ?><div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--pink-soft);font-size:1.5rem">🌸</div><?php endif; ?>
              </div>
              <div>
                <div class="ci-name"><?= h($it['name']) ?></div>
                <div class="ci-cat"><?= h($it['cat_name']??'') ?></div>
              </div>
            </div>
          </td>
          <td><span class="price-now"><?= formatPrice($pr) ?></span></td>
          <td>
            <div class="qty-ctrl">
              <button class="qty-btn" onclick="changeQty(<?= $it['id'] ?>,-1)">−</button>
              <input type="number" id="qty-<?= $it['id'] ?>" class="qty-inp" value="<?= $it['quantity'] ?>" min="1" max="<?= $it['stock_qty'] ?>" onchange="setQty(<?= $it['id'] ?>,this.value)">
              <button class="qty-btn" onclick="changeQty(<?= $it['id'] ?>,1)">+</button>
            </div>
          </td>
          <td><span class="price-now" id="line-<?= $it['id'] ?>"><?= formatPrice($lineTotal) ?></span></td>
          <td>
            <button onclick="removeItem(<?= $it['id'] ?>)" style="background:none;border:none;color:var(--text-lt);cursor:pointer;font-size:.95rem;padding:4px" title="Remove">✕</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Order summary -->
  <div style="position:sticky;top:84px">
    <div class="order-box">
      <h3 style="font-family:var(--fd);font-size:1.15rem;margin-bottom:18px">Order Summary</h3>
      <div class="orow"><span>Subtotal</span><span id="sumSub"><?= formatPrice($subtotal) ?></span></div>
      <div class="orow"><span>Shipping</span><span id="sumShip"><?= $shipFee > 0 ? formatPrice($shipFee) : 'Free' ?></span></div>
      <?php if ($subtotal < $freeMin): ?>
      <div style="background:var(--gold-lt);border-radius:var(--rsm);padding:8px 10px;margin:4px 0;font-size:.74rem;color:var(--text-mid)">
        Add <?= formatPrice($freeMin - $subtotal) ?> more for free shipping 🚚
      </div>
      <?php endif; ?>
      <div class="orow total"><span>Total</span><span id="sumTotal"><?= formatPrice($total) ?></span></div>
      <a href="checkout.php" class="btn btn-primary btn-lg btn-block" style="margin-top:14px">Proceed to Checkout →</a>
      <div style="text-align:center;margin-top:10px;font-size:.73rem;color:var(--text-lt)">🔒 Secure &nbsp;|&nbsp; 💎 Authentic &nbsp;|&nbsp; 🔄 Easy Returns</div>
    </div>
    <div style="margin-top:10px"><a href="shop.php" class="btn btn-outline btn-block">← Continue Shopping</a></div>
  </div>
</div>
<?php endif; ?>
</div>

<script>
const CSRF   = '<?= csrf() ?>';
const SITE   = '<?= SITE_URL ?>';
const FREEMIN = <?= $freeMin ?>;
const SHIPFEE = <?= getSetting('shipping_fee') ?: 250 ?>;

function changeQty(id, delta) {
  const inp = document.getElementById('qty-' + id);
  if (!inp) return;
  inp.value = Math.max(1, parseInt(inp.value) + delta);
  setQty(id, inp.value);
}
function setQty(id, qty) {
  fetch(SITE + '/cart-action.php', {
    method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: 'action=update&cart_id=' + id + '&qty=' + qty + '&csrf=' + CSRF
  }).then(r => r.json()).then(d => { if (d.success) recalc(); });
}
function removeItem(id) {
  if (!confirm('Remove this item?')) return;
  fetch(SITE + '/cart-action.php', {
    method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: 'action=remove&cart_id=' + id + '&csrf=' + CSRF
  }).then(r => r.json()).then(d => {
    if (d.success) {
      document.querySelector(`tr[data-cid="${id}"]`)?.remove();
      document.querySelectorAll('#cartCount,.cart-count').forEach(el => el.textContent = d.count || '');
      recalc();
      if (!document.querySelectorAll('#cartRows tr').length) location.reload();
    }
  });
}
function recalc() {
  let sub = 0;
  document.querySelectorAll('#cartRows tr').forEach(row => {
    const price = parseFloat(row.dataset.price);
    const qty   = parseInt(document.getElementById('qty-' + row.dataset.cid)?.value || 1);
    const line  = price * qty; sub += line;
    const lineEl = document.getElementById('line-' + row.dataset.cid);
    if (lineEl) lineEl.textContent = 'PKR ' + line.toLocaleString();
  });
  const ship = sub >= FREEMIN ? 0 : SHIPFEE;
  document.getElementById('sumSub').textContent   = 'PKR ' + sub.toLocaleString();
  document.getElementById('sumShip').textContent  = ship > 0 ? 'PKR ' + ship.toLocaleString() : 'Free';
  document.getElementById('sumTotal').textContent = 'PKR ' + (sub + ship).toLocaleString();
}
</script>

<?php require_once 'includes/footer.php'; ?>
