<?php
require_once __DIR__ . '/functions.php';
$current_page = $current_page ?? '';
$page_title = $page_title ?? SITE_NAME . ' — ' . SITE_TAGLINE;
$meta_description = $meta_description ?? 'Heritage Indian pantry. A2 Bilona Ghee, stoneground atta, cold-pressed oils, raw honey. Sourced ethically, made traditionally.';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?></title>
<meta name="description" content="<?= e($meta_description) ?>">
<link rel="stylesheet" href="/assets/css/main.css">
<?php if (!empty($extra_head)) echo $extra_head; ?>
</head>
<body>

<!-- Promo bar -->
<div class="promo-bar">
  <div class="promo-track">
    <span>This Pay Day — Save 17% on our Heritage Pantry</span>
    <span>Free shipping above <?= money_short(get_setting('free_shipping_above', FREE_SHIPPING_ABOVE)) ?></span>
    <span>Sourced direct from Indian farmers</span>
    <span>This Pay Day — Save 17% on our Heritage Pantry</span>
    <span>Free shipping above <?= money_short(get_setting('free_shipping_above', FREE_SHIPPING_ABOVE)) ?></span>
    <span>Sourced direct from Indian farmers</span>
  </div>
</div>

<!-- Header -->
<header class="site-header">
  <div class="container">
    <div class="header-inner">

      <button class="menu-toggle" id="menuToggle" aria-label="Menu">
        <span></span><span></span><span></span>
      </button>

      <nav class="nav" id="mainNav">
        <a href="/" class="<?= $current_page === 'home' ? 'active' : '' ?>">Home</a>
        <a href="/shop.php" class="<?= $current_page === 'shop' ? 'active' : '' ?>">Shop</a>
        <a href="/about.php" class="<?= $current_page === 'about' ? 'active' : '' ?>">Our Story</a>
        <a href="/contact.php" class="<?= $current_page === 'contact' ? 'active' : '' ?>">Contact</a>
      </nav>

      <a href="/" class="logo">
    <img src="/assets/img/logo.png" alt="Payodhara">
</a>

      <div class="header-icons">
        <a href="/shop.php" aria-label="Search">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        </a>
        <?php if (customer_logged_in()): ?>
        <a href="/account.php" aria-label="My Account" title="My Account">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </a>
        <?php else: ?>
        <a href="/login.php" aria-label="Sign In" title="Sign In">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/></svg>
        </a>
        <?php endif; ?>
        <a href="/cart.php" aria-label="Cart">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
          <?php if (cart_count() > 0): ?>
          <span class="cart-count"><?= cart_count() ?></span>
          <?php endif; ?>
        </a>
      </div>
    </div>
  </div>
</header>

<main>
<?php
// Render any flash messages right after header
$flashes = get_flashes();
if (!empty($flashes)):
?>
<div class="container" style="padding-top: 16px;">
  <?php foreach ($flashes as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
