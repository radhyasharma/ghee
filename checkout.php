<?php
require_once __DIR__ . '/includes/functions.php';

$current_page = 'checkout';
$page_title = 'Checkout — ' . SITE_NAME;

$items = cart();
if (empty($items)) {
    flash('info', 'Your cart is empty.');
    redirect('/cart.php');
}

// Customer must be logged in to checkout (WhatsApp OTP)
require_customer('/checkout.php');

$subtotal = cart_subtotal();
$shipping = shipping_for($subtotal);
$total = $subtotal + $shipping;

$razorpay_enabled = RAZORPAY_ENABLED && (int) get_setting('razorpay_enabled', 0);
$cod_enabled = COD_ENABLED && (int) get_setting('cod_enabled', 1);

// Pre-fill: customer profile (if logged in) > session > empty
$customer = current_customer();
$saved = $_SESSION['checkout_data'] ?? [];
if ($customer) {
    $saved = array_merge([
        'customer_name'  => $customer['name'],
        'customer_email' => $customer['email'],
        'customer_phone' => $customer['whatsapp_number'],
        'address_line1'  => $customer['default_address_line1'],
        'address_line2'  => $customer['default_address_line2'],
        'city'           => $customer['default_city'],
        'state'          => $customer['default_state'],
        'pincode'        => $customer['default_pincode'],
    ], array_filter($saved));
}

include __DIR__ . '/includes/header.php';
?>
<script>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>

<style>
.checkout-wrap { max-width: 1100px; margin: 0 auto; padding: 32px 24px 80px; }
.checkout-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 32px; }
@media (max-width: 900px) { .checkout-grid { grid-template-columns: 1fr; } }

.steps {
  display: flex; justify-content: space-between;
  background: white; border: 1px solid var(--paper-line);
  border-radius: var(--r-lg); padding: 18px 28px;
  margin-bottom: 24px;
}
.step {
  display: flex; align-items: center; gap: 10px;
  font-size: 0.86rem; color: var(--muted);
  flex: 1; position: relative;
}
.step:not(:last-child)::after {
  content: ""; position: absolute;
  right: 0; top: 50%; height: 1px; width: 30%;
  background: var(--paper-line);
}
.step .num {
  width: 30px; height: 30px; border-radius: 50%;
  background: var(--bg-paper); color: var(--muted);
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 0.86rem;
  border: 2px solid var(--paper-line);
}
.step.active { color: var(--primary-dark); font-weight: 600; }
.step.active .num { background: var(--primary); color: white; border-color: var(--primary); }
.step.done .num { background: var(--green); color: white; border-color: var(--green); }
.step.done { color: var(--green); }

.panel {
  background: white; border: 1px solid var(--paper-line);
  border-radius: var(--r-lg); padding: 28px;
  display: none;
}
.panel.active { display: block; }
.panel h3 {
  font-family: 'Fraunces', serif;
  margin-bottom: 18px;
  color: var(--primary-dark);
}

/* Order summary */
.summary {
  background: var(--bg-paper);
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  padding: 24px;
  position: sticky; top: 100px;
  align-self: start;
}
.summary h3 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 16px;
}
.summary-item {
  display: flex; gap: 12px;
  padding: 10px 0;
  border-bottom: 1px solid var(--paper-line);
  font-size: 0.86rem;
}
.summary-item:last-of-type { border-bottom: none; padding-bottom: 16px; }
.summary-item .si-img {
  width: 50px; height: 50px;
  background: white; border-radius: var(--r-sm);
  flex-shrink: 0; overflow: hidden; border: 1px solid var(--paper-line);
  display: flex; align-items: center; justify-content: center;
}
.summary-item img { width: 100%; height: 100%; object-fit: cover; }
.summary-item .si-img .ph-img {
  width: 100%; height: 100%;
  display: flex; align-items: center; justify-content: center;
  background: linear-gradient(135deg, var(--bg-paper), var(--bg-paper-deep));
  font-size: 1.2rem;
}
.summary-item .si-img .ph-img::before { content: "🌾"; opacity: 0.4; }
.summary-item .si-detail { flex: 1; }
.summary-item h5 {
  font-family: 'Fraunces', serif; font-size: 0.95rem;
  color: var(--ink); font-weight: 500; margin-bottom: 2px;
}
.summary-item .si-meta { font-size: 0.78rem; color: var(--muted); }
.summary-item .si-price {
  font-weight: 600; color: var(--ink);
  align-self: center;
}
.summary-row {
  display: flex; justify-content: space-between;
  margin-top: 10px; font-size: 0.95rem;
}
.summary-row.total {
  font-family: 'Fraunces', serif;
  font-size: 1.2rem; font-weight: 700;
  color: var(--primary-dark);
  padding-top: 14px;
  border-top: 1px solid var(--paper-line);
  margin-top: 14px;
}

.payment-options { display: grid; gap: 12px; }
.pay-option {
  display: flex; align-items: center; gap: 14px;
  padding: 18px 20px;
  border: 2px solid var(--paper-line);
  border-radius: var(--r-md);
  cursor: pointer; background: white;
  transition: all 0.2s ease;
}
.pay-option:hover { border-color: var(--primary-soft); }
.pay-option input { width: 20px; height: 20px; accent-color: var(--primary); }
.pay-option.checked {
  border-color: var(--primary);
  background: var(--bg-paper);
  box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.08);
}
.pay-option .pay-icon {
  width: 50px; height: 32px;
  display: flex; align-items: center; justify-content: center;
  background: var(--bg-paper); border-radius: var(--r-sm);
  flex-shrink: 0;
}
.pay-option svg { width: 26px; height: 26px; color: var(--primary); }
.pay-option .pay-info { flex: 1; }
.pay-option .pay-info h5 {
  font-family: 'Fraunces', serif; font-size: 1rem;
  color: var(--primary-dark); margin-bottom: 2px;
}
.pay-option .pay-info p { font-size: 0.82rem; color: var(--muted); }

.review-box {
  background: var(--bg-paper);
  padding: 16px;
  border-radius: var(--r-md);
  margin-bottom: 20px;
  font-size: 0.92rem;
  line-height: 1.6;
}
.review-box strong { color: var(--primary-dark); display: block; margin-bottom: 4px; }
.review-edit {
  font-size: 0.78rem;
  color: var(--accent);
  text-transform: uppercase;
  letter-spacing: 0.06em;
  font-weight: 600;
  float: right;
  cursor: pointer;
  background: none; border: none;
}
.review-edit:hover { text-decoration: underline; }

.actions { display: flex; gap: 12px; margin-top: 24px; }
.actions .back { flex: 0; }
.actions .next { flex: 1; }
@media (max-width: 600px) { .actions { flex-direction: column; } }
</style>

<div class="page-head">
  <h1>Secure Checkout</h1>
  <p class="desc">A few quick steps to your kitchen.</p>
</div>

<div class="checkout-wrap">

  <!-- Steps indicator -->
  <div class="steps">
    <div class="step active" data-step="1"><span class="num">1</span> Address</div>
    <div class="step" data-step="2"><span class="num">2</span> Review</div>
    <div class="step" data-step="3"><span class="num">3</span> Payment</div>
  </div>

  <div class="checkout-grid">

    <!-- LEFT: stepped panels -->
    <div>

      <!-- STEP 1: Address -->
      <div class="panel active" data-panel="1">
        <h3>Shipping Address</h3>
        <form id="addrForm" autocomplete="on">
          <div class="form-row">
            <div class="form-group">
              <label>Full Name <span class="required">*</span></label>
              <input type="text" class="form-control" name="customer_name" required
                     value="<?= e($saved['customer_name'] ?? '') ?>" autocomplete="name">
            </div>
            <div class="form-group">
              <label>Email <span class="required">*</span></label>
              <input type="email" class="form-control" name="customer_email" required
                     value="<?= e($saved['customer_email'] ?? '') ?>" autocomplete="email">
            </div>
          </div>
          <div class="form-group">
            <label>Phone <span class="required">*</span></label>
            <input type="tel" class="form-control" name="customer_phone" required pattern="[0-9+\- ]{10,15}"
                   value="<?= e($saved['customer_phone'] ?? '') ?>" autocomplete="tel">
            <div class="form-help">10-digit Indian mobile preferred for delivery updates</div>
          </div>
          <div class="form-group">
            <label>Address Line 1 <span class="required">*</span></label>
            <input type="text" class="form-control" name="address_line1" required
                   value="<?= e($saved['address_line1'] ?? '') ?>" autocomplete="address-line1">
          </div>
          <div class="form-group">
            <label>Address Line 2</label>
            <input type="text" class="form-control" name="address_line2"
                   value="<?= e($saved['address_line2'] ?? '') ?>" autocomplete="address-line2">
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>City <span class="required">*</span></label>
              <input type="text" class="form-control" name="city" required
                     value="<?= e($saved['city'] ?? '') ?>" autocomplete="address-level2">
            </div>
            <div class="form-group">
              <label>State <span class="required">*</span></label>
              <select class="form-control" name="state" required>
                <option value="">Select state</option>
                <?php
                $states = ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'];
                $cur_state = $saved['state'] ?? '';
                foreach ($states as $s):
                ?>
                  <option value="<?= e($s) ?>" <?= $cur_state === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label>Pincode <span class="required">*</span></label>
            <input type="text" class="form-control" name="pincode" required pattern="[0-9]{6}"
                   value="<?= e($saved['pincode'] ?? '') ?>" autocomplete="postal-code"
                   style="max-width: 200px;">
          </div>

          <div class="actions">
            <a href="/cart.php" class="btn btn-outline back">← Cart</a>
            <button type="button" class="btn btn-primary next" id="toStep2">
              Continue to Review
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </button>
          </div>
        </form>
      </div>

      <!-- STEP 2: Review -->
      <div class="panel" data-panel="2">
        <h3>Review Your Order</h3>
        <div class="review-box">
          <button class="review-edit" type="button" onclick="goStep(1)">Edit</button>
          <strong>Delivering To</strong>
          <div id="reviewAddr">—</div>
        </div>
        <div class="review-box">
          <strong>Items (<?= count($items) ?>)</strong>
          <div style="margin-top: 8px;">
            <?php foreach ($items as $item): ?>
            <div style="display: flex; justify-content: space-between; padding: 4px 0;">
              <span>
                <?= e($item['name']) ?>
                <?= $item['variant_name'] ? '(' . e($item['variant_name']) . ')' : '' ?>
                <?php if (!empty($item['options_label'])): ?>
                  <small style="color: var(--muted); display: block;"><?= e($item['options_label']) ?></small>
                <?php endif; ?>
                × <?= $item['qty'] ?>
              </span>
              <span><?= money($item['price'] * $item['qty']) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="actions">
          <button type="button" class="btn btn-outline back" onclick="goStep(1)">← Back</button>
          <button type="button" class="btn btn-primary next" onclick="goStep(3)">
            Continue to Payment
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </button>
        </div>
      </div>

      <!-- STEP 3: Payment -->
      <div class="panel" data-panel="3">
        <h3>Payment Method</h3>
        <div class="payment-options">

          <?php if ($razorpay_enabled): ?>
          <label class="pay-option" data-method="razorpay">
            <input type="radio" name="payment_method" value="razorpay">
            <span class="pay-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
            </span>
            <div class="pay-info">
              <h5>Pay Online (Razorpay)</h5>
              <p>UPI, Cards, Net Banking, Wallets</p>
            </div>
          </label>
          <?php endif; ?>

          <?php if ($cod_enabled): ?>
          <label class="pay-option" data-method="cod">
            <input type="radio" name="payment_method" value="cod">
            <span class="pay-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h18v10H3z"/><path d="M7 10h10M7 14h6"/></svg>
            </span>
            <div class="pay-info">
              <h5>Cash on Delivery</h5>
              <p>Pay in cash when your order arrives<?= COD_EXTRA_CHARGE > 0 ? ' (+' . money(COD_EXTRA_CHARGE) . ' fee)' : '' ?></p>
            </div>
          </label>
          <?php endif; ?>

          <?php if (!$razorpay_enabled && !$cod_enabled): ?>
          <div class="flash flash-error">
            No payment methods are currently enabled. Please contact us at <?= e(SITE_EMAIL) ?>.
          </div>
          <?php endif; ?>
        </div>

        <div class="actions">
          <button type="button" class="btn btn-outline back" onclick="goStep(2)">← Back</button>
          <button type="button" class="btn btn-primary next" id="placeBtn" disabled>
            Place Order
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </button>
        </div>
      </div>
    </div>

    <!-- RIGHT: order summary -->
    <div class="summary">
      <h3>Order Summary</h3>
      <?php foreach ($items as $item): ?>
      <div class="summary-item">
        <div class="si-img">
          <?php if ($item['image']): ?>
            <img src="<?= e(img_url($item['image'])) ?>" alt="">
          <?php else: ?>
            <div class="ph-img"></div>
          <?php endif; ?>
        </div>
        <div class="si-detail">
          <h5><?= e($item['name']) ?></h5>
          <div class="si-meta">
            <?= $item['variant_name'] ? e($item['variant_name']) . ' · ' : '' ?>Qty <?= $item['qty'] ?>
          </div>
          <?php if (!empty($item['options_label'])): ?>
          <div class="si-meta"><?= e($item['options_label']) ?></div>
          <?php endif; ?>
        </div>
        <div class="si-price"><?= money($item['price'] * $item['qty']) ?></div>
      </div>
      <?php endforeach; ?>
      <div class="summary-row"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
      <div class="summary-row">
        <span>Shipping</span>
        <strong><?= $shipping > 0 ? money($shipping) : 'FREE' ?></strong>
      </div>
      <div class="summary-row total"><span>Total</span><span><?= money($total) ?></span></div>
    </div>

  </div>
</div>

<?php if ($razorpay_enabled): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<?php endif; ?>

<script>
const TOTAL_PAISE = <?= (int) round($total * 100) ?>;
const TOTAL_RUPEES = <?= number_format($total, 2, '.', '') ?>;
const SITE_NAME = <?= json_encode(SITE_NAME) ?>;
const RAZORPAY_KEY = <?= json_encode($razorpay_enabled ? RAZORPAY_KEY_ID : '') ?>;

let currentStep = 1;
let addressData = {};

function goStep(n) {
  currentStep = n;
  document.querySelectorAll('.step').forEach(s => {
    const num = parseInt(s.dataset.step);
    s.classList.toggle('active', num === n);
    s.classList.toggle('done', num < n);
  });
  document.querySelectorAll('.panel').forEach(p => {
    p.classList.toggle('active', parseInt(p.dataset.panel) === n);
  });
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

/* Step 1 -> 2: validate then save data */
document.getElementById('toStep2').addEventListener('click', () => {
  const form = document.getElementById('addrForm');
  if (!form.reportValidity()) return;
  const fd = new FormData(form);
  addressData = {};
  fd.forEach((v, k) => addressData[k] = v);
  /* render review */
  document.getElementById('reviewAddr').innerHTML =
    addressData.customer_name + '<br>' +
    addressData.address_line1 + (addressData.address_line2 ? ', ' + addressData.address_line2 : '') + '<br>' +
    addressData.city + ', ' + addressData.state + ' ' + addressData.pincode + '<br>' +
    'Phone: ' + addressData.customer_phone + '<br>' +
    'Email: ' + addressData.customer_email;
  goStep(2);
});

/* Payment selection */
const placeBtn = document.getElementById('placeBtn');
let selectedMethod = '';
document.querySelectorAll('.pay-option').forEach(opt => {
  opt.addEventListener('click', () => {
    document.querySelectorAll('.pay-option').forEach(o => o.classList.remove('checked'));
    opt.classList.add('checked');
    opt.querySelector('input').checked = true;
    selectedMethod = opt.dataset.method;
    placeBtn.disabled = false;
    placeBtn.innerHTML = (selectedMethod === 'cod' ? 'Place COD Order' : 'Pay ₹' + TOTAL_RUPEES) +
      ' <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>';
  });
});

/* Place order */
placeBtn.addEventListener('click', async () => {
  if (!selectedMethod) return;
  placeBtn.disabled = true;
  placeBtn.innerHTML = 'Processing...';
  try {
    const body = new URLSearchParams({
      ...addressData,
      payment_method: selectedMethod,
      csrf_token: window.CSRF_TOKEN
    });
    const res = await fetch('/api/checkout.php', { method: 'POST', body });
    const d = await res.json();
    if (!d.ok) {
      showToast(d.message || 'Could not place order', 'error');
      placeBtn.disabled = false;
      placeBtn.innerHTML = 'Try Again';
      return;
    }
    if (selectedMethod === 'cod') {
      window.location.href = '/thank-you.php?order=' + encodeURIComponent(d.order_number);
    } else if (selectedMethod === 'razorpay') {
      openRazorpay(d);
    }
  } catch (e) {
    showToast('Network error', 'error');
    placeBtn.disabled = false;
  }
});

function openRazorpay(orderInfo) {
  const options = {
    key: RAZORPAY_KEY,
    amount: orderInfo.amount,
    currency: 'INR',
    name: SITE_NAME,
    description: 'Order ' + orderInfo.order_number,
    order_id: orderInfo.razorpay_order_id,
    prefill: {
      name: addressData.customer_name,
      email: addressData.customer_email,
      contact: addressData.customer_phone
    },
    theme: { color: '#8B4513' },
    handler: async function (response) {
      const body = new URLSearchParams({
        order_number: orderInfo.order_number,
        razorpay_order_id: response.razorpay_order_id,
        razorpay_payment_id: response.razorpay_payment_id,
        razorpay_signature: response.razorpay_signature,
        csrf_token: window.CSRF_TOKEN
      });
      const r = await fetch('/api/razorpay-verify.php', { method: 'POST', body });
      const d = await r.json();
      if (d.ok) {
        window.location.href = '/thank-you.php?order=' + encodeURIComponent(orderInfo.order_number);
      } else {
        showToast(d.message || 'Payment verification failed', 'error');
        placeBtn.disabled = false;
      }
    },
    modal: {
      ondismiss: function () {
        placeBtn.disabled = false;
        placeBtn.innerHTML = 'Pay ₹' + TOTAL_RUPEES;
      }
    }
  };
  const rzp = new Razorpay(options);
  rzp.on('payment.failed', function (response) {
    showToast('Payment failed: ' + response.error.description, 'error');
    placeBtn.disabled = false;
  });
  rzp.open();
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
