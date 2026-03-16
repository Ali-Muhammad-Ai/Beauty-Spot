  </div><!-- .page-body -->
</div><!-- .main-area -->
</div><!-- .admin-wrap -->

<script>
// ── Global admin JS ────────────────────────────────────────
const ADMIN_URL = '<?= ADMIN_URL ?>';
const SITE_URL  = '<?= SITE_URL ?>';
const CSRF      = '<?= aCsrf() ?>';

// Toast notification
function showToast(msg, type = 'success') {
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.textContent = msg;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 3200);
}

// Confirm delete
function confirmDelete(msg = 'Are you sure you want to delete this? This cannot be undone.') {
  return confirm(msg);
}

// Image preview on file input change
function previewImage(input, previewId) {
  const file = input.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const img = document.getElementById(previewId);
    if (img) { img.src = e.target.result; img.style.display = 'block'; }
  };
  reader.readAsDataURL(file);
}

// AJAX status update
function updateStatus(url, data, callback) {
  fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ ...data, csrf: CSRF })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) { showToast(d.msg || 'Updated!'); if (callback) callback(d); }
    else showToast(d.msg || 'Error', 'error');
  })
  .catch(() => showToast('Request failed', 'error'));
}

// Mobile sidebar close on outside click
document.addEventListener('click', e => {
  const sb = document.getElementById('sidebar');
  if (sb && sb.classList.contains('open') && !sb.contains(e.target) && !e.target.closest('.tb-hamburger')) {
    sb.classList.remove('open');
  }
});

// Modal helpers
function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open')); });
</script>
</body>
</html>
