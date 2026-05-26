<?php
require_once __DIR__ . '/includes/functions.php';
$current_page = 'about';
$page_title = 'Our Story - ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>

<style>
.about-wrap { max-width: 1100px; margin: 0 auto; padding: 0 24px; }
.about-section { padding: 60px 0; }
.about-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 56px;
  align-items: center;
}
@media (max-width: 800px) { .about-grid { grid-template-columns: 1fr; gap: 32px; } }
.about-grid.flip > div:first-child { order: 2; }
@media (max-width: 800px) { .about-grid.flip > div:first-child { order: 0; } }

.about-img {
  aspect-ratio: 4 / 3;
  border-radius: var(--r-xl);
  background: linear-gradient(135deg, var(--accent) 0%, var(--primary) 100%);
  display: flex; align-items: center; justify-content: center;
  box-shadow: var(--shadow-card);
  overflow: hidden;
  position: relative;
}
.about-img.alt { background: linear-gradient(135deg, var(--green) 0%, #2c4429 100%); }
.about-img.gold { background: linear-gradient(135deg, var(--gold) 0%, var(--gold-deep) 100%); }
.about-img::before {
  content: ""; position: absolute; inset: 0;
  background: radial-gradient(ellipse at 30% 30%, rgba(255,255,255,0.15) 0%, transparent 50%);
}
.about-img .icon-art {
  font-size: 8rem; opacity: 0.3; position: relative;
}

.about-section h2 {
  font-family: 'Fraunces', serif;
  font-style: italic;
  color: var(--primary-dark);
  margin-bottom: 16px;
}
.about-section h2 em { font-style: normal; color: var(--green); }
.about-section .hindi {
  font-family: 'Tiro Devanagari Hindi', serif;
  color: var(--accent);
  font-size: 1.15rem;
  margin-bottom: 14px;
}
.about-section p {
  color: var(--ink-soft);
  margin-bottom: 16px;
  font-size: 1.02rem;
  line-height: 1.75;
}
.about-section p:last-child { margin-bottom: 0; }

.values-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 28px;
  margin-top: 40px;
}
@media (max-width: 800px) { .values-grid { grid-template-columns: 1fr; } }
.value-card {
  background: var(--bg-paper);
  border-radius: var(--r-lg);
  padding: 28px;
  text-align: center;
  border: 1px solid var(--paper-line);
}
.value-card .icon {
  width: 64px; height: 64px;
  margin: 0 auto 16px;
  background: white;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  color: var(--primary);
}
.value-card .icon svg { width: 32px; height: 32px; }
.value-card h4 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 8px;
}
.value-card p {
  font-size: 0.92rem;
  color: var(--muted);
  margin: 0;
}

.numbers-band {
  background: var(--primary-dark);
  color: var(--bg-cream);
  padding: 60px 24px;
  margin: 60px 0;
  border-radius: var(--r-xl);
}
.numbers-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
  text-align: center;
}
@media (max-width: 700px) { .numbers-grid { grid-template-columns: repeat(2, 1fr); } }
.number-item .num {
  font-family: 'Fraunces', serif;
  font-size: 2.6rem;
  color: var(--gold);
  margin-bottom: 4px;
}
.number-item .label {
  font-size: 0.86rem;
  color: rgba(250,246,238,0.7);
  letter-spacing: 0.04em;
}

.cta-band {
  text-align: center;
  padding: 60px 24px;
  background: var(--bg-paper);
  border-radius: var(--r-xl);
  margin-bottom: 60px;
}
.cta-band h3 {
  font-family: 'Fraunces', serif;
  font-style: italic;
  color: var(--primary-dark);
  margin-bottom: 16px;
  font-size: 2rem;
}
.cta-band p {
  color: var(--muted);
  margin-bottom: 24px;
  max-width: 540px;
  margin-left: auto;
  margin-right: auto;
}
</style>

<div class="page-head">
  <span class="eyebrow">हमारी यात्रा - the story behind the jar</span>
  <h1>Our <em>Story</em></h1>
  <p class="desc">A return to the food our grandmothers knew. Sourced fairly. Made slowly. Shared honestly.</p>
</div>

<div class="about-wrap">

  <section class="about-section">
    <div class="about-grid">
      <div class="about-img">
        <span class="icon-art">🌾</span>
      </div>
      <div>
        <p class="hindi devanagari">पयोधारा - "धारा" मतलब अविरल बहाव</p>
        <h2>The name <em>Payodhara</em></h2>
        <p>
          In Sanskrit, "payah" means milk and "dhara" means stream. Together, Payodhara is "the stream of milk" - a name we chose because it captures everything we wanted this brand to mean. Continuous. Pure. Nourishing. Connected to land and animal and the slow rhythm of traditional Indian food.
        </p>
        <p>
          Our jars are not products. They are the result of a chain of careful decisions, made by farmers, churners, millers, packers, and a small team of people who believe food should still mean something.
        </p>
      </div>
    </div>
  </section>

  <section class="about-section">
    <div class="about-grid flip">
      <div class="about-img alt">
        <span class="icon-art">🐄</span>
      </div>
      <div>
        <h2>Why <em>A2 Bilona</em>, why stoneground</h2>
        <p>
          Most ghee in supermarkets today is made from cream, machine-churned, and ready in hours. Our A2 Bilona ghee comes from cultured curd of free-grazing Gir cows, churned the slow way, and yields about a kilogram of ghee from twenty-five litres of milk. That ratio is not commerce - it is tradition.
        </p>
        <p>
          The same logic runs through our atta. Khapli wheat, ground at low speeds on stone wheels, retains the bran, the germ, the slow-release carbohydrates. Modern roller-milled flour is faster and cheaper. It is also a different food.
        </p>
      </div>
    </div>
  </section>

  <section class="about-section">
    <div class="about-grid">
      <div class="about-img gold">
        <span class="icon-art">🤝</span>
      </div>
      <div>
        <h2>Fair to <em>farmers</em></h2>
        <p>
          We work directly with farming families across fourteen Indian states. No middlemen. No commodity-market pricing. Our farmers know what their grain or milk will sell for before they harvest, and they get paid within seven days.
        </p>
        <p>
          Four percent of every order we ship goes back into the farmer welfare fund - building water-harvesting structures, soil-regeneration programs, and education stipends for farmer children. It is not charity. It is the cost of doing this kind of business honestly.
        </p>
      </div>
    </div>
  </section>

  <div class="numbers-band">
    <div class="numbers-grid">
      <div class="number-item">
        <div class="num">5,978</div>
        <div class="label">Households served</div>
      </div>
      <div class="number-item">
        <div class="num">14</div>
        <div class="label">Indian states sourced from</div>
      </div>
      <div class="number-item">
        <div class="num">120+</div>
        <div class="label">Farmer partners</div>
      </div>
      <div class="number-item">
        <div class="num">100%</div>
        <div class="label">Lab-tested batches</div>
      </div>
    </div>
  </div>

  <section class="about-section">
    <h2 style="text-align: center;">What we <em>stand for</em></h2>
    <p style="text-align: center; color: var(--muted); max-width: 600px; margin: 0 auto;">
      Four commitments we make on every jar.
    </p>

    <div class="values-grid">
      <div class="value-card">
        <div class="icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg>
        </div>
        <h4>Purity Over Profit</h4>
        <p>No additives, no fillers, no shortcuts. Lab-tested every batch.</p>
      </div>
      <div class="value-card">
        <div class="icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        </div>
        <h4>Slow Over Scale</h4>
        <p>Bilona, stone-ground, sun-cured. The slow ways still work.</p>
      </div>
      <div class="value-card">
        <div class="icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </div>
        <h4>People Over Margins</h4>
        <p>Direct from farms. Fair prices, on time.</p>
      </div>
    </div>
  </section>

  <div class="cta-band">
    <h3>Taste the <em>difference</em></h3>
    <p>Every jar is a small act of trust. We are honoured you would let us into your kitchen.</p>
    <a href="/shop.php" class="btn btn-primary">Explore the Pantry</a>
  </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
