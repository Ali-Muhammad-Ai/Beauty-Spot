<?php
require_once 'includes/config.php';
if (isLoggedIn()) redirect(SITE_URL.'/account.php');
$pageTitle = 'Create Account'; $error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $fn=$_POST['first_name']??''; $ln=$_POST['last_name']??''; $email=trim($_POST['email']??'');
  $phone=trim($_POST['phone']??''); $pass=$_POST['password']??''; $conf=$_POST['confirm']??'';
  $errs=[];
  if (!$fn||!$ln) $errs[]='First and last name required';
  if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errs[]='Valid email required';
  if (strlen($pass)<8)  $errs[]='Password must be at least 8 characters';
  if ($pass!==$conf)    $errs[]='Passwords do not match';
  if (empty($errs)) {
    $db=getDB();
    $chk=$db->prepare("SELECT id FROM customers WHERE email=?"); $chk->execute([$email]);
    if ($chk->fetch()) { $error='An account with this email already exists. <a href="login.php" style="color:var(--pink-dark)">Login?</a>'; }
    else {
      $hash=password_hash($pass,PASSWORD_BCRYPT);
      $db->prepare("INSERT INTO customers(first_name,last_name,email,phone,password_hash)VALUES(?,?,?,?,?)")->execute([$fn,$ln,$email,$phone,$hash]);
      $cid=$db->lastInsertId();
      $_SESSION['cust_id']=$cid; $_SESSION['cust_name']="$fn $ln"; $_SESSION['cust_email']=$email;
      $db->prepare("UPDATE cart SET customer_id=?,session_id=NULL WHERE session_id=?")->execute([$cid,session_id()]);
      session_regenerate_id(true);
      flash('success',"Welcome to Glowelle, $fn! ✨");
      redirect(SITE_URL.'/account.php');
    }
  } else { $error=implode('<br>',$errs); }
}
require_once 'includes/header.php';
?>
<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">
      <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="" style="height:46px" onerror="this.style.display='none'">
      <span class="logo-fallback">Glowelle<em>✦</em></span>
    </div>
    <h2 style="text-align:center;font-size:1.7rem;margin-bottom:6px">Create Account</h2>
    <p style="text-align:center;color:var(--text-lt);font-size:.87rem;margin-bottom:22px">Join the Glowelle beauty community</p>
    <?php if ($error): ?><div class="flash flash-error"><span>✗</span><?= $error ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-row">
        <div class="form-group"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required placeholder="First"></div>
        <div class="form-group"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" required placeholder="Last"></div>
      </div>
      <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required placeholder="your@email.com"></div>
      <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" placeholder="+92-300-0000000"></div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required placeholder="Min 8 characters"></div>
        <div class="form-group"><label class="form-label">Confirm *</label><input type="password" name="confirm" class="form-control" required placeholder="Repeat password"></div>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:6px">Create Account ✨</button>
    </form>
    <p style="text-align:center;margin-top:16px;font-size:.82rem;color:var(--text-lt)">Already have an account? <a href="login.php" style="color:var(--pink-dark);font-weight:600">Sign in</a></p>
  </div>
</section>
<?php require_once 'includes/footer.php'; ?>
