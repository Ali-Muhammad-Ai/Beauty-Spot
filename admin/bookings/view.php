<?php
require_once __DIR__ . '/../includes/init.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$s  = $db->prepare("SELECT a.*,t.name t_name,t.duration_minutes,t.description t_desc FROM appointments a LEFT JOIN treatments t ON a.treatment_id=t.id WHERE a.id=?");
$s->execute([$id]); $b = $s->fetch();
if (!$b) aRedirect('bookings/');

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['status'])) {
    if (!aVerifyCsrf($_POST['csrf']??'')) { aFlash('error','Invalid request'); } else {
        $db->prepare("UPDATE appointments SET status=?,notes=? WHERE id=?")->execute([$_POST['status'],trim($_POST['notes']??''),$id]);
        aFlash('success','Appointment updated');
        redirect($_SERVER['REQUEST_URI']);
    }
}

$pageTitle  = 'Appointment #' . $id;
$breadcrumb = ['Appointments' => ADMIN_URL.'/bookings/', '#'.$id => null];
require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= ADMIN_URL ?>/bookings/" class="btn btn-outline mb-16">← Back</a>

<div class="order-detail-grid">
  <div>
    <div class="card">
      <div class="card-header"><span class="card-title">Appointment Details</span></div>
      <div class="card-body">
        <div class="detail-row"><span class="detail-label">Client</span><span class="fw-600"><?= h($b['customer_name']) ?></span></div>
        <div class="detail-row"><span class="detail-label">Email</span><span><?= h($b['customer_email']) ?></span></div>
        <div class="detail-row"><span class="detail-label">Phone</span><span><?= h($b['customer_phone']??'—') ?></span></div>
        <div class="detail-row"><span class="detail-label">Treatment</span><span class="fw-600 text-pink"><?= h($b['t_name']??'—') ?></span></div>
        <div class="detail-row"><span class="detail-label">Duration</span><span><?= $b['duration_minutes']??'—' ?> minutes</span></div>
        <div class="detail-row"><span class="detail-label">Date</span><span class="fw-600"><?= date('l, F d, Y', strtotime($b['appointment_date'])) ?></span></div>
        <div class="detail-row"><span class="detail-label">Time</span><span class="fw-600"><?= date('g:i A', strtotime($b['appointment_time'])) ?></span></div>
        <div class="detail-row"><span class="detail-label">Price</span><span class="fw-600 text-pink" style="font-size:1rem"><?= formatPrice($b['total_price']??0) ?></span></div>
        <div class="detail-row"><span class="detail-label">Booked On</span><span><?= date('M d, Y H:i', strtotime($b['created_at'])) ?></span></div>
        <?php if ($b['notes']): ?>
        <div style="margin-top:12px;padding:12px;background:var(--cream);border-radius:var(--rsm);font-size:.83rem">
          <div class="text-muted" style="font-size:.7rem;margin-bottom:4px">CLIENT NOTES</div>
          <?= h($b['notes']) ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-header"><span class="card-title">Update Appointment</span></div>
      <div class="card-body">
        <div style="text-align:center;margin-bottom:14px">
          <span class="badge badge-<?= $b['status'] ?>" style="font-size:.85rem;padding:6px 16px"><?= ucfirst(str_replace('_',' ',$b['status'])) ?></span>
        </div>
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= aCsrf() ?>">
          <div class="form-group"><label class="form-label">Status</label>
            <select name="status" class="form-control">
              <?php foreach (['pending','confirmed','completed','cancelled','no_show'] as $st): ?>
              <option value="<?= $st ?>" <?= $b['status']===$st?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$st)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Staff Notes</label>
            <textarea name="notes" class="form-control" rows="3" placeholder="Internal notes…"><?= h($b['notes']??'') ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-block">Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
