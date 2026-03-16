<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$pageTitle  = 'Settings';
$breadcrumb = ['Settings' => null];
$tab        = $_GET['tab'] ?? 'general';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aVerifyCsrf($_POST['csrf']??'')) { aFlash('error','Invalid request'); aRedirect('settings/'); }
    $action = $_POST['form_action']??'';

    // ── General / Social settings ─────────────────────────
    if ($action === 'save_settings') {
        $fields = ['site_name','site_tagline','site_email','site_phone','site_address','site_hours',
                   'free_shipping_min','shipping_fee','instagram','facebook','whatsapp'];
        foreach ($fields as $key) {
            $val = trim($_POST[$key]??'');
            $db->prepare("INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=?")
               ->execute([$key,$val,$val]);
        }
        // Logo upload
        if (!empty($_FILES['logo']['name'])) {
            $up = uploadImage($_FILES['logo'], 'logo');
            if ($up['ok']) {
                $lPath = UPLOADS_PATH . 'logo/';
                // Copy to assets/images as logo.png
                $dest = dirname(__DIR__) . '/assets/images/logo.png';
                if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
                copy(UPLOADS_PATH . $up['filename'], $dest);
                $db->prepare("INSERT INTO settings(setting_key,setting_value) VALUES('logo',?) ON DUPLICATE KEY UPDATE setting_value=?")
                   ->execute([$up['filename'],$up['filename']]);
            }
        }
        aFlash('success','Settings saved successfully');
        aRedirect('settings/?tab='.$tab);
    }

    // ── Password change ────────────────────────────────────
    if ($action === 'change_password') {
        $cur  = $_POST['current_password']??'';
        $new  = $_POST['new_password']??'';
        $conf = $_POST['confirm_password']??'';
        $admin = $db->prepare("SELECT * FROM admin_users WHERE id=?"); $admin->execute([$_SESSION['admin_id']]); $admin = $admin->fetch();
        if (!password_verify($cur, $admin['password_hash'])) { aFlash('error','Current password is incorrect'); }
        elseif (strlen($new) < 8) { aFlash('error','Password must be at least 8 characters'); }
        elseif ($new !== $conf) { aFlash('error','Passwords do not match'); }
        else {
            $db->prepare("UPDATE admin_users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_BCRYPT), $_SESSION['admin_id']]);
            aFlash('success','Password changed successfully');
        }
        aRedirect('settings/?tab=password');
    }

    // ── About Us ───────────────────────────────────────────
    if ($action === 'save_about') {
        $title   = trim($_POST['title']??'');
        $content = trim($_POST['content']??'');
        $imgPath = null;
        if (!empty($_FILES['about_image']['name'])) {
            $up = uploadImage($_FILES['about_image'], 'about');
            if ($up['ok']) $imgPath = $up['filename'];
        }
        $exists = $db->query("SELECT COUNT(*) FROM about_us")->fetchColumn();
        if ($exists) {
            if ($imgPath) $db->prepare("UPDATE about_us SET title=?,content=?,image=?")->execute([$title,$content,$imgPath]);
            else          $db->prepare("UPDATE about_us SET title=?,content=?")->execute([$title,$content]);
        } else {
            $db->prepare("INSERT INTO about_us(title,content,image) VALUES(?,?,?)")->execute([$title,$content,$imgPath]);
        }
        aFlash('success','About Us content updated');
        aRedirect('settings/?tab=about');
    }
}

// Load current settings
$settings = [];
foreach ($db->query("SELECT setting_key,setting_value FROM settings")->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$sv = fn(string $key, string $def='') => h($settings[$key] ?? $def);

// Load about us
$about = $db->query("SELECT * FROM about_us LIMIT 1")->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Tab nav -->
<div style="display:flex;gap:6px;margin-bottom:20px;border-bottom:2px solid var(--cream-mid);padding-bottom:0">
  <?php foreach (['general'=>'⚙️ General','social'=>'📲 Social & Contact','shipping'=>'🚚 Shipping','about'=>'📖 About Us','password'=>'🔒 Password'] as $t=>$l): ?>
  <a href="?tab=<?= $t ?>" style="padding:9px 16px;font-size:.8rem;font-weight:500;color:<?= $tab===$t?'var(--pink-dark)':'var(--text-lt)' ?>;border-bottom:2px solid <?= $tab===$t?'var(--pink-dark)':'transparent' ?>;margin-bottom:-2px;text-decoration:none;transition:var(--tr)"><?= $l ?></a>
  <?php endforeach; ?>
</div>

<!-- ── GENERAL ──────────────────────────────────────── -->
<?php if ($tab === 'general'): ?>
<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
  <input type="hidden" name="form_action" value="save_settings">
  <input type="hidden" name="tab" value="general">
  <div style="display:grid;grid-template-columns:1fr 300px;gap:18px;align-items:start">
    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">Site Identity</span></div>
        <div class="card-body">
          <div class="form-group"><label class="form-label">Website Name</label><input type="text" name="site_name" class="form-control" value="<?= $sv('site_name','Glowelle Beauty') ?>"></div>
          <div class="form-group"><label class="form-label">Tagline</label><input type="text" name="site_tagline" class="form-control" value="<?= $sv('site_tagline','Luxury Beauty & Spa') ?>" placeholder="Luxury Beauty & Spa"></div>
          <div class="form-group"><label class="form-label">Business Hours</label><input type="text" name="site_hours" class="form-control" value="<?= $sv('site_hours') ?>" placeholder="Mon–Sat: 9AM–8PM"></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><span class="card-title">Contact Information</span></div>
        <div class="card-body">
          <div class="form-row form-row-2">
            <div class="form-group"><label class="form-label">Email</label><input type="email" name="site_email" class="form-control" value="<?= $sv('site_email') ?>"></div>
            <div class="form-group"><label class="form-label">Phone</label><input type="text" name="site_phone" class="form-control" value="<?= $sv('site_phone') ?>"></div>
          </div>
          <div class="form-group"><label class="form-label">Address</label><textarea name="site_address" class="form-control" rows="2"><?= $sv('site_address') ?></textarea></div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-lg">💾 Save Settings</button>
    </div>
    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">Site Logo</span></div>
        <div class="card-body">
          <div style="margin-bottom:12px">
            <img src="<?= SITE_URL ?>/assets/images/logo.png?<?= time() ?>" alt="Current Logo" style="max-height:60px;border-radius:var(--rsm)" onerror="this.style.display='none'">
          </div>
          <div class="img-upload-zone" onclick="document.getElementById('logoInput').click()">
            <div style="font-size:1.5rem">🖼️</div>
            <div style="font-size:.8rem;margin-top:6px;color:var(--text-mid)">Upload new logo</div>
            <div style="font-size:.7rem;color:var(--text-lt);margin-top:3px">PNG recommended (transparent bg)</div>
          </div>
          <input type="file" id="logoInput" name="logo" accept="image/*" style="display:none" onchange="previewImage(this,'logoPreview')">
          <img id="logoPreview" class="img-preview" style="display:none" alt="">
        </div>
      </div>
    </div>
  </div>
</form>

<!-- ── SOCIAL ──────────────────────────────────────── -->
<?php elseif ($tab === 'social'): ?>
<form method="POST">
  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
  <input type="hidden" name="form_action" value="save_settings">
  <div class="card" style="max-width:580px">
    <div class="card-header"><span class="card-title">Social Media & Messaging</span></div>
    <div class="card-body">
      <div class="form-group"><label class="form-label">Instagram URL</label><input type="text" name="instagram" class="form-control" value="<?= $sv('instagram') ?>" placeholder="https://instagram.com/glowelle"></div>
      <div class="form-group"><label class="form-label">Facebook URL</label><input type="text" name="facebook" class="form-control" value="<?= $sv('facebook') ?>" placeholder="https://facebook.com/glowelle"></div>
      <div class="form-group"><label class="form-label">WhatsApp Number (with country code)</label><input type="text" name="whatsapp" class="form-control" value="<?= $sv('whatsapp') ?>" placeholder="923004569821"></div>
      <!-- Dummy fields so form_action saves other fields too -->
      <input type="hidden" name="site_name" value="<?= $sv('site_name') ?>">
      <input type="hidden" name="site_tagline" value="<?= $sv('site_tagline') ?>">
      <input type="hidden" name="site_email" value="<?= $sv('site_email') ?>">
      <input type="hidden" name="site_phone" value="<?= $sv('site_phone') ?>">
      <input type="hidden" name="site_address" value="<?= $sv('site_address') ?>">
      <input type="hidden" name="site_hours" value="<?= $sv('site_hours') ?>">
      <input type="hidden" name="free_shipping_min" value="<?= $sv('free_shipping_min','3000') ?>">
      <input type="hidden" name="shipping_fee" value="<?= $sv('shipping_fee','250') ?>">
    </div>
    <div class="card-footer"><button type="submit" class="btn btn-primary">💾 Save</button></div>
  </div>
</form>

<!-- ── SHIPPING ──────────────────────────────────────── -->
<?php elseif ($tab === 'shipping'): ?>
<form method="POST">
  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
  <input type="hidden" name="form_action" value="save_settings">
  <div class="card" style="max-width:480px">
    <div class="card-header"><span class="card-title">Shipping Settings</span></div>
    <div class="card-body">
      <div class="form-group">
        <label class="form-label">Free Shipping Minimum (PKR)</label>
        <input type="number" name="free_shipping_min" class="form-control" min="0" value="<?= $sv('free_shipping_min','3000') ?>">
        <div class="form-hint">Orders above this amount get free shipping. Set 0 to always charge.</div>
      </div>
      <div class="form-group">
        <label class="form-label">Standard Shipping Fee (PKR)</label>
        <input type="number" name="shipping_fee" class="form-control" min="0" value="<?= $sv('shipping_fee','250') ?>">
      </div>
      <!-- passthrough hidden fields -->
      <input type="hidden" name="site_name" value="<?= $sv('site_name') ?>">
      <input type="hidden" name="site_tagline" value="<?= $sv('site_tagline') ?>">
      <input type="hidden" name="site_email" value="<?= $sv('site_email') ?>">
      <input type="hidden" name="site_phone" value="<?= $sv('site_phone') ?>">
      <input type="hidden" name="site_address" value="<?= $sv('site_address') ?>">
      <input type="hidden" name="site_hours" value="<?= $sv('site_hours') ?>">
      <input type="hidden" name="instagram" value="<?= $sv('instagram') ?>">
      <input type="hidden" name="facebook" value="<?= $sv('facebook') ?>">
      <input type="hidden" name="whatsapp" value="<?= $sv('whatsapp') ?>">
    </div>
    <div class="card-footer"><button type="submit" class="btn btn-primary">💾 Save</button></div>
  </div>
</form>

<!-- ── ABOUT US ──────────────────────────────────────── -->
<?php elseif ($tab === 'about'): ?>
<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
  <input type="hidden" name="form_action" value="save_about">
  <div style="display:grid;grid-template-columns:1fr 280px;gap:18px;align-items:start">
    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">About Us Content</span></div>
        <div class="card-body">
          <div class="form-group"><label class="form-label">Page Title</label><input type="text" name="title" class="form-control" value="<?= h($about['title']??'About Glowelle Beauty') ?>"></div>
          <div class="form-group">
            <label class="form-label">Content <span style="font-size:.7rem;color:var(--text-lt)">(HTML allowed)</span></label>
            <textarea name="content" class="form-control" rows="16"><?= h($about['content']??'') ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">💾 Save About Us</button>
        </div>
      </div>
    </div>
    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">About Us Image</span></div>
        <div class="card-body">
          <?php if (!empty($about['image'])): ?><div class="cur-img"><img src="<?= UPLOADS_URL.h($about['image']) ?>" alt=""><div style="font-size:.72rem;color:var(--text-lt)">Current image</div></div><?php endif; ?>
          <div class="img-upload-zone" onclick="document.getElementById('aboutImg').click()">
            <div style="font-size:1.5rem">📷</div>
            <div style="font-size:.8rem;margin-top:6px;color:var(--text-mid)">Upload image</div>
          </div>
          <input type="file" id="aboutImg" name="about_image" accept="image/*" style="display:none" onchange="previewImage(this,'aboutPreview')">
          <img id="aboutPreview" class="img-preview" style="display:none" alt="">
        </div>
      </div>
    </div>
  </div>
</form>

<!-- ── PASSWORD ──────────────────────────────────────── -->
<?php elseif ($tab === 'password'): ?>
<form method="POST">
  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
  <input type="hidden" name="form_action" value="change_password">
  <div class="card" style="max-width:420px">
    <div class="card-header"><span class="card-title">Change Admin Password</span></div>
    <div class="card-body">
      <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required placeholder="••••••••"></div>
      <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required placeholder="Min 8 characters"></div>
      <div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password"></div>
    </div>
    <div class="card-footer"><button type="submit" class="btn btn-primary">🔒 Change Password</button></div>
  </div>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
