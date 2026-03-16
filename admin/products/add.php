<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();

$editId  = (int)($_GET['edit'] ?? 0);
$prod    = null;
$isEdit  = false;

if ($editId) {
    $s = $db->prepare("SELECT * FROM products WHERE id=?"); $s->execute([$editId]); $prod = $s->fetch();
    if (!$prod) aRedirect('products/');
    $isEdit = true;
}

$pageTitle  = $isEdit ? 'Edit Product' : 'Add Product';
$breadcrumb = ['Products' => ADMIN_URL.'/products/', $pageTitle => null];

$errors = [];
$cats   = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aVerifyCsrf($_POST['csrf'] ?? '')) { $errors[] = 'Invalid CSRF token'; }
    else {
        $name    = trim($_POST['name'] ?? '');
        $catId   = (int)($_POST['category_id'] ?? 0);
        $price   = (float)($_POST['price'] ?? 0);
        $saleP   = $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
        $stock   = (int)($_POST['stock_qty'] ?? 0);
        $sku     = trim($_POST['sku'] ?? '');
        $shortD  = trim($_POST['short_description'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $ingr    = trim($_POST['ingredients'] ?? '');
        $htu     = trim($_POST['how_to_use'] ?? '');
        $feat    = isset($_POST['is_featured']) ? 1 : 0;
        $best    = isset($_POST['is_bestseller']) ? 1 : 0;
        $active  = isset($_POST['is_active']) ? 1 : 0;

        if (!$name)   $errors[] = 'Product name is required';
        if ($price<=0) $errors[] = 'Price must be greater than 0';

        if (empty($errors)) {
            $slug = generateSlug($name);
            // Handle duplicate slug
            $slugCheck = $db->prepare("SELECT id FROM products WHERE slug=? AND id!=?");
            $slugCheck->execute([$slug, $editId ?: 0]);
            if ($slugCheck->fetch()) $slug .= '-' . time();

            // Image upload
            $imgPath = $prod['image'] ?? null;
            if (!empty($_FILES['image']['name'])) {
                $up = uploadImage($_FILES['image'], 'products');
                if ($up['ok']) { $imgPath = $up['filename']; }
                else $errors[] = $up['msg'];
            }

            if (empty($errors)) {
                if ($isEdit) {
                    $db->prepare("UPDATE products SET category_id=?,name=?,slug=?,short_description=?,description=?,ingredients=?,how_to_use=?,price=?,sale_price=?,stock_qty=?,sku=?,image=?,is_featured=?,is_bestseller=?,is_active=? WHERE id=?")
                       ->execute([$catId,$name,$slug,$shortD,$desc,$ingr,$htu,$price,$saleP,$stock,$sku,$imgPath,$feat,$best,$active,$editId]);
                    aFlash('success', 'Product updated successfully');
                } else {
                    $db->prepare("INSERT INTO products(category_id,name,slug,short_description,description,ingredients,how_to_use,price,sale_price,stock_qty,sku,image,is_featured,is_bestseller,is_active) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                       ->execute([$catId,$name,$slug,$shortD,$desc,$ingr,$htu,$price,$saleP,$stock,$sku,$imgPath,$feat,$best,$active]);
                    aFlash('success', 'Product added successfully');
                }
                aRedirect('products/');
            }
        }
    }
    // Repopulate
    $prod = $_POST;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex-between mb-16">
  <div></div>
  <a href="<?= ADMIN_URL ?>/products/" class="btn btn-outline">← Back to Products</a>
</div>

<?php foreach ($errors as $e): ?><div class="alert alert-error"><span>✗</span><?= h($e) ?></div><?php endforeach; ?>

<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= aCsrf() ?>">

  <div style="display:grid;grid-template-columns:1fr 320px;gap:18px;align-items:start">

    <!-- Left column -->
    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">Product Information</span></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Product Name <span class="req">*</span></label>
            <input type="text" name="name" class="form-control" required value="<?= h($prod['name']??'') ?>" placeholder="e.g. Rose Glow Serum">
          </div>
          <div class="form-group">
            <label class="form-label">Short Description</label>
            <input type="text" name="short_description" class="form-control" value="<?= h($prod['short_description']??'') ?>" placeholder="Brief tagline (max 120 chars)" maxlength="500">
          </div>
          <div class="form-group">
            <label class="form-label">Full Description</label>
            <textarea name="description" class="form-control" rows="5" placeholder="Detailed product description…"><?= h($prod['description']??'') ?></textarea>
          </div>
          <div class="form-row form-row-2">
            <div class="form-group">
              <label class="form-label">Ingredients</label>
              <textarea name="ingredients" class="form-control" rows="3" placeholder="Rose Hip Oil, Vitamin C…"><?= h($prod['ingredients']??'') ?></textarea>
            </div>
            <div class="form-group">
              <label class="form-label">How to Use</label>
              <textarea name="how_to_use" class="form-control" rows="3" placeholder="Apply 2-3 drops to clean skin…"><?= h($prod['how_to_use']??'') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">Pricing & Inventory</span></div>
        <div class="card-body">
          <div class="form-row form-row-3">
            <div class="form-group">
              <label class="form-label">Regular Price (PKR) <span class="req">*</span></label>
              <input type="number" name="price" class="form-control" required min="0" step="0.01" value="<?= h($prod['price']??'') ?>" placeholder="2500">
            </div>
            <div class="form-group">
              <label class="form-label">Sale Price (PKR)</label>
              <input type="number" name="sale_price" class="form-control" min="0" step="0.01" value="<?= h($prod['sale_price']??'') ?>" placeholder="Leave empty for none">
            </div>
            <div class="form-group">
              <label class="form-label">Stock Quantity <span class="req">*</span></label>
              <input type="number" name="stock_qty" class="form-control" required min="0" value="<?= h($prod['stock_qty']??0) ?>">
            </div>
          </div>
          <div class="form-row form-row-2">
            <div class="form-group">
              <label class="form-label">SKU</label>
              <input type="text" name="sku" class="form-control" value="<?= h($prod['sku']??'') ?>" placeholder="SKN-001">
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <select name="category_id" class="form-control">
                <option value="">— No Category —</option>
                <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($prod['category_id']??'')==$c['id']?'selected':'' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right column -->
    <div>
      <div class="card">
        <div class="card-header"><span class="card-title">Product Image</span></div>
        <div class="card-body">
          <?php if (!empty($prod['image'])): ?>
          <div class="cur-img">
            <img src="<?= UPLOADS_URL . h($prod['image']) ?>" alt="">
            <div style="font-size:.75rem;color:var(--text-lt)">Current image</div>
          </div>
          <?php endif; ?>
          <div class="img-upload-zone" onclick="document.getElementById('imgInput').click()">
            <div style="font-size:1.8rem;margin-bottom:8px">📷</div>
            <div style="font-size:.82rem;color:var(--text-mid)">Click to upload image</div>
            <div style="font-size:.72rem;color:var(--text-lt);margin-top:4px">JPG, PNG, WEBP — Max 5MB</div>
          </div>
          <input type="file" id="imgInput" name="image" accept="image/*" style="display:none" onchange="previewImage(this,'imgPreview')">
          <img id="imgPreview" class="img-preview" style="display:none" alt="">
        </div>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">Product Options</span></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:12px">
          <label class="form-check"><input type="checkbox" name="is_active" value="1" <?= ($prod['is_active']??1)?'checked':'' ?>> Active (visible on website)</label>
          <label class="form-check"><input type="checkbox" name="is_featured" value="1" <?= ($prod['is_featured']??0)?'checked':'' ?>> Featured on homepage</label>
          <label class="form-check"><input type="checkbox" name="is_bestseller" value="1" <?= ($prod['is_bestseller']??0)?'checked':'' ?>> Mark as Bestseller</label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">
        <?= $isEdit ? '💾 Update Product' : '➕ Add Product' ?>
      </button>
      <?php if ($isEdit): ?>
      <a href="<?= SITE_URL ?>/product.php?id=<?= $editId ?>" target="_blank" class="btn btn-outline btn-block" style="margin-top:8px">🌐 View on Website</a>
      <?php endif; ?>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
