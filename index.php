<?php
require_once __DIR__ . '/includes/functions.php';

$current_page = 'home';
$page_title = SITE_NAME . ' — Heritage Indian Pantry · A2 Ghee, Atta, Cold-Pressed Oils';

// Featured & new products
$featured = db_fetch_all(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_featured = 1
     ORDER BY p.id DESC LIMIT 8"
);
$new_arrivals = db_fetch_all(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_new = 1
     ORDER BY p.id DESC LIMIT 8"
);
$categories = db_fetch_all(
    "SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC"
);

// Pre-fetch variants for all featured + new
$all_product_ids = array_merge(
    array_column($featured, 'id'),
    array_column($new_arrivals, 'id')
);
$variants_by_product = [];
$option_groups_by_product = [];
if (!empty($all_product_ids)) {
    $placeholders = implode(',', array_fill(0, count($all_product_ids), '?'));
    $rows = db_fetch_all(
        "SELECT * FROM product_variants WHERE product_id IN ($placeholders) AND is_active = 1 ORDER BY sort_order ASC",
        $all_product_ids
    );
    foreach ($rows as $v) {
        $variants_by_product[$v['product_id']][] = $v;
    }

    // Option groups (e.g. Bottle Type) — bulk fetch
    $cats_by_product = [];
    foreach (array_merge($featured, $new_arrivals) as $p) {
        $cats_by_product[(int)$p['id']] = (int)$p['category_id'];
    }
    $option_groups_by_product = product_option_groups_bulk($all_product_ids, $cats_by_product);
}

include __DIR__ . '/includes/header.php';
?>

<script>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;</script>

<style>
/* ═══ HERO ═══════════════════════════════════════ */
.hero { padding: 12px 24px; }
.hero-slider {
  position: relative;
  border-radius: var(--r-xl);
  overflow: hidden;
  aspect-ratio: 16 / 6;
  background: linear-gradient(135deg, #1f3a25 0%, #355a3a 50%, #4a7349 100%);
  box-shadow: var(--shadow-card);
  max-width: 1500px;
  margin: 0 auto;
}
@media (max-width: 768px) { .hero-slider { aspect-ratio: 4 / 5; border-radius: var(--r-lg); } }

.hero-slide {
  position: absolute; inset: 0;
  display: flex; align-items: center; justify-content: center;
  padding: clamp(2rem, 5vw, 5rem);
  opacity: 0; transition: opacity 1.2s ease;
}
.hero-slide.active { opacity: 1; }

.hero-decor {
  position: absolute; inset: 0;
  background:
    radial-gradient(ellipse 60% 80% at 20% 100%, rgba(201,169,97,0.18), transparent 60%),
    radial-gradient(ellipse 40% 60% at 90% 0%, rgba(201,123,63,0.15), transparent 60%);
  pointer-events: none;
}
.hero-decor svg { position: absolute; opacity: 0.18; }
.hero-decor .leaf-1 { top: -20px; right: 4%; width: 220px; transform: rotate(15deg); }
.hero-decor .leaf-2 { bottom: -30px; left: 2%; width: 280px; transform: rotate(-10deg); }

.hero-content { text-align: center; color: var(--bg-cream); position: relative; z-index: 2; max-width: 720px;}
.hero-eyebrow {
  font-family: 'Tiro Devanagari Hindi', serif;
  font-size: 1.15rem; color: var(--gold);
  letter-spacing: 0.05em; margin-bottom: 18px; font-style: italic;
}
.hero-title {
  font-size: clamp(2.4rem, 5.5vw, 4.6rem);
  font-weight: 400; line-height: 1.04;
  letter-spacing: -0.02em; color: var(--bg-cream); margin-bottom: 24px;
}
.hero-title em { font-style: italic; font-weight: 300; color: var(--gold); }
.hero-sub {
  font-size: clamp(1rem, 1.5vw, 1.15rem);
  color: rgba(250,246,238,0.85);
  max-width: 540px; margin: 0 auto 36px; font-weight: 300;
}
.hero-dots { position: absolute; bottom: 24px; left: 50%; transform: translateX(-50%); display: flex; gap: 8px; z-index: 3; }
.hero-dot {
  width: 26px; height: 3px;
  background: rgba(250,246,238,0.3);
  border-radius: 2px; border: none; cursor: pointer;
  transition: background 0.3s ease, width 0.3s ease;
}
.hero-dot.active { background: var(--gold); width: 40px; }

/* ═══ SPLIT BANNERS ════════════════════════════ */
.split-section { padding: 36px 24px; }
.split-grid { max-width: 1500px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 28px; align-items: center; }
@media (max-width: 980px) { .split-grid { grid-template-columns: 1fr; } }

.banner-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.banner-card {
  position: relative; border-radius: var(--r-lg);
  overflow: hidden; aspect-ratio: 1 / 1.05;
  display: flex; flex-direction: column; justify-content: flex-end;
  padding: 24px; cursor: pointer; isolation: isolate;
  transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.banner-card:hover { transform: translateY(-4px); }
.banner-card .banner-bg {
  position: absolute; inset: 0;
  background-size: cover; background-position: center;
  z-index: -2;
  transition: transform 0.6s ease;
}
.banner-card:hover .banner-bg { transform: scale(1.04); }
.banner-card::after {
  content: ""; position: absolute; inset: 0;
  background: linear-gradient(180deg, rgba(0,0,0,0.05) 0%, rgba(31,26,18,0.65) 100%);
  z-index: -1;
}
.banner-card .label {
  font-size: 0.7rem; letter-spacing: 0.16em;
  text-transform: uppercase; font-weight: 600;
  color: var(--gold); margin-bottom: 8px;
}
.banner-card h3 { font-size: 1.5rem; line-height: 1.15; color: var(--bg-cream); margin-bottom: 12px; }
.banner-card .arrow { color: var(--bg-cream); font-size: 0.78rem; letter-spacing: 0.14em; text-transform: uppercase; font-weight: 600; }

.banner-card.bg-1 .banner-bg {
  background-image:
    radial-gradient(ellipse at 30% 70%, #d4a857 0%, transparent 50%),
    linear-gradient(135deg, #8b6f30 0%, #a88438 60%, #c9a961 100%);
}
.banner-card.bg-1 .banner-bg::before {
  content: "🌾"; position: absolute; right: -10px; top: -10px;
  font-size: 9rem; opacity: 0.25; transform: rotate(15deg);
}
.banner-card.bg-2 .banner-bg {
  background-image:
    radial-gradient(ellipse at 70% 30%, #e8b98a 0%, transparent 55%),
    linear-gradient(135deg, #5C2E0E 0%, #8B4513 50%, #C97B3F 100%);
}

/* ═══ ICON CAROUSEL ════════════════════════════ */
.icon-carousel { position: relative; padding: 0 50px; }
.icon-track { display: flex; gap: 8px; overflow: hidden; scroll-behavior: smooth; }
.icon-item {
  flex: 0 0 calc(25% - 6px);
  text-align: center; padding: 16px 8px;
  border-radius: var(--r-md);
  transition: background 0.3s ease, transform 0.3s ease;
  cursor: pointer;
}
@media (max-width: 600px) { .icon-item { flex: 0 0 calc(33.333% - 6px); } .icon-carousel { padding: 0 8px; } }
.icon-item:hover { background: var(--bg-paper); transform: translateY(-4px); }
.icon-circle {
  width: 96px; height: 96px;
  margin: 0 auto 12px;
  border-radius: 50%;
  background: linear-gradient(145deg, var(--bg-paper) 0%, var(--bg-paper-deep) 100%);
  display: flex; align-items: center; justify-content: center;
  box-shadow: inset 0 1px 2px rgba(255,255,255,0.6), 0 4px 12px rgba(46,36,25,0.08);
  transition: transform 0.4s ease;
}
.icon-item:hover .icon-circle { transform: scale(1.06) rotate(-3deg); }
.icon-circle svg { width: 56px; height: 56px; color: var(--primary); }
.icon-item .label { font-size: 0.84rem; font-weight: 500; color: var(--ink-soft); }

.icon-arrow {
  position: absolute; top: 50%; transform: translateY(-50%);
  width: 40px; height: 40px; border-radius: 50%;
  background: white; box-shadow: var(--shadow-soft);
  display: flex; align-items: center; justify-content: center;
  color: var(--primary); border: none; cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
  z-index: 2;
}
.icon-arrow:hover { background: var(--primary); color: white; }
.icon-arrow.prev { left: 0; }
.icon-arrow.next { right: 0; }
@media (max-width: 600px) { .icon-arrow { display: none; } }

/* ═══ PRODUCT SECTION ══════════════════════════ */
.product-section { padding: 64px 0; background: linear-gradient(180deg, var(--bg-cream) 0%, var(--bg-paper) 100%); position: relative; overflow: hidden; }
.product-wrap { max-width: 1500px; margin: 0 auto; padding: 0 60px; position: relative; }
@media (max-width: 768px) { .product-wrap { padding: 0 16px; } }

.product-rail { position: relative; display: flex; align-items: center; gap: 12px; }
.product-track-outer { flex: 1; overflow: hidden; }
.product-track {
  display: flex; gap: 18px;
  transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
  will-change: transform;
}
.product-track .pcard {
  flex: 0 0 calc(25% - 13.5px);
}
@media (max-width: 1024px) { .product-track .pcard { flex: 0 0 calc(33.333% - 12px); } }
@media (max-width: 720px)  { .product-track .pcard { flex: 0 0 calc(50% - 9px); padding: 12px; } }

.rail-btn {
  width: 44px; height: 44px;
  border-radius: 50%; background: white;
  box-shadow: var(--shadow-soft);
  display: flex; align-items: center; justify-content: center;
  color: var(--primary); font-size: 22px;
  flex-shrink: 0; border: none; cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
}
.rail-btn:hover { background: var(--primary); color: white; }
@media (max-width: 768px) { .rail-btn { display: none; } }

.section-head { text-align: center; margin-bottom: 48px; padding: 0 24px; }
.section-head .eyebrow {
  font-family: 'Tiro Devanagari Hindi', serif;
  font-style: italic; color: var(--accent);
  font-size: 1.1rem; letter-spacing: 0.04em;
  margin-bottom: 8px;
  display: inline-flex; align-items: center; gap: 14px;
}
.section-head .eyebrow::before, .section-head .eyebrow::after {
  content: ""; width: 28px; height: 1px;
  background: var(--accent); display: inline-block;
}
.section-head h2 { font-weight: 400; color: var(--primary-dark); font-style: italic; }
.section-head h2 em { font-style: normal; color: var(--green); }
.section-head .desc { margin-top: 14px; color: var(--muted); max-width: 580px; margin-left: auto; margin-right: auto; }

.section-cta { text-align: center; margin-top: 36px; }

/* ═══ MARQUEE STRIP ════════════════════════════ */
.strip {
  background: var(--accent); color: white;
  padding: 24px 0; overflow: hidden;
  border-top: 1px solid rgba(255,255,255,0.2);
  border-bottom: 1px solid rgba(255,255,255,0.2);
}
.strip-track { display: flex; gap: 64px; animation: scroll-x 22s linear infinite; white-space: nowrap; width: max-content; }
.strip-track span {
  font-family: 'Fraunces', serif;
  font-size: clamp(1.5rem, 3vw, 2.4rem);
  font-style: italic; font-weight: 400;
  display: inline-flex; align-items: center; gap: 32px;
}
.strip-track span::before { content: "✻"; color: var(--gold); font-style: normal; font-size: 1.2rem; }

/* ═══ STORY / COUNTER ═════════════════════════ */
.story { padding: 100px 24px; background: var(--bg-paper); position: relative; overflow: hidden; }
.story-grid { max-width: 1320px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
@media (max-width: 900px) { .story-grid { grid-template-columns: 1fr; gap: 40px; } }
.story-art {
  position: relative; aspect-ratio: 1 / 1;
  border-radius: var(--r-xl); overflow: hidden;
  background: linear-gradient(145deg, var(--green) 0%, #2c4429 100%);
  box-shadow: var(--shadow-card);
}
.story-art-bg { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
.story-art svg.cow-art { width: 70%; height: 70%; opacity: 0.9; }
.story-art .leaves {
  position: absolute; inset: 0; pointer-events: none;
  background:
    radial-gradient(ellipse 30% 40% at 10% 20%, rgba(201,169,97,0.3) 0%, transparent 50%),
    radial-gradient(ellipse 25% 35% at 90% 80%, rgba(201,169,97,0.25) 0%, transparent 50%);
}
.story-text h2 { color: var(--primary-dark); margin-bottom: 14px; }
.story-text .hindi {
  font-family: 'Tiro Devanagari Hindi', serif;
  font-size: clamp(1.5rem, 2.6vw, 2.2rem);
  color: var(--green); margin-bottom: 42px;
}
.counter { display: flex; gap: 10px; margin-bottom: 24px; }
@media (max-width: 600px) { .counter { gap: 6px; } }
.counter-box {
  width: clamp(54px, 7vw, 78px);
  height: clamp(74px, 10vw, 104px);
  background: var(--primary-dark);
  border-radius: var(--r-md); overflow: hidden;
  box-shadow: inset 0 1px 0 rgba(255,255,255,0.15), 0 6px 16px rgba(46,36,25,0.18);
  position: relative;
}
.counter-roll { display: flex; flex-direction: column; transition: transform 1.8s cubic-bezier(0.2, 0.8, 0.2, 1); }
.counter-roll span {
  height: clamp(74px, 10vw, 104px);
  display: flex; align-items: center; justify-content: center;
  color: white; font-family: 'Fraunces', serif;
  font-size: clamp(2.5rem, 5.5vw, 4.5rem); font-weight: 500;
}
.story-text .counter-label {
  font-family: 'Fraunces', serif;
  font-size: clamp(1.4rem, 2.4vw, 1.9rem);
  font-style: italic; color: var(--ink); margin-bottom: 4px;
}
.story-text .counter-sub { color: var(--muted); font-size: 0.95rem; }

/* ═══ FEATURES ══════════════════════════════════ */
.features { padding: 80px 24px; background: var(--bg-cream); }
.features-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(4, 1fr); gap: 32px; }
@media (max-width: 900px) { .features-grid { grid-template-columns: repeat(2, 1fr); gap: 24px;} }

.feature-card { text-align: center; }
.feature-img {
  aspect-ratio: 1 / 0.9;
  background: linear-gradient(145deg, var(--bg-paper) 0%, var(--bg-paper-deep) 100%);
  border-radius: var(--r-lg);
  margin-bottom: 18px; position: relative; overflow: hidden;
  display: flex; align-items: center; justify-content: center;
  transition: transform 0.4s ease;
}
.feature-card:hover .feature-img { transform: scale(1.03); }
.feature-img svg { width: 72px; height: 72px; color: var(--primary); }
.feature-card h3 {
  font-family: 'Fraunces', serif;
  font-size: 1.25rem; color: var(--primary-dark);
  margin-bottom: 8px; font-weight: 500;
}
.feature-card p { color: var(--muted); font-size: 0.92rem; line-height: 1.6; }

/* ═══ TESTIMONIALS ═════════════════════════════ */
.testimonials { padding: 80px 24px 100px; background: var(--bg-paper); }
.testi-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
@media (max-width: 900px) { .testi-grid { grid-template-columns: 1fr; } }
.testi-card {
  background: white;
  border-radius: var(--r-lg);
  padding: 28px;
  border: 1px solid var(--paper-line);
  position: relative;
}
.testi-card .quote-mark {
  position: absolute; top: 18px; right: 18px;
  font-family: 'Fraunces', serif;
  font-size: 4rem; line-height: 1;
  color: var(--bg-paper-deep); font-weight: 700;
}
.testi-stars { display: flex; gap: 2px; margin-bottom: 14px; color: var(--gold-deep); }
.testi-stars svg { width: 16px; height: 16px; fill: currentColor; }
.testi-card h4 {
  font-family: 'Fraunces', serif;
  font-size: 1.15rem; color: var(--primary-dark);
  margin-bottom: 10px; font-weight: 500;
}
.testi-card p { color: var(--ink-soft); font-size: 0.92rem; line-height: 1.65; margin-bottom: 18px; }
.testi-foot {
  display: flex; justify-content: space-between; align-items: center;
  padding-top: 14px;
  border-top: 1px solid var(--paper-line);
  font-size: 0.82rem;
}
.testi-foot strong { font-family: 'Fraunces', serif; color: var(--ink); font-weight: 500; }
</style>

<!-- HERO SLIDER -->
<section class="hero">
  <div class="hero-slider" id="heroSlider">
    <div class="hero-decor">
      <svg class="leaf-1" viewBox="0 0 200 200" fill="currentColor" style="color: #C9A961">
        <path d="M100 20c-50 0-80 50-80 90s30 70 80 70 80-30 80-70-30-90-80-90zm-15 30c5-3 10 0 12 5l3 8c-8 0-15 4-20 10l-2-7c-2-7 2-13 7-16zm45 100c-10 8-22 12-35 12-15 0-28-7-36-18 8 5 17 8 27 8 16 0 30-8 38-22 4 7 4 14 6 20z"/>
      </svg>
      <svg class="leaf-2" viewBox="0 0 200 200" fill="currentColor" style="color: #6E8A5C">
        <path d="M180 100c0 50-30 90-80 90s-80-40-80-90 30-80 80-80 80 30 80 80zm-50 30c-5 5-15 8-25 8-15 0-25-5-30-12 5 3 12 5 20 5 13 0 25-5 30-15v14z"/>
      </svg>
    </div>

    <div class="hero-slide active" data-slide="0">
      <div class="hero-content">
        <p class="hero-eyebrow">पयोधारा · pay&middot;o&middot;dha&middot;ra</p>
        <h1 class="hero-title">Heirloom recipes,<br><em>made for today's table.</em></h1>
        <p class="hero-sub">A2 Bilona Ghee, stoneground khapli atta, and cold-pressed oils. Sourced direct from Indian farmers, made the way grandmothers intended.</p>
        <a href="/shop.php" class="btn btn-gold">Discover the Pantry
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </a>
      </div>
    </div>

    <div class="hero-slide" data-slide="1">
      <div class="hero-content">
        <p class="hero-eyebrow">रसरंग · the season of taste</p>
        <h1 class="hero-title">The Bilona ghee<br><em>your dadi would approve of.</em></h1>
        <p class="hero-sub">Hand-churned from cultured curd of grass-fed Gir cows. No shortcuts. No additives. Just the way it's been done for generations.</p>
        <a href="/shop.php?category=ghee" class="btn btn-gold">Shop A2 Ghee
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </a>
      </div>
    </div>

    <div class="hero-dots">
      <button class="hero-dot active" data-dot="0" aria-label="Slide 1"></button>
      <button class="hero-dot" data-dot="1" aria-label="Slide 2"></button>
    </div>
  </div>
</section>

<!-- SPLIT BANNERS + ICON CAROUSEL -->
<section class="split-section">
  <div class="split-grid">
    <div class="banner-pair">
      <a href="/shop.php?category=atta" class="banner-card bg-1">
        <div class="banner-bg"></div>
        <span class="label">Heritage Grain</span>
        <h3>Khapli Wheat<br>Atta</h3>
        <span class="arrow">Shop now →</span>
      </a>
      <a href="/shop.php?category=ghee" class="banner-card bg-2">
        <div class="banner-bg"></div>
        <span class="label">Bilona Method</span>
        <h3>A2 Gir Cow<br>Desi Ghee</h3>
        <span class="arrow">Shop now →</span>
      </a>
    </div>

    <div class="icon-carousel">
      <button class="icon-arrow prev" id="iconPrev" aria-label="Previous">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
      </button>
      <div class="icon-track" id="iconTrack">
        <?php
        $cat_icons = [
            'ghee' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M22 32c-3 0-5 2-5 5v15c0 3 2 5 5 5h20c3 0 5-2 5-5V37c0-3-2-5-5-5"/><path d="M22 32V22a10 10 0 0 1 20 0v10"/><path d="M28 14c-1-3-1-6 4-6s5 3 4 6"/></svg>',
            'atta' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M32 8v48"/><path d="M32 16c-6-4-12 2-10 8M32 16c6-4 12 2 10 8"/><path d="M32 28c-6-4-12 2-10 8M32 28c6-4 12 2 10 8"/><path d="M32 40c-6-4-12 2-10 8M32 40c6-4 12 2 10 8"/></svg>',
            'oils' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M26 8h12v6l-2 4h2c4 0 6 4 6 8v22c0 5-3 8-8 8h-8c-5 0-8-3-8-8V26c0-4 2-8 6-8h2l-2-4z"/><path d="M22 38h20"/></svg>',
            'pickles' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><rect x="20" y="14" width="24" height="6" rx="2"/><path d="M22 20v34c0 2 2 4 4 4h12c2 0 4-2 4-4V20"/><path d="M26 30c2 1 4-1 6 0s4 1 6 0"/><path d="M26 38c2 1 4-1 6 0s4 1 6 0"/></svg>',
            'honey' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M22 14h20v8l-3 3v25c0 4-3 6-7 6h0c-4 0-7-2-7-6V25l-3-3v-8z"/></svg>',
            'breakfast' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M14 30h36c0 11-8 20-18 20s-18-9-18-20z"/><path d="M22 26c0-6 4-10 10-10s10 4 10 10"/><path d="M32 16v-4"/></svg>',
            'immunity' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M14 32h36l-4 16c-1 4-4 6-8 6H26c-4 0-7-2-8-6l-4-16z"/><path d="M40 14l-8 14"/></svg>',
        ];
        foreach ($categories as $cat):
            $icon = $cat_icons[$cat['slug']] ?? $cat_icons['atta'];
        ?>
        <a class="icon-item" href="/shop.php?category=<?= e($cat['slug']) ?>">
          <div class="icon-circle"><?= $icon ?></div>
          <span class="label"><?= e($cat['name']) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
      <button class="icon-arrow next" id="iconNext" aria-label="Next">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
      </button>
    </div>
  </div>
</section>

<!-- BESTSELLERS -->
<?php if (!empty($featured)): ?>
<section class="product-section reveal" id="shop">
  <div class="section-head">
    <span class="eyebrow">हमारे प्रिय · the family favourites</span>
    <h2>Loved Across <em>Generations</em></h2>
    <p class="desc">The pantry classics. Bestsellers chosen by 5,000+ households across India.</p>
  </div>

  <div class="product-wrap">
    <div class="product-rail">
      <button class="rail-btn" id="bsPrev" aria-label="Previous">‹</button>
      <div class="product-track-outer">
        <div class="product-track" id="bsTrack">
          <?php foreach ($featured as $p):
              $variants = $variants_by_product[$p['id']] ?? [];
              $first_v = $variants[0] ?? null;
              $base_price = $first_v ? (float)$first_v['price'] : (float)$p['price'];
              $base_was   = $first_v ? (float)$first_v['compare_at_price'] : (float)$p['compare_at_price'];

              $card_groups = $option_groups_by_product[$p['id']] ?? [];
              $card_default_delta = 0.0;
              foreach ($card_groups as $g) {
                  $picked = null;
                  foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $picked = $v; break; }
                  if (!$picked && !empty($g['values'])) $picked = $g['values'][0];
                  if ($picked) $card_default_delta += (float)$picked['price_delta'];
              }
              $price = $base_price + $card_default_delta;
              $was   = $base_was > 0 ? $base_was + $card_default_delta : 0;
              $pct = ($was && $was > $price) ? round(($was - $price) / $was * 100) : 0;
          ?>
          <article class="pcard">
            <a href="/product.php?slug=<?= e($p['slug']) ?>" class="pcard-image">
              <?php if ($p['tag_label']): ?><span class="pcard-badge">★ <?= e($p['tag_label']) ?></span><?php endif; ?>
              <?php if ($pct): ?><span class="pcard-discount">–<?= $pct ?>%</span><?php endif; ?>
              <?php if ($p['image']): ?>
                <img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
              <?php else: ?>
                <div class="ph-img"></div>
              <?php endif; ?>
            </a>
            <h3><a href="/product.php?slug=<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h3>
            <?php if ($p['short_description']): ?>
            <span class="pcard-tag"><?= e(mb_strimwidth($p['short_description'], 0, 40, '…')) ?></span>
            <?php endif; ?>
            <div class="stars">
              <?php
              $rating = (float)$p['rating_avg'];
              for ($i = 1; $i <= 5; $i++):
              ?>
                <svg viewBox="0 0 24 24" style="opacity: <?= $i <= round($rating) ? 1 : 0.3 ?>"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg>
              <?php endfor; ?>
              <?php if ($p['rating_count'] > 0): ?>
                <span><?= number_format($rating, 1) ?> (<?= number_format($p['rating_count']) ?>)</span>
              <?php endif; ?>
            </div>
            <?php if (count($variants) > 1): ?>
            <select class="variant-select">
              <?php foreach ($variants as $v): ?>
              <option value="<?= $v['id'] ?>"
                      data-price="<?= $v['price'] ?>"
                      data-was="<?= $v['compare_at_price'] ?: 0 ?>">
                <?= e($v['name']) ?> — <?= money_short($v['price']) ?>
              </option>
              <?php endforeach; ?>
            </select>
            <?php elseif ($first_v): ?>
            <input type="hidden" class="variant-select" value="<?= $first_v['id'] ?>">
            <span class="pcard-tag"><?= e($first_v['name']) ?></span>
            <?php endif; ?>

            <?php if (!empty($card_groups)): ?>
            <div class="card-options">
              <?php foreach ($card_groups as $g):
                  $default_id = 0;
                  foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $default_id = (int)$v['id']; break; }
                  if (!$default_id && !empty($g['values'])) $default_id = (int)$g['values'][0]['id'];
              ?>
              <div class="opt-row" data-group-id="<?= (int)$g['id'] ?>" data-group-name="<?= e($g['name']) ?>">
                <span class="opt-label"><?= e($g['name']) ?>:</span>
                <?php foreach ($g['values'] as $v):
                    $delta = (float)$v['price_delta'];
                    $is_active = (int)$v['id'] === $default_id;
                    $delta_txt = $delta > 0 ? ' +' . money_short($delta) : ($delta < 0 ? ' ' . money_short($delta) : '');
                ?>
                  <button type="button" class="swatch opt-chip <?= $is_active ? 'active' : '' ?>"
                          data-group-id="<?= (int)$g['id'] ?>"
                          data-value-id="<?= (int)$v['id'] ?>"
                          data-delta="<?= e($delta) ?>">
                    <?= e($v['label']) ?><?= e($delta_txt) ?>
                  </button>
                <?php endforeach; ?>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="price">
              <span class="now"><?= money($price) ?></span>
              <?php if ($was && $was > $price): ?>
                <span class="was"><?= money($was) ?></span>
                <span class="pct"><?= $pct ?>% off</span>
              <?php endif; ?>
            </div>
            <button class="btn-add"
                    data-product-id="<?= $p['id'] ?>"
                    data-variant-id="<?= $first_v ? $first_v['id'] : '' ?>"
                    data-base-price="<?= e($base_price) ?>"
                    data-base-was="<?= e($base_was) ?>">
              Add to Cart
            </button>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
      <button class="rail-btn" id="bsNext" aria-label="Next">›</button>
    </div>
    <div class="section-cta">
      <a href="/shop.php" class="btn btn-outline">View all bestsellers
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- MARQUEE STRIP -->
<section class="strip">
  <div class="strip-track">
    <span>FOODS THAT NOURISH, NOT JUST FILL</span>
    <span>PURE · TRADITIONAL · ETHICALLY SOURCED</span>
    <span>FOODS THAT NOURISH, NOT JUST FILL</span>
    <span>PURE · TRADITIONAL · ETHICALLY SOURCED</span>
  </div>
</section>

<!-- NEW ARRIVALS -->
<?php if (!empty($new_arrivals)): ?>
<section class="product-section reveal">
  <div class="section-head">
    <span class="eyebrow">नए आगमन · just landed</span>
    <h2>New <em>Arrivals</em></h2>
    <p class="desc">Fresh additions to our pantry, hand-picked from across India.</p>
  </div>
  <div class="product-wrap">
    <div class="product-rail">
      <button class="rail-btn" id="naPrev" aria-label="Previous">‹</button>
      <div class="product-track-outer">
        <div class="product-track" id="naTrack">
          <?php foreach ($new_arrivals as $p):
              $variants = $variants_by_product[$p['id']] ?? [];
              $first_v = $variants[0] ?? null;
              $base_price = $first_v ? (float)$first_v['price'] : (float)$p['price'];
              $base_was   = $first_v ? (float)$first_v['compare_at_price'] : (float)$p['compare_at_price'];

              $card_groups = $option_groups_by_product[$p['id']] ?? [];
              $card_default_delta = 0.0;
              foreach ($card_groups as $g) {
                  $picked = null;
                  foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $picked = $v; break; }
                  if (!$picked && !empty($g['values'])) $picked = $g['values'][0];
                  if ($picked) $card_default_delta += (float)$picked['price_delta'];
              }
              $price = $base_price + $card_default_delta;
              $was   = $base_was > 0 ? $base_was + $card_default_delta : 0;
              $pct = ($was && $was > $price) ? round(($was - $price) / $was * 100) : 0;
          ?>
          <article class="pcard">
            <a href="/product.php?slug=<?= e($p['slug']) ?>" class="pcard-image">
              <span class="pcard-badge">🎉 New</span>
              <?php if ($pct): ?><span class="pcard-discount">–<?= $pct ?>%</span><?php endif; ?>
              <?php if ($p['image']): ?>
                <img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
              <?php else: ?>
                <div class="ph-img"></div>
              <?php endif; ?>
            </a>
            <h3><a href="/product.php?slug=<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h3>
            <?php if ($p['short_description']): ?>
            <span class="pcard-tag"><?= e(mb_strimwidth($p['short_description'], 0, 40, '…')) ?></span>
            <?php endif; ?>
            <div class="stars">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <svg viewBox="0 0 24 24" style="opacity: <?= $i <= round($p['rating_avg']) ? 1 : 0.3 ?>"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg>
              <?php endfor; ?>
              <?php if ($p['rating_count'] > 0): ?>
                <span><?= number_format((float)$p['rating_avg'], 1) ?> (<?= $p['rating_count'] ?>)</span>
              <?php endif; ?>
            </div>
            <?php if (count($variants) > 1): ?>
            <select class="variant-select">
              <?php foreach ($variants as $v): ?>
              <option value="<?= $v['id'] ?>" data-price="<?= $v['price'] ?>" data-was="<?= $v['compare_at_price'] ?: 0 ?>">
                <?= e($v['name']) ?> — <?= money_short($v['price']) ?>
              </option>
              <?php endforeach; ?>
            </select>
            <?php elseif ($first_v): ?>
            <input type="hidden" class="variant-select" value="<?= $first_v['id'] ?>">
            <span class="pcard-tag"><?= e($first_v['name']) ?></span>
            <?php endif; ?>

            <?php if (!empty($card_groups)): ?>
            <div class="card-options">
              <?php foreach ($card_groups as $g):
                  $default_id = 0;
                  foreach ($g['values'] as $v) if ((int)$v['is_default'] === 1) { $default_id = (int)$v['id']; break; }
                  if (!$default_id && !empty($g['values'])) $default_id = (int)$g['values'][0]['id'];
              ?>
              <div class="opt-row" data-group-id="<?= (int)$g['id'] ?>" data-group-name="<?= e($g['name']) ?>">
                <span class="opt-label"><?= e($g['name']) ?>:</span>
                <?php foreach ($g['values'] as $v):
                    $delta = (float)$v['price_delta'];
                    $is_active = (int)$v['id'] === $default_id;
                    $delta_txt = $delta > 0 ? ' +' . money_short($delta) : ($delta < 0 ? ' ' . money_short($delta) : '');
                ?>
                  <button type="button" class="swatch opt-chip <?= $is_active ? 'active' : '' ?>"
                          data-group-id="<?= (int)$g['id'] ?>"
                          data-value-id="<?= (int)$v['id'] ?>"
                          data-delta="<?= e($delta) ?>">
                    <?= e($v['label']) ?><?= e($delta_txt) ?>
                  </button>
                <?php endforeach; ?>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="price">
              <span class="now"><?= money($price) ?></span>
              <?php if ($was && $was > $price): ?>
                <span class="was"><?= money($was) ?></span>
                <span class="pct"><?= $pct ?>% off</span>
              <?php endif; ?>
            </div>
            <button class="btn-add"
                    data-product-id="<?= $p['id'] ?>"
                    data-variant-id="<?= $first_v ? $first_v['id'] : '' ?>"
                    data-base-price="<?= e($base_price) ?>"
                    data-base-was="<?= e($base_was) ?>">
              Add to Cart
            </button>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
      <button class="rail-btn" id="naNext" aria-label="Next">›</button>
    </div>
    <div class="section-cta">
      <a href="/shop.php" class="btn btn-outline">Browse the full shop
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- STORY + COUNTER -->
<section class="story reveal">
  <div class="story-grid">
    <div class="story-art">
      <div class="story-art-bg">
        <svg class="cow-art" viewBox="0 0 200 200" fill="none" stroke="#FAF6EE" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round">
          <path d="M40 100c0-15 10-25 25-25h60c20 0 30 10 30 25v25c0 12-8 20-18 20H58c-10 0-18-8-18-20v-25z"/>
          <path d="M70 75c0-15 5-22 12-25 5 0 8 8 8 18l-2 7"/>
          <path d="M125 90c8-2 16-8 22-15 8-8 12-3 12 5 0 10-5 18-12 22"/>
          <path d="M147 86c4 8 12 14 20 12-2 6-10 8-16 6"/>
          <path d="M155 78c2-4 8-6 12-2"/>
          <path d="M150 75c4-4 4-12 0-18M158 78c6-2 8-10 6-16"/>
          <circle cx="148" cy="93" r="1.5" fill="#FAF6EE"/>
          <path d="M55 145v25M75 145v25M115 145v25M135 145v25"/>
          <path d="M40 105c-6-2-12 0-15 6 0 8 4 12 8 14"/>
          <path d="M80 145c2 6 10 6 12 0"/>
        </svg>
      </div>
      <div class="leaves"></div>
    </div>
    <div class="story-text">
      <h2>More than a brand,<br><em>a family.</em></h2>
      <p class="hindi devanagari">जड़ों से जुड़े लोग, असली बदलाव</p>
      <div class="counter" id="counter" data-number="05978">
        <div class="counter-box"><div class="counter-roll"></div></div>
        <div class="counter-box"><div class="counter-roll"></div></div>
        <div class="counter-box"><div class="counter-roll"></div></div>
        <div class="counter-box"><div class="counter-roll"></div></div>
        <div class="counter-box"><div class="counter-roll"></div></div>
      </div>
      <p class="counter-label">Households served &amp; counting</p>
      <p class="counter-sub">Every number is a kitchen, a memory, a shared meal.</p>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section class="features reveal">
  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-img">
        <svg viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round">
          <path d="M10 60h60M20 60V35l20-15 20 15v25"/><path d="M32 60V45h16v15"/><path d="M55 28V18M50 23h10"/>
        </svg>
      </div>
      <h3>Source to Table</h3>
      <p>Direct relationships with heritage farmers across 14 Indian states. Traceable, fair, transparent.</p>
    </div>
    <div class="feature-card">
      <div class="feature-img">
        <svg viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="40" cy="40" r="22"/><path d="M40 22v18l12 8"/></svg>
      </div>
      <h3>Time-Honored Methods</h3>
      <p>Bilona ghee. Stone-milled atta. Wooden ghani oils. The slow way is still the right way.</p>
    </div>
    <div class="feature-card">
      <div class="feature-img">
        <svg viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M40 14l8 16 18 2-13 12 3 18-16-9-16 9 3-18-13-12 18-2z"/></svg>
      </div>
      <h3>Unwavering Purity</h3>
      <p>No refined oils. No additives. No shortcuts. Lab-tested every batch. Just real food.</p>
    </div>
    <div class="feature-card">
      <div class="feature-img">
        <svg viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><circle cx="28" cy="32" r="8"/><circle cx="52" cy="32" r="8"/><path d="M14 60c0-8 6-14 14-14M52 46c8 0 14 6 14 14"/></svg>
      </div>
      <h3>Rooted in Community</h3>
      <p>Fair trade. Fair price. ₹4 of every ₹100 goes back into rural farmer welfare and soil regeneration.</p>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="testimonials reveal">
  <div class="section-head">
    <span class="eyebrow">अनुभव · words from our family</span>
    <h2>Voices we <em>hold dear</em></h2>
  </div>
  <div class="testi-grid">
    <article class="testi-card">
      <span class="quote-mark">"</span>
      <div class="testi-stars">
        <?php for($i=0;$i<5;$i++): ?><svg viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg><?php endfor; ?>
      </div>
      <h4>Old-school fuel. Real results.</h4>
      <p>Balancing endurance training, IT work, and family life — A2 Bilona Ghee keeps my digestion easy and joints supple. It's the calm in my chaos.</p>
      <div class="testi-foot">
        <strong>Sumit S., Bengaluru</strong>
        <a href="/shop.php?category=ghee">A2 Ghee →</a>
      </div>
    </article>
    <article class="testi-card">
      <span class="quote-mark">"</span>
      <div class="testi-stars">
        <?php for($i=0;$i<5;$i++): ?><svg viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg><?php endfor; ?>
      </div>
      <h4>Khapli atta has changed our rotis.</h4>
      <p>Switching from regular wheat to Khapli has been a quiet revolution. Fluffier, easier on the stomach, and the kids actually finish their plates.</p>
      <div class="testi-foot">
        <strong>Alisha A., Pune</strong>
        <a href="/shop.php?category=atta">Khapli Atta →</a>
      </div>
    </article>
    <article class="testi-card">
      <span class="quote-mark">"</span>
      <div class="testi-stars">
        <?php for($i=0;$i<5;$i++): ?><svg viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6 4.4 2.3 7.2L12 16.6l-6.3 4.4L8 14.8 2 10.4h7.6z"/></svg><?php endfor; ?>
      </div>
      <h4>Tastes like my dadi's kitchen.</h4>
      <p>The first time I opened the ghee jar, my mother stopped what she was doing and said "this smells right." That was the moment I knew.</p>
      <div class="testi-foot">
        <strong>Himanshi S., Delhi</strong>
        <a href="/shop.php?category=ghee">A2 Ghee →</a>
      </div>
    </article>
  </div>
</section>

<script>
/* HERO SLIDER */
(function () {
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.hero-dot');
  let i = 0, timer;
  function go(n) {
    slides.forEach((s, idx) => s.classList.toggle('active', idx === n));
    dots.forEach((d, idx) => d.classList.toggle('active', idx === n));
    i = n;
  }
  function next() { go((i + 1) % slides.length); }
  dots.forEach((d, idx) => d.addEventListener('click', () => { clearInterval(timer); go(idx); timer = setInterval(next, 6500); }));
  timer = setInterval(next, 6500);
})();

/* ICON CAROUSEL */
(function () {
  const track = document.getElementById('iconTrack');
  const prev = document.getElementById('iconPrev');
  const next = document.getElementById('iconNext');
  if (!track) return;
  function step(dir) {
    const item = track.querySelector('.icon-item');
    if (!item) return;
    track.scrollBy({ left: item.offsetWidth * dir * 4, behavior: 'smooth' });
  }
  prev.addEventListener('click', () => step(-1));
  next.addEventListener('click', () => step(1));
})();

/* PRODUCT SLIDERS */
function initProductSlider(trackId, prevId, nextId) {
  const track = document.getElementById(trackId);
  const prev = document.getElementById(prevId);
  const next = document.getElementById(nextId);
  if (!track) return;
  const cards = track.querySelectorAll('.pcard');
  let idx = 0;
  function visibleCount() {
    const w = window.innerWidth;
    if (w <= 720) return 2;
    if (w <= 1024) return 3;
    return 4;
  }
  function itemWidth() {
    const gap = parseFloat(getComputedStyle(track).gap) || 18;
    return cards[0].getBoundingClientRect().width + gap;
  }
  function maxIdx() { return Math.max(0, cards.length - visibleCount()); }
  function go(n) {
    idx = Math.min(Math.max(n, 0), maxIdx());
    track.style.transform = `translateX(-${idx * itemWidth()}px)`;
    prev.style.opacity = idx <= 0 ? '0.4' : '1';
    next.style.opacity = idx >= maxIdx() ? '0.4' : '1';
  }
  prev.addEventListener('click', () => go(idx - 1));
  next.addEventListener('click', () => go(idx + 1));
  window.addEventListener('resize', () => go(idx));
  /* swipe */
  let startX = 0, baseT = 0, dragging = false;
  const outer = track.parentElement;
  outer.addEventListener('touchstart', e => { startX = e.touches[0].clientX; baseT = -idx * itemWidth(); track.style.transition = 'none'; }, { passive: true });
  outer.addEventListener('touchmove', e => {
    const dx = e.touches[0].clientX - startX;
    if (Math.abs(dx) > 5) dragging = true;
    track.style.transform = `translateX(${baseT + dx}px)`;
  }, { passive: true });
  outer.addEventListener('touchend', e => {
    track.style.transition = '';
    if (!dragging) return;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > itemWidth() * 0.2) go(idx + (dx < 0 ? 1 : -1));
    else go(idx);
    dragging = false;
  });
  go(0);
}
initProductSlider('bsTrack', 'bsPrev', 'bsNext');
initProductSlider('naTrack', 'naPrev', 'naNext');

/* COUNTER */
(function () {
  const counter = document.getElementById('counter');
  if (!counter) return;
  const number = counter.dataset.number.split('');
  const rolls = counter.querySelectorAll('.counter-roll');
  rolls.forEach(roll => {
    let html = '';
    for (let i = 0; i < 12; i++) for (let d = 0; d <= 9; d++) html += `<span>${d}</span>`;
    roll.innerHTML = html;
  });
  let triggered = false;
  function tryAnimate() {
    if (triggered) return;
    const r = counter.getBoundingClientRect();
    if (r.top < window.innerHeight - 100) {
      rolls.forEach((roll, i) => {
        const target = parseInt(number[i]);
        const itemH = roll.querySelector('span').offsetHeight;
        const finalY = (target + 100) * itemH;
        setTimeout(() => { roll.style.transform = `translateY(-${finalY}px)`; }, i * 140);
      });
      triggered = true;
    }
  }
  window.addEventListener('scroll', tryAnimate);
  tryAnimate();
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
