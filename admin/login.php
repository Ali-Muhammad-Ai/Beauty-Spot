<?php
require_once __DIR__ . '/includes/init.php';
if (isAdminLoggedIn()) redirect(ADMIN_URL . '/');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$email || !$pass) {
        $error = 'Please enter your email and password.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($pass, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_name']  = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            redirect(ADMIN_URL . '/');
        } else {
            sleep(1); // Brute-force delay
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — Glowelle Beauty</title>
<link rel="stylesheet" href="<?= ADMIN_URL ?>/assets/admin.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div style="text-align:center;margin-bottom:28px">
      <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="" style="height:48px;margin:0 auto 10px" onerror="this.style.display='none'">
      <div style="font-family:var(--fd);font-size:1.8rem;color:var(--text)">Glowelle<em style="font-style:normal;color:var(--gold)">✦</em></div>
      <div style="font-size:.78rem;color:var(--text-lt);margin-top:4px;letter-spacing:.06em;text-transform:uppercase">Admin Panel</div>
    </div>

    <h2 style="font-family:var(--fd);font-size:1.5rem;text-align:center;margin-bottom:6px">Welcome Back</h2>
    <p style="text-align:center;color:var(--text-lt);font-size:.83rem;margin-bottom:22px">Sign in to manage your store</p>

    <?php if ($error): ?>
    <div class="alert alert-error"><span>✗</span><?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="on">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" required autofocus
               value="<?= h($_POST['email'] ?? '') ?>" placeholder="admin@glowelle.com">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <div style="position:relative">
          <input type="password" name="password" id="pwField" class="form-control" required placeholder="••••••••">
          <button type="button" onclick="togglePw()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-lt);font-size:.9rem" id="eyeBtn">👁</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:8px">Sign In →</button>
    </form>

    <div style="text-align:center;margin-top:22px;padding-top:16px;border-top:1px solid var(--cream-mid)">
      <a href="<?= SITE_URL ?>" style="font-size:.78rem;color:var(--text-lt)">← Back to Website</a>
    </div>

    <div style="margin-top:18px;background:var(--cream);border-radius:var(--rsm);padding:10px 13px;font-size:.74rem;color:var(--text-lt);border:1px solid var(--cream-mid)">
      <strong style="color:var(--text-mid)">First time setup?</strong><br>
      Run <code>setup_admin.php</code> once to create your admin account, then delete it.
    </div>
  </div>
</div>
<script>
function togglePw() {
  const f = document.getElementById('pwField');
  const b = document.getElementById('eyeBtn');
  f.type = f.type === 'password' ? 'text' : 'password';
  b.textContent = f.type === 'password' ? '👁' : '🙈';
}
</script>
</body>
</html>
