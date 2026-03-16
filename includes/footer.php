</main>

<!-- Newsletter -->
<section class="newsletter">
  <div class="container">
    <span class="eyebrow" style="color:rgba(255,255,255,.55)">Stay in the Glow</span>
    <h2>Subscribe for Beauty Tips &amp; Offers</h2>
    <p>Get early access to new products, seasonal promotions &amp; expert beauty secrets</p>
    <form class="nl-form" onsubmit="nlSubmit(event)">
      <input type="email" placeholder="Your email address" required>
      <button type="submit" class="btn btn-gold">Subscribe</button>
    </form>
  </div>
</section>

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">

      <!-- Brand -->
      <div>
        <a href="<?= SITE_URL ?>" class="logo" style="display:inline-flex;margin-bottom:8px">
          <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="" style="height:36px"
               onerror="this.style.display='none'; document.getElementById('flogo').style.display='block'">
          <span class="foot-logo" id="flogo" style="display:none">Glowelle<em>✦</em></span>
        </a>
        <p class="foot-tagline">Your ultimate destination for premium beauty products and luxury spa &amp; salon treatments. Because you deserve to glow.</p>
        <div class="socials">
          <a href="<?= getSetting('instagram','#') ?>" class="social-btn" title="Instagram">📸</a>
          <a href="<?= getSetting('facebook','#') ?>" class="social-btn" title="Facebook">📘</a>
          <a href="https://wa.me/<?= getSetting('whatsapp','923004569821') ?>" class="social-btn" title="WhatsApp">💬</a>
        </div>
      </div>

      <!-- Quick links -->
      <div>
        <h4 class="foot-h">Quick Links</h4>
        <ul class="foot-links">
          <li><a href="<?= SITE_URL ?>">Home</a></li>
          <li><a href="<?= SITE_URL ?>/shop.php">Shop</a></li>
          <li><a href="<?= SITE_URL ?>/treatments.php">Spa &amp; Salon</a></li>
          <li><a href="<?= SITE_URL ?>/booking.php">Book Appointment</a></li>
          <li><a href="<?= SITE_URL ?>/about.php">About Us</a></li>
          <li><a href="<?= SITE_URL ?>/contact.php">Contact</a></li>
        </ul>
      </div>

      <!-- Support -->
      <div>
        <h4 class="foot-h">Customer Care</h4>
        <ul class="foot-links">
          <li><a href="<?= SITE_URL ?>/faq.php">FAQ</a></li>
          <li><a href="<?= SITE_URL ?>/account.php">My Account</a></li>
          <li><a href="<?= SITE_URL ?>/account.php?tab=orders">Track Order</a></li>
          <li><a href="<?= SITE_URL ?>/returns.php">Returns Policy</a></li>
          <li><a href="<?= SITE_URL ?>/privacy.php">Privacy Policy</a></li>
          <li><a href="<?= SITE_URL ?>/terms.php">Terms &amp; Conditions</a></li>
        </ul>
      </div>

      <!-- Contact & Newsletter -->
      <div>
        <h4 class="foot-h">Visit Us</h4>
        <div style="font-size:.8rem;color:rgba(255,255,255,.48);display:flex;flex-direction:column;gap:8px;margin-bottom:18px">
          <span>📍 <?= h(getSetting('site_address','15-B MM Alam Road, Lahore')) ?></span>
          <span>📞 <a href="tel:<?= getSetting('site_phone') ?>" style="color:rgba(255,255,255,.48)"><?= h(getSetting('site_phone','+92-300-4569821')) ?></a></span>
          <span>✉️ <a href="mailto:<?= getSetting('site_email') ?>" style="color:rgba(255,255,255,.48)"><?= h(getSetting('site_email','hello@glowelle.com')) ?></a></span>
          <span>🕐 <?= h(getSetting('site_hours','Mon–Sat 9AM–8PM')) ?></span>
        </div>
        <div class="foot-nl">
          <input type="email" placeholder="Quick subscribe..." id="footEmail">
          <button class="btn btn-gold btn-sm btn-block" onclick="quickSub()">Subscribe</button>
        </div>
      </div>
    </div>

    <div class="foot-bottom">
      <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved. Made with 💗 in Lahore.</p>
      <div style="display:flex;gap:14px">
        <a href="<?= SITE_URL ?>/privacy.php">Privacy</a>
        <a href="<?= SITE_URL ?>/terms.php">Terms</a>
        <a href="<?= SITE_URL ?>/returns.php">Returns</a>
      </div>
    </div>
  </div>
</footer>

<script>
// Scroll to top
window.addEventListener('scroll', () => {
  const btn = document.getElementById('scrollTop');
  if (btn) btn.classList.toggle('show', window.scrollY > 300);
});

// FAQ accordion
document.querySelectorAll('.faq-q').forEach(btn => {
  btn.addEventListener('click', () => {
    const item = btn.closest('.faq-item');
    const was = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
    if (!was) item.classList.add('open');
  });
});

// FAQ tab filter
document.querySelectorAll('.faq-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.faq-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    const cat = tab.dataset.cat;
    document.querySelectorAll('.faq-item').forEach(item => {
      item.style.display = (cat === 'all' || item.dataset.cat === cat) ? 'block' : 'none';
    });
  });
});

// Product tabs
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const tab = btn.dataset.tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    const pane = document.getElementById('tab-' + tab);
    if (pane) pane.classList.add('active');
  });
});

// Time slot selection
document.querySelectorAll('.tslot:not(.booked)').forEach(slot => {
  slot.addEventListener('click', () => {
    document.querySelectorAll('.tslot').forEach(s => s.classList.remove('sel'));
    slot.classList.add('sel');
    const hi = document.getElementById('selTime');
    if (hi) hi.value = slot.dataset.time;
    const disp = document.getElementById('sumTime');
    if (disp) disp.textContent = slot.dataset.time;
  });
});

// Cart AJAX
function addToCart(productId, qty = 1) {
  fetch('<?= SITE_URL ?>/cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=add&product_id=' + productId + '&qty=' + qty + '&csrf=<?= csrf() ?>'
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      showToast('Added to cart! 🛒');
      document.querySelectorAll('#cartCount,.cart-count').forEach(el => el.textContent = d.count || '');
    } else {
      showToast(d.msg || 'Error', 'error');
    }
  })
  .catch(() => showToast('Something went wrong', 'error'));
}

function updateQtyLocal(id, delta) {
  const inp = document.getElementById('qty-' + id);
  if (inp) inp.value = Math.max(1, parseInt(inp.value) + delta);
}

function showToast(msg, type = 'success') {
  const t = document.createElement('div');
  t.className = 'toast';
  t.style.background = type === 'success' ? 'var(--pink-dark)' : '#c0392b';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3000);
}

function nlSubmit(e) { e.preventDefault(); showToast('Thank you for subscribing! ✨'); e.target.reset(); }
function quickSub() {
  const v = document.getElementById('footEmail');
  if (v && v.value) { showToast('Subscribed! ✨'); v.value = ''; }
}

// Booking treatment summary
function updateBookSummary(sel) {
  const opt = sel.options[sel.selectedIndex];
  const s = document.getElementById('bookSummary');
  if (!s) return;
  if (!sel.value) {
    s.innerHTML = '<p style="color:var(--text-lt);font-size:.84rem;text-align:center;padding:14px">Select a treatment to see details</p>';
    return;
  }
  const name = opt.text.split(' — ')[0];
  const price = parseInt(opt.dataset.price || 0);
  const dur = opt.dataset.dur || '—';
  s.innerHTML = `
    <div style="display:flex;flex-direction:column;gap:10px">
      <div class="orow"><span>Treatment</span><span style="font-weight:600;text-align:right;max-width:55%">${name}</span></div>
      <div class="orow"><span>Duration</span><span style="font-weight:600">${dur} min</span></div>
      <div class="orow"><span>Date</span><span id="sumDate" style="font-weight:600">${document.getElementById('apptDate')?.value || '—'}</span></div>
      <div class="orow"><span>Time</span><span id="sumTime" style="font-weight:600">—</span></div>
      <div class="orow total"><span>Total</span><span>PKR ${price.toLocaleString()}</span></div>
    </div>`;
}

// Gallery
function switchImg(src) {
  const main = document.getElementById('mainImg');
  if (main) main.src = src;
}
</script>
</body>
</html>
