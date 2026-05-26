<?php
require_once __DIR__ . '/includes/functions.php';

if (customer_logged_in()) redirect('/account.php');

$current_page = 'login';
$page_title = 'Sign In - ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>
<script>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>

<style>
.auth-wrap { max-width: 460px; margin: 0 auto; padding: 40px 24px 80px; }
.auth-card {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  padding: 36px 32px;
  box-shadow: var(--shadow-card);
}
.auth-card h2 {
  font-family: 'Fraunces', serif;
  font-style: italic;
  color: var(--primary-dark);
  text-align: center;
  margin-bottom: 8px;
}
.auth-card .sub {
  text-align: center;
  color: var(--muted);
  font-size: 0.95rem;
  margin-bottom: 28px;
}
.auth-card .hindi {
  font-family: 'Tiro Devanagari Hindi', serif;
  color: var(--accent);
  font-size: 1rem;
  text-align: center;
  margin-bottom: 4px;
}
.phone-input {
  display: flex;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-sm);
  overflow: hidden;
  background: white;
}
.phone-input:focus-within {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.08);
}
.phone-input .cc {
  padding: 13px 14px;
  background: var(--bg-paper);
  border-right: 1px solid var(--paper-line);
  font-weight: 600;
  color: var(--ink-soft);
  font-size: 0.95rem;
}
.phone-input input {
  flex: 1;
  border: none;
  padding: 13px 14px;
  font-size: 0.95rem;
  outline: none;
  background: transparent;
}
.otp-grid {
  display: flex;
  gap: 10px;
  margin: 20px 0;
  justify-content: center;
}
.otp-cell {
  width: 48px; height: 56px;
  text-align: center;
  font-size: 1.4rem;
  font-weight: 600;
  border: 2px solid var(--paper-line);
  border-radius: var(--r-sm);
  background: white;
  outline: none;
  font-family: 'Fraunces', serif;
}
.otp-cell:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.08);
}
.resend-row {
  text-align: center;
  margin-top: 16px;
  font-size: 0.86rem;
  color: var(--muted);
}
.resend-row a, .resend-row button {
  color: var(--primary);
  font-weight: 600;
  background: none;
  border: none;
  cursor: pointer;
  font-size: inherit;
  padding: 0;
}
.resend-row a:hover, .resend-row button:hover { text-decoration: underline; }
.step-back {
  display: inline-flex; align-items: center; gap: 6px;
  color: var(--muted);
  font-size: 0.86rem;
  background: none; border: none; cursor: pointer;
  margin-bottom: 16px;
}
.step-back:hover { color: var(--primary); }
.auth-msg {
  margin-top: 14px;
  padding: 10px 14px;
  border-radius: var(--r-sm);
  font-size: 0.88rem;
  display: none;
}
.auth-msg.show { display: block; }
.auth-msg.error { background: #fdecea; color: #b13228; }
.auth-msg.success { background: #e8f5e9; color: #2e6b30; }
.auth-msg.info { background: #e3f2fd; color: #1565c0; }
.brand-bit {
  text-align: center;
  margin-bottom: 24px;
}
.brand-bit .symbol {
  font-family: 'Tiro Devanagari Hindi', serif;
  font-size: 2.2rem;
  color: var(--primary);
  font-style: italic;
  display: block;
  line-height: 1;
}
</style>

<div class="auth-wrap">

 <div class="brand-bit">
    <img src="/assets/img/logo.png" alt="Payodhara" style="max-width: 180px; margin: 0 auto;">
    <p class="hindi">स्वागत है</p>
</div>

  <div class="auth-card">

    <!-- STEP 1: phone -->
    <div id="step-phone">
      <h2>Sign In with WhatsApp</h2>
      <p class="sub">We will send a one-time code to your WhatsApp</p>

      <div class="form-group">
        <label>Your Name <span class="form-help" style="display:inline;">(only for new sign-ups)</span></label>
        <input type="text" class="form-control" id="custName" placeholder="e.g. Priya Sharma" autocomplete="name">
      </div>

      <div class="form-group">
        <label>WhatsApp Number <span class="required">*</span></label>
        <div class="phone-input">
          <span class="cc">+91</span>
          <input type="tel" id="phoneInput" placeholder="10-digit mobile" maxlength="15" autocomplete="tel" inputmode="numeric">
        </div>
        <div class="form-help">We will message you on WhatsApp. Standard rates may apply.</div>
      </div>

      <button class="btn btn-primary btn-block" id="sendBtn">Send OTP to WhatsApp</button>
      <div class="auth-msg" id="phoneMsg"></div>
    </div>

    <!-- STEP 2: OTP -->
    <div id="step-otp" style="display:none;">
      <button class="step-back" id="backBtn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
        Change number
      </button>

      <h2>Enter the OTP</h2>
      <p class="sub">We sent a <?= OTP_LENGTH ?>-digit code to your WhatsApp <span id="phoneDisp"></span></p>

      <div class="otp-grid" id="otpGrid">
        <?php for ($i = 0; $i < OTP_LENGTH; $i++): ?>
        <input type="tel" class="otp-cell" maxlength="1" inputmode="numeric" autocomplete="one-time-code">
        <?php endfor; ?>
      </div>

      <button class="btn btn-primary btn-block" id="verifyBtn">Verify &amp; Sign In</button>
      <div class="auth-msg" id="otpMsg"></div>

      <div class="resend-row" id="resendRow">
        Did not get it? <button id="resendBtn">Resend OTP</button>
      </div>
    </div>

  </div>

  <p style="text-align: center; color: var(--muted); font-size: 0.84rem; margin-top: 20px;">
    By continuing you agree to our <a href="/page.php?slug=terms" style="color: var(--primary);">Terms</a>
    and <a href="/page.php?slug=privacy-policy" style="color: var(--primary);">Privacy Policy</a>.
  </p>
</div>

<script>
const OTP_LEN = <?= OTP_LENGTH ?>;
const RESEND_SEC = <?= OTP_RESEND_SECONDS ?>;

const $ = id => document.getElementById(id);

function showMsg(elId, text, type) {
  const el = $(elId);
  el.className = 'auth-msg show ' + (type || 'error');
  el.textContent = text;
}
function hideMsg(elId) {
  $(elId).classList.remove('show');
}

/* ─── STEP 1: send OTP ───────────────────── */
$('sendBtn').addEventListener('click', async () => {
  const phone = $('phoneInput').value.trim();
  const name = $('custName').value.trim();
  if (!phone) return showMsg('phoneMsg', 'Enter your WhatsApp number.');

  const btn = $('sendBtn');
  btn.disabled = true; btn.textContent = 'Sending...';
  hideMsg('phoneMsg');

  try {
    const res = await fetch('/api/whatsapp-send-otp.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ phone, csrf_token: window.CSRF_TOKEN })
    });
    const d = await res.json();
    if (!d.ok) {
      showMsg('phoneMsg', d.message || 'Could not send OTP.');
      btn.disabled = false; btn.textContent = 'Send OTP to WhatsApp';
      return;
    }
    /* keep name in session storage for verify step */
    sessionStorage.setItem('cust_name', name);
    $('phoneDisp').textContent = d.phone_display || '';
    $('step-phone').style.display = 'none';
    $('step-otp').style.display   = '';
    $('otpGrid').firstElementChild.focus();
    startResendTimer();
    btn.disabled = false; btn.textContent = 'Send OTP to WhatsApp';
  } catch (e) {
    showMsg('phoneMsg', 'Network error. Please try again.');
    btn.disabled = false; btn.textContent = 'Send OTP to WhatsApp';
  }
});

/* ─── STEP 2: OTP cells ─────────────────── */
const cells = Array.from(document.querySelectorAll('.otp-cell'));
cells.forEach((cell, i) => {
  cell.addEventListener('input', e => {
    cell.value = cell.value.replace(/\D/g, '').slice(0, 1);
    if (cell.value && i < cells.length - 1) cells[i + 1].focus();
    if (cells.every(c => c.value)) $('verifyBtn').focus();
  });
  cell.addEventListener('keydown', e => {
    if (e.key === 'Backspace' && !cell.value && i > 0) cells[i - 1].focus();
  });
  cell.addEventListener('paste', e => {
    e.preventDefault();
    const data = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, OTP_LEN);
    cells.forEach((c, idx) => c.value = data[idx] || '');
    if (data.length === OTP_LEN) $('verifyBtn').focus();
  });
});

$('verifyBtn').addEventListener('click', async () => {
  const code = cells.map(c => c.value).join('');
  if (code.length !== OTP_LEN) return showMsg('otpMsg', 'Enter all ' + OTP_LEN + ' digits.');

  const btn = $('verifyBtn');
  btn.disabled = true; btn.textContent = 'Verifying...';
  hideMsg('otpMsg');

  try {
    const res = await fetch('/api/whatsapp-verify-otp.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        code,
        name: sessionStorage.getItem('cust_name') || '',
        csrf_token: window.CSRF_TOKEN
      })
    });
    const d = await res.json();
    if (!d.ok) {
      showMsg('otpMsg', d.message || 'Verification failed.');
      btn.disabled = false; btn.textContent = 'Verify & Sign In';
      cells.forEach(c => c.value = '');
      cells[0].focus();
      return;
    }
    showMsg('otpMsg', 'Signed in. Redirecting...', 'success');
    window.location.href = d.redirect || '/account.php';
  } catch (e) {
    showMsg('otpMsg', 'Network error.');
    btn.disabled = false; btn.textContent = 'Verify & Sign In';
  }
});

/* ─── BACK / RESEND ─────────────────────── */
$('backBtn').addEventListener('click', () => {
  $('step-otp').style.display = 'none';
  $('step-phone').style.display = '';
  cells.forEach(c => c.value = '');
  hideMsg('otpMsg');
});

function startResendTimer() {
  let s = RESEND_SEC;
  const row = $('resendRow');
  const btn = $('resendBtn');
  btn.disabled = true;
  row.innerHTML = 'Resend in <strong id="resendCount">' + s + 's</strong>';
  const t = setInterval(() => {
    s--;
    if (s <= 0) {
      clearInterval(t);
      row.innerHTML = 'Did not get it? <button id="resendBtn">Resend OTP</button>';
      $('resendBtn').addEventListener('click', resendOtp);
      return;
    }
    $('resendCount').textContent = s + 's';
  }, 1000);
}

async function resendOtp() {
  const phone = $('phoneInput').value.trim();
  if (!phone) return;
  hideMsg('otpMsg');
  $('resendBtn').disabled = true;
  $('resendBtn').textContent = 'Sending...';
  try {
    const res = await fetch('/api/whatsapp-send-otp.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ phone, csrf_token: window.CSRF_TOKEN })
    });
    const d = await res.json();
    if (d.ok) {
      showMsg('otpMsg', 'New OTP sent.', 'success');
      startResendTimer();
    } else {
      showMsg('otpMsg', d.message || 'Could not resend.');
      $('resendBtn').disabled = false;
      $('resendBtn').textContent = 'Resend OTP';
    }
  } catch (e) {
    showMsg('otpMsg', 'Network error.');
    $('resendBtn').disabled = false;
    $('resendBtn').textContent = 'Resend OTP';
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
