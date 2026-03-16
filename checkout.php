<?php
require_once 'includes/config.php';
$db = getDB(); $pageTitle = 'Checkout';
$cid = $_SESSION['cust_id'] ?? null; $sid = session_id();
if ($cid) { $s=$db->prepare("SELECT c.*,p.name,p.image,p.price,p.sale_price FROM cart c JOIN products p ON c.product_id=p.id WHERE c.customer_id=?"); $s->execute([$cid]); }
else       { $s=$db->prepare("SELECT c.*,p.name,p.image,p.price,p.sale_price FROM cart c JOIN products p ON c.product_id=p.id WHERE c.session_id=?");   $s->execute([$sid]); }
$items = $s->fetchAll(); if (empty($items)) redirect(SITE_URL.'/cart.php');
$sub = 0; foreach ($items as $it) { $pr=(!empty($it['sale_price'])&&$it['sale_price']<$it['price'])?$it['sale_price']:$it['price']; $sub+=$pr*$it['quantity']; }
$freeMin=(float)(getSetting('free_shipping_min')?:3000); $ship=$sub>=$freeMin?0:(float)(getSetting('shipping_fee')?:250); $total=$sub+$ship;
$customer=null; if ($cid) { $cs=$db->prepare("SELECT * FROM customers WHERE id=?"); $cs->execute([$cid]); $customer=$cs->fetch(); }
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $phone=trim($_POST['phone']??'');
  $addr=trim($_POST['address']??''); $city=trim($_POST['city']??''); $notes=trim($_POST['notes']??''); $pay=$_POST['payment']??'Cash on Delivery';
  if (!$name) $errors[]='Full name required';
  if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Valid email required';
  if (!$phone) $errors[]='Phone required';
  if (!$addr)  $errors[]='Address required';
  if (!$city)  $errors[]='City required';
  if (empty($errors)) {
    $onum=generateOrderNumber();
    $db->prepare("INSERT INTO orders(customer_id,order_number,subtotal,shipping_fee,total,payment_method,shipping_name,shipping_phone,shipping_email,shipping_address,notes)VALUES(?,?,?,?,?,?,?,?,?,?,?)")
       ->execute([$cid,$onum,$sub,$ship,$total,$pay,$name,$phone,$email,"$addr, $city",$notes]);
    $oid=$db->lastInsertId();
    foreach ($items as $it) {
      $pr=(!empty($it['sale_price'])&&$it['sale_price']<$it['price'])?$it['sale_price']:$it['price'];
      $db->prepare("INSERT INTO order_items(order_id,product_id,product_name,quantity,unit_price,subtotal)VALUES(?,?,?,?,?,?)")->execute([$oid,$it['product_id'],$it['name'],$it['quantity'],$pr,$pr*$it['quantity']]);
      $db->prepare("UPDATE products SET stock_qty=GREATEST(0,stock_qty-?) WHERE id=?")->execute([$it['quantity'],$it['product_id']]);
    }
    if ($cid) $db->prepare("DELETE FROM cart WHERE customer_id=?")->execute([$cid]);
    else       $db->prepare("DELETE FROM cart WHERE session_id=?")->execute([$sid]);
    redirect(SITE_URL.'/order-success.php?id='.$oid);
  }
}
require_once 'includes/header.php';
?>
<div class="page-hdr"><div class="container"><h1>Checkout</h1><nav class="breadcrumb" style="justify-content:center"><a href="<?= SITE_URL ?>">Home</a><span class="bsep">›</span><a href="cart.php">Cart</a><span class="bsep">›</span><span>Checkout</span></nav></div></div>
<div class="container" style="padding:40px 24px">
<?php if (!empty($errors)): ?><div class="flash flash-error"><span>✗</span><?= implode(' · ', array_map('h',$errors)) ?></div><?php endif; ?>
<div style="display:grid;grid-template-columns:1fr 340px;gap:28px;align-items:start">
  <div class="form-card">
    <h3 style="font-family:var(--fd);font-size:1.2rem;margin-bottom:22px;padding-bottom:14px;border-bottom:1px solid var(--cream-mid)">Shipping Information</h3>
    <form method="POST">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required value="<?= h(($customer['first_name']??'').' '.($customer['last_name']??'')) ?>" placeholder="Your full name"></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required value="<?= h($customer['email']??'') ?>" placeholder="your@email.com"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Phone *</label><input type="tel" name="phone" class="form-control" required value="<?= h($customer['phone']??'') ?>" placeholder="+92-300-0000000"></div>
        <div class="form-group"><label class="form-label">City *</label><input type="text" name="city" class="form-control" required value="<?= h($customer['city']??'') ?>" placeholder="Lahore"></div>
      </div>
      <div class="form-group"><label class="form-label">Street Address *</label><input type="text" name="address" class="form-control" required value="<?= h($customer['address']??'') ?>" placeholder="House #, Street, Area"></div>
      <div class="form-group"><label class="form-label">Order Notes (optional)</label><textarea name="notes" class="form-control" placeholder="Special instructions…"></textarea></div>
      <h3 style="font-family:var(--fd);font-size:1.1rem;margin:20px 0 14px;padding-top:16px;border-top:1px solid var(--cream-mid)">Payment Method</h3>
      <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:24px">
        <?php foreach (['Cash on Delivery','EasyPaisa','JazzCash','Bank Transfer'] as $pm): ?>
        <label style="display:flex;align-items:center;gap:10px;padding:11px 14px;border:1.5px solid var(--cream-mid);border-radius:var(--rsm);cursor:pointer;transition:var(--tr)" onmouseover="this.style.borderColor='var(--pink-mid)'" onmouseout="this.style.borderColor='var(--cream-mid)'">
          <input type="radio" name="payment" value="<?= $pm ?>" <?= $pm==='Cash on Delivery'?'checked':'' ?> style="accent-color:var(--pink-dark)">
          <span style="font-size:.88rem;font-weight:500"><?= $pm ?></span>
        </label>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Place Order — <?= formatPrice($total) ?></button>
      <p style="text-align:center;margin-top:10px;font-size:.73rem;color:var(--text-lt)">🔒 Your information is secure</p>
    </form>
  </div>
  <div style="position:sticky;top:84px">
    <div class="order-box">
      <h3 style="font-family:var(--fd);font-size:1.1rem;margin-bottom:16px">Your Order</h3>
      <?php foreach ($items as $it): $pr=(!empty($it['sale_price'])&&$it['sale_price']<$it['price'])?$it['sale_price']:$it['price']; ?>
      <div style="display:flex;gap:10px;margin-bottom:10px;align-items:center">
        <div style="width:46px;height:46px;border-radius:7px;overflow:hidden;background:var(--pink-soft);flex-shrink:0">
          <?php if (!empty($it['image'])): ?><img src="<?= UPLOADS_URL.h($it['image']) ?>" style="width:100%;height:100%;object-fit:cover"><?php else: ?><div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center">🌸</div><?php endif; ?>
        </div>
        <div style="flex:1"><div style="font-size:.82rem;font-weight:500"><?= h($it['name']) ?></div><div style="font-size:.72rem;color:var(--text-lt)">Qty: <?= $it['quantity'] ?></div></div>
        <div style="font-size:.88rem;font-weight:600;color:var(--pink-dark)"><?= formatPrice($pr*$it['quantity']) ?></div>
      </div>
      <?php endforeach; ?>
      <div style="border-top:1px solid var(--pink-mid);margin-top:14px;padding-top:14px">
        <div class="orow"><span>Subtotal</span><span><?= formatPrice($sub) ?></span></div>
        <div class="orow"><span>Shipping</span><span><?= $ship>0?formatPrice($ship):'Free' ?></span></div>
        <div class="orow total"><span>Total</span><span><?= formatPrice($total) ?></span></div>
      </div>
    </div>
  </div>
</div>
</div>
<?php require_once 'includes/footer.php'; ?>
