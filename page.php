<?php
require_once __DIR__ . '/includes/functions.php';

$slug = input('slug');
if (!$slug) redirect('/');

// Built-in static content for standard policy pages.
// Admins can override these via the admin Settings/Pages module if needed.
$static_pages = [
    'shipping-policy' => [
        'title' => 'Shipping Policy',
        'content' => "<h3>Dispatch & Delivery</h3>
<p>Orders are dispatched within 24-48 working hours of being placed. Standard delivery takes 4-7 business days across India.</p>
<p>For remote pincodes, delivery may take up to 10 business days. You will receive a tracking number via email and SMS as soon as your order ships.</p>
<h3>Shipping Charges</h3>
<ul>
<li>Standard shipping: " . money_short(get_setting('shipping_charge', DEFAULT_SHIPPING_CHARGE)) . "</li>
<li>Free shipping on all orders above " . money_short(get_setting('free_shipping_above', FREE_SHIPPING_ABOVE)) . "</li>
</ul>
<h3>International Orders</h3>
<p>We currently ship only within India. For international orders, please write to us at " . SITE_EMAIL . ".</p>"
    ],
    'refund-policy' => [
        'title' => 'Refund Policy',
        'content' => "<h3>Returns & Refunds</h3>
<p>We stand behind every jar we send out. If your order arrives damaged, or if you have a genuine quality concern, write to us within 7 days of delivery at " . SITE_EMAIL . ".</p>
<h3>What is Eligible</h3>
<ul>
<li>Damaged or leaked packaging</li>
<li>Items that taste rancid, spoiled, or otherwise compromised</li>
<li>Wrong items shipped</li>
</ul>
<h3>What is Not Eligible</h3>
<ul>
<li>Opened or partially-used food items (hygiene reasons)</li>
<li>Items returned more than 7 days after delivery</li>
<li>Personal preference - if you didn't like the taste, we'd love your feedback, but cannot offer refunds</li>
</ul>
<h3>Refund Timeline</h3>
<p>Once approved, refunds are processed within 5-7 business days back to the original payment method. COD orders are refunded via bank transfer.</p>"
    ],
    'privacy-policy' => [
        'title' => 'Privacy Policy',
        'content' => "<h3>What We Collect</h3>
<p>We collect information you provide directly - name, email, phone, shipping address - to process your orders and communicate with you about them.</p>
<h3>How We Use It</h3>
<ul>
<li>To process and ship your orders</li>
<li>To send order updates and delivery notifications</li>
<li>To send newsletters (only if you've subscribed)</li>
<li>To improve our products and service</li>
</ul>
<h3>What We Don't Do</h3>
<ul>
<li>We never sell your data to third parties</li>
<li>We never share your information beyond what is required to fulfill your order (shipping partners, payment processors)</li>
<li>We never store your card details on our servers - payments are processed by Razorpay</li>
</ul>
<h3>Your Rights</h3>
<p>You can request to see, correct, or delete your personal data anytime by writing to " . SITE_EMAIL . ".</p>"
    ],
    'terms' => [
        'title' => 'Terms of Service',
        'content' => "<h3>Acceptance</h3>
<p>By using this site or placing an order, you agree to these terms. If you disagree with any part, please don't use the site.</p>
<h3>Products & Pricing</h3>
<p>All prices are in Indian Rupees and inclusive of applicable taxes. We reserve the right to change prices or product availability at any time.</p>
<h3>Orders</h3>
<p>We reserve the right to refuse or cancel any order for reasons including but not limited to: product availability, errors in product or pricing information, or suspected fraud.</p>
<h3>Disclaimer</h3>
<p>Our products are food items, not medicines. Statements on this site about traditional or Ayurvedic ingredients have not been evaluated by the FSSAI or any medical regulatory body. Consult your doctor before making significant dietary changes.</p>"
    ],
    'cookies' => [
        'title' => 'Cookie Policy',
        'content' => "<h3>What Are Cookies</h3>
<p>Cookies are small text files stored on your device when you visit our site. They help us remember your cart, login state, and preferences.</p>
<h3>What We Use</h3>
<ul>
<li><strong>Session cookies</strong> - keep your cart and login active during your visit</li>
<li><strong>Preference cookies</strong> - remember your address for faster checkout</li>
</ul>
<h3>How To Disable</h3>
<p>You can disable cookies in your browser settings, but some site features (like cart and checkout) may not work properly without them.</p>"
    ],
    'faq' => [
        'title' => 'Frequently Asked Questions',
        'content' => "<h3>Is your ghee really A2?</h3>
<p>Yes. Our ghee is made exclusively from milk of free-grazing Gir cows, which produce only A2 beta-casein protein. We have lab reports available on request.</p>
<h3>What does 'Bilona method' mean?</h3>
<p>Bilona is the traditional Indian process: milk is converted to curd, the curd is churned to extract butter, and the butter is then slow-simmered into ghee. It takes 4-5 times more milk per kilogram of ghee than the modern cream-based method.</p>
<h3>How long do your products last?</h3>
<p>Most products have a 6-12 month shelf life when stored properly. Specific dates are printed on each pack.</p>
<h3>Do you offer wholesale rates?</h3>
<p>Yes. For bulk or retail enquiries, please write to " . SITE_EMAIL . ".</p>
<h3>Can I change or cancel my order?</h3>
<p>Yes, within 4 hours of placing. After that, the order is in dispatch and cannot be modified. Email us with your order number to request changes.</p>"
    ],
];

if (!isset($static_pages[$slug])) {
    http_response_code(404);
    $page = ['title' => 'Page Not Found', 'content' => '<p>The page you requested does not exist.</p><p><a href="/">Return home</a></p>'];
} else {
    $page = $static_pages[$slug];
}

$current_page = '';
$page_title = $page['title'] . ' - ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>

<style>
.cms-wrap { max-width: 800px; margin: 0 auto; padding: 32px 24px 80px; }
.cms-content {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  padding: 40px;
}
.cms-content h3 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin: 24px 0 12px;
  font-size: 1.25rem;
}
.cms-content h3:first-child { margin-top: 0; }
.cms-content p { color: var(--ink-soft); margin-bottom: 14px; line-height: 1.75; }
.cms-content ul { color: var(--ink-soft); margin-bottom: 14px; padding-left: 20px; line-height: 1.75; }
.cms-content li { margin-bottom: 6px; }
.cms-content a { color: var(--primary); text-decoration: underline; }
</style>

<div class="page-head">
  <h1><?= e($page['title']) ?></h1>
</div>

<div class="breadcrumbs container">
  <a href="/">Home</a> <span class="sep">/</span>
  <span><?= e($page['title']) ?></span>
</div>

<div class="cms-wrap">
  <div class="cms-content">
    <?= $page['content'] ?>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
