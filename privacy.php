<?php require_once 'includes/config.php';
$titles = ['returns'=>'Returns Policy','privacy'=>'Privacy Policy','terms'=>'Terms & Conditions'];
$pageTitle = $titles['privacy'] ?? ucfirst('privacy');
require_once 'includes/header.php'; ?>
<div class="page-hdr"><div class="container"><h1><?php echo $pageTitle; ?></h1></div></div>
<div class="container" style="padding:60px 24px;max-width:780px">
<div class="form-card">
<p style="color:var(--text-lt);font-size:.82rem;margin-bottom:18px">Last updated: January 2025</p>
<?php if ('privacy'==='returns'): ?>
<h3 style="font-family:var(--fd);margin:18px 0 10px">Return Conditions</h3>
<p style="color:var(--text-mid);line-height:1.9">We accept returns within <strong>7 days</strong> of delivery for unopened, unused products in original packaging. For hygiene reasons, opened beauty products cannot be returned unless defective.</p>
<h3 style="font-family:var(--fd);margin:18px 0 10px">How to Return</h3>
<p style="color:var(--text-mid);line-height:1.9">Email hello@glowelle.com with your order number and reason. Approved refunds are processed within 5–7 business days to your original payment method.</p>
<h3 style="font-family:var(--fd);margin:18px 0 10px">Appointment Cancellations</h3>
<p style="color:var(--text-mid);line-height:1.9">Appointments cancelled 24+ hours in advance receive a full refund. Cancellations within 24 hours may incur a 50% fee.</p>
<?php elseif ('privacy'==='privacy'): ?>
<h3 style="font-family:var(--fd);margin:18px 0 10px">Information We Collect</h3>
<p style="color:var(--text-mid);line-height:1.9">We collect information you provide when creating an account, placing orders, or booking appointments — including name, email, phone, address, and payment details.</p>
<h3 style="font-family:var(--fd);margin:18px 0 10px">How We Use Your Data</h3>
<p style="color:var(--text-mid);line-height:1.9">Your information is used to process orders and appointments, send order/booking updates, and (with your consent) send promotional communications. We never sell your data to third parties.</p>
<h3 style="font-family:var(--fd);margin:18px 0 10px">Your Rights</h3>
<p style="color:var(--text-mid);line-height:1.9">You have the right to access, correct, or delete your personal data at any time. Contact us at hello@glowelle.com to exercise these rights.</p>
<?php else: ?>
<h3 style="font-family:var(--fd);margin:18px 0 10px">Terms of Use</h3>
<p style="color:var(--text-mid);line-height:1.9">By using our website and services, you agree to these terms. Prices are in Pakistani Rupees (PKR) and subject to change without notice.</p>
<h3 style="font-family:var(--fd);margin:18px 0 10px">Orders</h3>
<p style="color:var(--text-mid);line-height:1.9">All orders are subject to acceptance and product availability. We reserve the right to refuse or cancel orders at our discretion.</p>
<h3 style="font-family:var(--fd);margin:18px 0 10px">Intellectual Property</h3>
<p style="color:var(--text-mid);line-height:1.9">All content on this website — text, images, logos, and design — is the property of Glowelle Beauty and may not be reproduced without permission.</p>
<?php endif; ?>
<div style="margin-top:28px"><a href="contact.php" class="btn btn-outline">Questions? Contact Us</a></div>
</div></div>
<?php require_once 'includes/footer.php'; ?>
