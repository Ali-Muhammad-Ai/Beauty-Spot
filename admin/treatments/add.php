<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();

$editId = (int)($_GET['edit'] ?? 0);
$treat  = null; $isEdit = false;

if ($editId) {
    $s = $db->prepare("SELECT * FROM treatments WHERE id=?"); $s->execute([$editId]); $treat = $s->fetch();
    if (!$treat) aRedirect('treatments/');
    $isEdit = true;
}

$pageTitle  = $isEdit ? 'Edit Treatment' : 'Add Treatment';
$breadcrumb = ['Treatments' => ADMIN_URL.'/treatments/', $pageTitle => null];
$errors     = [];
$tCats      = $db->query("SELECT * FROM treatment_categories WHERE is_active=1 ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aVerifyCsrf($_POST['csrf']??'')) { $errors[]='Invalid CSRF token'; } else {
        $name    = trim($_POST['name']??'');
        $catId   = (int)($_POST['category_id']??0);
        $price   = (float)($_POST['price']??0);
        $dur     = (int)($_POST['duration_minutes']??60);
        $shortD  = trim($_POST['short_description']??'');
        $desc    = trim($_POST['description']??'');
        $ben     = trim($_POST['benefits']??'');
        $feat    = isset($_POST['is_featured'])?1:0;
        $active  = isset($_POST['is_active'])?1:0;

        if (!$name)    $errors[]='Treatment name is required';
        if ($price<=0) $errors[]='Price must be greater than 0';
        if ($dur<=0)   $errors[]='Duration must be greater than 0';

        if (empty($errors)) {
            $slug = generateSlug($name);
            $sc = $db->prepare("SELECT id FROM treatments WHERE slug=? AND id!=?"); $sc->execute([$slug,$editId?:0]);
            if ($sc->fetch()) $slug .= '-' . time();

            $imgPath = $treat['image'] ?? null;
            if (!empty($_FILES['image']['name'])) {
                $up = uploadImage($_FILES['image'], 'treatments');
                if ($up['ok']) $imgPath = $up['filename'];
                else $errors[] = $up['msg'];
            }

            if (empty($errors)) {
                if ($isEdit) {
                    $db->prepare("UPDATE treatments SET category_id=?,name=?,slug=?,short_description=?,description=?,benefits=?,duration_minutes=?,price=?,image=?,is_featured=?,is_active=? WHERE id=?")
                       ->execute([$catId,$name,$slug,$shortD,$desc,$ben,$dur,$price,$imgPath,$feat,$active,$editId]);
                    aFlash('success','Treatment updated successfully');
                } else {
                    $db->prepare("INSERT INTO treatments(category_id,name,slug,short_description,description,benefits,duration_minutes,price,image,is_featured,is_active) VALUES(?,?,?,?,?,?,?,?,?,?,?)")
                       ->execute([$catId,$name,$slug,$shortD,$desc,$ben,$dur,$price,$imgPath,$feat,$active]);
                    aFlash('success','Treatment added successfully');
                }
                aRedirect('treatments/');
            }
        }
    }
    $treat = $_POST;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between mb-16">
  <div></div>
  <a href="<?= ADMIN_URL ?>/treatments/" class="btn btn-outline">← Back to Treatments</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-error"><span>✗</span><?= h($e) ?></div><?php endforeach; ?>

<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
  <div style="display:grid;grid-template-columns:1fr 300px;gap:18px;align-items:start">

    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">Treatment Information</span></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Treatment Name <span class="req">*</span></label>
            <input type="text" name="name" class="form-control" required value="<?= h($treat['name']??'') ?>" placeholder="e.g. Signature Rose Facial">
          </div>
          <div class="form-group">
            <label class="form-label">Short Description</label>
            <input type="text" name="short_description" class="form-control" value="<?= h($treat['short_description']??'') ?>" placeholder="Brief tagline shown on cards">
          </div>
          <div class="form-group">
            <label class="form-label">Full Description</label>
            <textarea name="description" class="form-control" rows="4" placeholder="Detailed treatment description…"><?= h($treat['description']??'') ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Benefits <span style="font-size:.7rem;color:var(--text-lt)">(one per line)</span></label>
            <textarea name="benefits" class="form-control" rows="4" placeholder="Deep pore cleansing&#10;Skin brightening&#10;Long-lasting hydration"><?= h($treat['benefits']??'') ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">Details & Pricing</span></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-control">
              <option value="">— No Category —</option>
              <?php foreach ($tCats as $c): ?><option value="<?= $c['id'] ?>" <?= ($treat['category_id']??'')==$c['id']?'selected':'' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Price (PKR) <span class="req">*</span></label>
            <input type="number" name="price" class="form-control" required min="0" step="0.01" value="<?= h($treat['price']??'') ?>" placeholder="4500">
          </div>
          <div class="form-group">
            <label class="form-label">Duration (minutes) <span class="req">*</span></label>
            <input type="number" name="duration_minutes" class="form-control" required min="15" step="15" value="<?= h($treat['duration_minutes']??60) ?>" placeholder="60">
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">Image</span></div>
        <div class="card-body">
          <?php if (!empty($treat['image'])): ?>
          <div class="cur-img"><img src="<?= UPLOADS_URL.h($treat['image']) ?>" alt=""><div style="font-size:.75rem;color:var(--text-lt)">Current image</div></div>
          <?php endif; ?>
          <div class="img-upload-zone" onclick="document.getElementById('imgInput').click()">
            <div style="font-size:1.8rem;margin-bottom:6px">📷</div>
            <div style="font-size:.8rem;color:var(--text-mid)">Click to upload</div>
            <div style="font-size:.7rem;color:var(--text-lt);margin-top:3px">JPG, PNG, WEBP — Max 5MB</div>
          </div>
          <input type="file" id="imgInput" name="image" accept="image/*" style="display:none" onchange="previewImage(this,'imgPreview')">
          <img id="imgPreview" class="img-preview" style="display:none" alt="">
        </div>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">Options</span></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:12px">
          <label class="form-check"><input type="checkbox" name="is_active" value="1" <?= ($treat['is_active']??1)?'checked':'' ?>> Active (bookable)</label>
          <label class="form-check"><input type="checkbox" name="is_featured" value="1" <?= ($treat['is_featured']??0)?'checked':'' ?>> Featured on homepage</label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">
        <?= $isEdit ? '💾 Update Treatment' : '➕ Add Treatment' ?>
      </button>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
