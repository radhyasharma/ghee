<?php
require_once __DIR__ . '/includes/functions.php';
$current_page = 'contact';
$page_title = 'Contact Us - ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>

<style>
.contact-wrap { max-width: 1100px; margin: 0 auto; padding: 32px 24px 80px; }
.contact-grid {
  display: grid;
  grid-template-columns: 1fr 1.4fr;
  gap: 40px;
}
@media (max-width: 800px) { .contact-grid { grid-template-columns: 1fr; } }

.contact-info-card {
  background: var(--bg-paper);
  border-radius: var(--r-lg);
  padding: 32px;
  border: 1px solid var(--paper-line);
  align-self: start;
}
.contact-info-card h3 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 24px;
}
.contact-info-card .info-row {
  display: flex;
  gap: 14px;
  margin-bottom: 22px;
  align-items: flex-start;
}
.contact-info-card .info-row .icon {
  width: 40px; height: 40px;
  border-radius: 50%;
  background: white;
  color: var(--primary);
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.contact-info-card .info-row .icon svg { width: 18px; height: 18px; }
.contact-info-card .info-row strong {
  display: block;
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 4px;
  font-size: 0.95rem;
}
.contact-info-card .info-row a {
  color: var(--ink-soft);
  font-size: 0.92rem;
  line-height: 1.5;
}
.contact-info-card .info-row a:hover { color: var(--primary); }
.contact-info-card .hindi {
  font-family: 'Tiro Devanagari Hindi', serif;
  color: var(--accent);
  margin-top: 24px;
  text-align: center;
  padding-top: 20px;
  border-top: 1px solid var(--paper-line);
  font-size: 1.05rem;
}

.contact-form-card {
  background: white;
  border: 1px solid var(--paper-line);
  border-radius: var(--r-lg);
  padding: 32px;
}
.contact-form-card h3 {
  font-family: 'Fraunces', serif;
  color: var(--primary-dark);
  margin-bottom: 8px;
}
.contact-form-card .form-intro {
  color: var(--muted);
  font-size: 0.95rem;
  margin-bottom: 24px;
}

.contact-socials {
  display: flex; gap: 10px;
  margin-top: 24px;
}
.contact-socials a {
  width: 44px; height: 44px;
  border-radius: 50%;
  background: white;
  border: 1px solid var(--paper-line);
  display: flex; align-items: center; justify-content: center;
  color: var(--primary);
  transition: all 0.3s ease;
}
.contact-socials a:hover {
  background: var(--primary);
  color: white;
  transform: translateY(-2px);
}
.contact-socials svg { width: 18px; height: 18px; }
</style>

<div class="page-head">
  <span class="eyebrow">सम्पर्क - reach out</span>
  <h1>Get in <em>Touch</em></h1>
  <p class="desc">Questions about our products? Need help with an order? We typically reply within 24 hours.</p>
</div>

<div class="contact-wrap">
  <div class="contact-grid">

    <div class="contact-info-card">
      <h3>Visit, Call, or Write</h3>

      <div class="info-row">
        <div class="icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        </div>
        <div>
          <strong>Our Address</strong>
          <a href="#">Payodhara Foods Pvt. Ltd.<br>123 Heritage Lane, Sector 14<br>Gurugram, Haryana 122001<br>India</a>
        </div>
      </div>

      <div class="info-row">
        <div class="icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.37 1.9.72 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.35 1.85.59 2.81.72A2 2 0 0 1 22 16.92z"/></svg>
        </div>
        <div>
          <strong>Phone</strong>
          <a href="tel:<?= e(preg_replace('/\s/', '', SITE_PHONE)) ?>"><?= e(get_setting('site_phone', SITE_PHONE)) ?></a><br>
          <span style="font-size: 0.82rem; color: var(--muted);">Mon-Sat, 9am-6pm IST</span>
        </div>
      </div>

      <div class="info-row">
        <div class="icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><path d="m22 6-10 7L2 6"/></svg>
        </div>
        <div>
          <strong>Email</strong>
          <a href="mailto:<?= e(get_setting('site_email', SITE_EMAIL)) ?>"><?= e(get_setting('site_email', SITE_EMAIL)) ?></a><br>
          <span style="font-size: 0.82rem; color: var(--muted);">For orders, partnerships, press</span>
        </div>
      </div>

      <div class="info-row">
        <div class="icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        </div>
        <div>
          <strong>Business Hours</strong>
          Mon-Fri: 9am-6pm<br>
          Saturday: 10am-4pm<br>
          Sunday: Closed
        </div>
      </div>

      <p class="hindi devanagari">हमसे जुड़िये - जुड़े रहिये</p>
      <div class="contact-socials">
        <a href="#" aria-label="Instagram">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.4A4 4 0 1 1 12.6 8 4 4 0 0 1 16 11.4z"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
        </a>
        <a href="#" aria-label="Facebook">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M22 12a10 10 0 1 0-11.5 9.9V15h-2.5v-3h2.5V9.5c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2V8h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.7l-.4 3h-2.3v6.9A10 10 0 0 0 22 12z"/></svg>
        </a>
        <a href="#" aria-label="YouTube">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M23 7.5c-.3-1-1.1-1.8-2-2C19.2 5 12 5 12 5s-7.2 0-9 .5c-1 .2-1.7 1-2 2-.5 1.8-.5 5.5-.5 5.5s0 3.7.5 5.5c.3 1 1 1.8 2 2 1.8.5 9 .5 9 .5s7.2 0 9-.5c1-.2 1.7-1 2-2 .5-1.8.5-5.5.5-5.5s0-3.7-.5-5.5zM10 16V8l5 4-5 4z"/></svg>
        </a>
        <a href="https://wa.me/" aria-label="WhatsApp">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 0 1 8.413 3.488 11.824 11.824 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 0 0 1.683 5.561L3.84 19.81l3.814-1.422zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
        </a>
      </div>
    </div>

    <div class="contact-form-card">
      <h3>Send us a message</h3>
      <p class="form-intro">Fill out the form below and we'll get back to you shortly.</p>

      <form method="post" action="/api/contact.php">
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group">
            <label>Your Name <span class="required">*</span></label>
            <input type="text" class="form-control" name="name" required>
          </div>
          <div class="form-group">
            <label>Email <span class="required">*</span></label>
            <input type="email" class="form-control" name="email" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Phone</label>
            <input type="tel" class="form-control" name="phone">
          </div>
          <div class="form-group">
            <label>Subject <span class="required">*</span></label>
            <select class="form-control" name="subject" required>
              <option value="">Select a topic</option>
              <option value="Order Query">Order Query</option>
              <option value="Product Information">Product Information</option>
              <option value="Wholesale / B2B">Wholesale / B2B Enquiry</option>
              <option value="Press / Media">Press / Media</option>
              <option value="Partnership">Partnership</option>
              <option value="Feedback">Feedback</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Message <span class="required">*</span></label>
          <textarea class="form-control" name="message" required rows="6" placeholder="Tell us what's on your mind..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Send Message</button>
      </form>
    </div>

  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
