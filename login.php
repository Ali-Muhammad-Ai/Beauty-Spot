<?php
require_once 'includes/config.php';
if (isLoggedIn()) redirect(SITE_URL.'/account.php');
$pageTitle = 'Login'; $error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $email = trim($_POST['email']??''); $pass = $_POST['password']??'';
  $db = getDB(); $s = $db->prepare("SELECT * FROM customers WHERE email=? AND is_active=1"); $s->execute([$email]); $c = $s->fetch();
  if ($c && password_verify($pass, $c['password_hash'])) {
    $_SESSION['cust_id']    = $c['id'];
    $_SESSION['cust_name']  = $c['first_name'].' '.$c['last_name'];
    $_SESSION['cust_email'] = $c['email'];
    // Merge guest cart
    $db->prepare("UPDATE cart SET customer_id=?,session_id=NULL WHERE session_id=?")->execute([$c['id'],session_id()]);
    session_regenerate_id(true);
    flash('success','Welcome back, '.$c['first_name'].'! ✨');
    redirect($_GET['redirect'] ?? SITE_URL.'/account.php');
  } else { $error = 'Invalid email or password.'; }
}
require_once 'includes/header.php';
?>
<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">
      <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="" style="height:46px" onerror="this.style.display='none'">
      <span class="logo-fallback">Glowelle<em>✦</em></span>
    </div>
    <h2 style="text-align:center;font-size:1.7rem;margin-bottom:6px">Welcome Back</h2>
    <p style="text-align:center;color:var(--text-lt);font-size:.87rem;margin-bottom:22px">Sign in to your Glowelle account</p>
    <?php showFlash(); ?>
    <?php if ($error): ?><div class="flash flash-error"><span>✗</span><?= h($error) ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" required placeholder="your@email.com" autofocus></div>
      <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required placeholder="••••••••"></div>
      <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:6px">Sign In →</button>
    </form>
    <div class="auth-div"><span>OR</span></div>
    <a href="<?= SITE_URL ?>" class="btn btn-outline btn-block">Continue as Guest</a>
    <p style="text-align:center;margin-top:16px;font-size:.82rem;color:var(--text-lt)">Don't have an account? <a href="register.php" style="color:var(--pink-dark);font-weight:600">Create one</a></p>
  </div>
</section>
<?php require_once 'includes/footer.php'; ?>
