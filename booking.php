<?php
require_once 'includes/config.php';
$db = getDB(); $pageTitle = 'Book Appointment';
$preId   = (int)($_GET['treatment'] ?? 0);
$treats  = $db->query("SELECT t.*,tc.name cat_name FROM treatments t LEFT JOIN treatment_categories tc ON t.category_id=tc.id WHERE t.is_active=1 ORDER BY tc.name,t.name")->fetchAll();
$selTreat = null; foreach ($treats as $t) { if ($t['id'] == $preId) { $selTreat = $t; break; } }

$times   = ['09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30','13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30','17:00','17:30','18:00','18:30'];
$success = $error = '';
$bookedSlots = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tid   = (int)($_POST['treatment_id'] ?? 0);
    $cname = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['customer_email'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $date  = $_POST['appointment_date'] ?? '';
    $time  = $_POST['appointment_time'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $errs  = [];
    if (!$tid)                                         $errs[] = 'Please select a treatment';
    if (!$cname)                                       $errs[] = 'Name required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))    $errs[] = 'Valid email required';
    if (!$phone)                                       $errs[] = 'Phone required';
    if (!$date || strtotime($date) < strtotime('today')) $errs[] = 'Choose a valid future date';
    if (!$time)                                        $errs[] = 'Select a time slot';
    if (empty($errs)) {
        // Check slot availability
        $chk = $db->prepare("SELECT id FROM appointments WHERE treatment_id=? AND appointment_date=? AND appointment_time=? AND status NOT IN('cancelled')");
        $chk->execute([$tid, $date, $time]);
        if ($chk->fetch()) {
            $error = 'This time slot is already booked. Please choose another time.';
        } else {
            $td = $db->prepare("SELECT price FROM treatments WHERE id=?");
            $td->execute([$tid]); $tdata = $td->fetch();
            $custId = $_SESSION['cust_id'] ?? null;
            $db->prepare("INSERT INTO appointments(customer_id,treatment_id,customer_name,customer_email,customer_phone,appointment_date,appointment_time,notes,total_price)VALUES(?,?,?,?,?,?,?,?,?)")
               ->execute([$custId,$tid,$cname,$email,$phone,$date,$time,$notes,$tdata['price']]);
            $success = "🎉 Appointment booked! We'll confirm via phone/email within 24 hours.";
        }
    } else { $error = implode('<br>', $errs); }
}

// Fetch booked slots for the selected treatment/date
if ($preId && isset($_POST['appointment_date'])) {
    $bs = $db->prepare("SELECT appointment_time FROM appointments WHERE treatment_id=? AND appointment_date=? AND status NOT IN('cancelled')");
    $bs->execute([$preId, $_POST['appointment_date']??'']);
    $bookedSlots = array_column($bs->fetchAll(), 'appointment_time');
}

require_once 'includes/header.php';
?>

<div class="page-hdr">
  <div class="container">
    <h1>Book an Appointment</h1>
    <p>Schedule your luxury spa or salon experience</p>
  </div>
</div>

<div class="container" style="padding:36px 24px">
<?php if ($success): ?><div class="flash flash-success"><span>✓</span><?= h($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="flash flash-error"><span>✗</span><?= $error ?></div><?php endif; ?>

<div class="book-layout">
  <div class="form-card">
    <h3 style="font-family:var(--fd);font-size:1.2rem;margin-bottom:20px">Appointment Details</h3>
    <form method="POST" id="bookForm">
      <div class="form-group">
        <label class="form-label">Select Treatment *</label>
        <select name="treatment_id" class="form-control" required onchange="updateBookSummary(this)">
          <option value="">— Choose a Treatment —</option>
          <?php
          $lastCat = '';
          foreach ($treats as $t):
            if ($lastCat !== ($t['cat_name']??'')) {
              if ($lastCat) echo '</optgroup>';
              echo '<optgroup label="'.h($t['cat_name']??'').'">'; $lastCat = $t['cat_name']??'';
            }
          ?>
          <option value="<?= $t['id'] ?>" data-price="<?= $t['price'] ?>" data-dur="<?= $t['duration_minutes'] ?>" <?= $preId===$t['id']?'selected':'' ?>>
            <?= h($t['name']) ?> — <?= formatPrice($t['price']) ?> (<?= $t['duration_minutes'] ?>min)
          </option>
          <?php endforeach; if ($lastCat) echo '</optgroup>'; ?>
        </select>
      </div>

      <div class="form-row">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="customer_name" class="form-control" required placeholder="Your name" value="<?= isLoggedIn()?h($_SESSION['cust_name']??''):'' ?>"></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="customer_email" class="form-control" required placeholder="your@email.com" value="<?= isLoggedIn()?h($_SESSION['cust_email']??''):'' ?>"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Phone *</label><input type="tel" name="customer_phone" class="form-control" required placeholder="+92-300-0000000"></div>
        <div class="form-group">
          <label class="form-label">Date *</label>
          <input type="date" name="appointment_date" id="apptDate" class="form-control" required min="<?= date('Y-m-d') ?>" onchange="document.getElementById('sumDate').textContent=this.value">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Select Time Slot *</label>
        <input type="hidden" name="appointment_time" id="selTime" required>
        <div class="time-slots">
          <?php foreach ($times as $t): $booked = in_array($t, $bookedSlots); ?>
          <div class="tslot <?= $booked?'booked':'' ?>" data-time="<?= $t ?>" <?= $booked?'title="Already booked"':'' ?>><?= $t ?></div>
          <?php endforeach; ?>
        </div>
        <p class="form-hint">Click a time to select. Gray = already booked.</p>
      </div>

      <div class="form-group"><label class="form-label">Special Requests</label><textarea name="notes" class="form-control" rows="3" placeholder="Allergies, preferences, anything special…"></textarea></div>

      <button type="submit" class="btn btn-primary btn-lg btn-block">✨ Confirm Booking</button>
      <p style="text-align:center;margin-top:10px;font-size:.73rem;color:var(--text-lt)">Free cancellation up to 24 hours before appointment</p>
    </form>
  </div>

  <!-- Summary panel -->
  <div>
    <div class="book-summary">
      <h4 style="font-family:var(--fd);font-size:1.05rem;margin-bottom:14px">Booking Summary</h4>
      <div id="bookSummary">
        <p style="color:var(--text-lt);font-size:.84rem;text-align:center;padding:14px">Select a treatment to see details</p>
      </div>
    </div>

    <div style="background:var(--pink-soft);border-radius:var(--r);padding:18px;margin-top:14px">
      <h4 style="font-family:var(--fd);font-size:.95rem;margin-bottom:10px">📋 Booking Policy</h4>
      <ul style="font-size:.77rem;color:var(--text-mid);list-style:none;display:flex;flex-direction:column;gap:7px">
        <li>✓ Free cancellation 24+ hours in advance</li>
        <li>✓ Arrive 10 minutes before appointment</li>
        <li>✓ Complimentary consultation included</li>
        <li>✓ Confirmation via phone &amp; email</li>
        <li>⚠ 50% fee for cancellations within 24 hours</li>
      </ul>
    </div>

    <div style="background:#fff;border-radius:var(--r);padding:18px;margin-top:14px;border:1px solid var(--cream-mid)">
      <h4 style="font-family:var(--fd);font-size:.95rem;margin-bottom:10px">📞 Contact Us</h4>
      <p style="font-size:.8rem;color:var(--text-lt);line-height:1.7"><?= h(getSetting('site_phone')) ?><br><?= h(getSetting('site_email')) ?><br><?= h(getSetting('site_hours')) ?></p>
    </div>
  </div>
</div>
</div>

<script>
// Pre-update if treatment was pre-selected
const treatSel = document.querySelector('select[name=treatment_id]');
if (treatSel && treatSel.value) updateBookSummary(treatSel);
</script>

<?php require_once 'includes/footer.php'; ?>
