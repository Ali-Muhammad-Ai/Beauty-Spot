<?php
require_once 'includes/config.php'; $pageTitle = 'Contact Us'; $success = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $n=trim($_POST['name']??''); $e=trim($_POST['email']??''); $m=trim($_POST['message']??'');
  if ($n && filter_var($e,FILTER_VALIDATE_EMAIL) && $m) { $success = "Thank you, ".h($n)."! We'll reply within 24 hours."; }
}
require_once 'includes/header.php';
?>
<div class="page-hdr"><div class="container"><h1>Contact Us</h1><p>We'd love to hear from you</p></div></div>
<div class="container section">
<?php if ($success): ?><div class="flash flash-success"><span>✓</span><?= $success ?></div><?php endif; ?>
<div class="contact-grid">
  <div>
    <div style="background:var(--pink-soft);border-radius:var(--r);padding:28px;margin-bottom:18px">
      <h3 style="font-family:var(--fd);font-size:1.2rem;margin-bottom:18px">Get in Touch</h3>
      <?php foreach ([['📍','Address','15-B MM Alam Road, Gulberg III, Lahore'],['📞','Phone','+92-300-4569821'],['✉️','Email','hello@glowelle.com'],['🕐','Hours','Mon–Sat: 9AM–8PM | Sun: 10AM–6PM']] as [$ic,$lb,$vl]): ?>
      <div class="cinfo-item"><div class="cinfo-icon"><?= $ic ?></div><div><div class="cinfo-label"><?= $lb ?></div><div class="cinfo-val"><?= $vl ?></div></div></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div><div class="form-card">
    <h3 style="font-family:var(--fd);font-size:1.2rem;margin-bottom:20px">Send a Message</h3>
    <form method="POST">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Name *</label><input type="text" name="name" class="form-control" required placeholder="Your name"></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required placeholder="your@email.com"></div>
      </div>
      <div class="form-group"><label class="form-label">Subject</label>
        <select name="subject" class="form-control">
          <option>General Inquiry</option><option>Product Question</option><option>Appointment / Booking</option><option>Order Status</option><option>Returns &amp; Refunds</option><option>Feedback</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Message *</label><textarea name="message" class="form-control" rows="5" required placeholder="How can we help?"></textarea></div>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Send Message</button>
    </form>
  </div></div>
</div></div>
<?php require_once 'includes/footer.php'; ?>
