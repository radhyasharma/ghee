</main>

<footer class="footer">
  <div class="footer-grid">
    <div class="footer-about">
     <a href="/" class="logo">
    <img src="/assets/img/logo-whites.png" alt="Payodhara">
</a>
      <p>
        Bringing the wisdom and flavours of Old Bharat to today's tables.
        Slow food. Fair sourcing. Honest jars.
      </p>
      <div class="socials">
        <a href="#" aria-label="Instagram">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.4A4 4 0 1 1 12.6 8 4 4 0 0 1 16 11.4z"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
        </a>
        <a href="#" aria-label="Facebook">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M22 12a10 10 0 1 0-11.5 9.9V15h-2.5v-3h2.5V9.5c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2V8h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.7l-.4 3h-2.3v6.9A10 10 0 0 0 22 12z"/></svg>
        </a>
        <a href="#" aria-label="YouTube">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M23 7.5c-.3-1-1.1-1.8-2-2C19.2 5 12 5 12 5s-7.2 0-9 .5c-1 .2-1.7 1-2 2-.5 1.8-.5 5.5-.5 5.5s0 3.7.5 5.5c.3 1 1 1.8 2 2 1.8.5 9 .5 9 .5s7.2 0 9-.5c1-.2 1.7-1 2-2 .5-1.8.5-5.5.5-5.5s0-3.7-.5-5.5zM10 16V8l5 4-5 4z"/></svg>
        </a>
      </div>
    </div>

    <div>
      <h4>Helpful Links</h4>
      <ul>
        <li><a href="/about.php">Our Story</a></li>
        <li><a href="/shop.php">All Products</a></li>
        <li><a href="/shop.php?category=ghee">A2 Ghee</a></li>
        <li><a href="/shop.php?category=atta">Atta</a></li>
        <li><a href="/shop.php?category=oils">Cold-Pressed Oils</a></li>
        <li><a href="/track-order.php">Track Order</a></li>
      </ul>
    </div>

    <div>
      <h4>Policies</h4>
      <ul>
        <li><a href="/page.php?slug=shipping-policy">Shipping Policy</a></li>
        <li><a href="/page.php?slug=refund-policy">Refund Policy</a></li>
        <li><a href="/page.php?slug=privacy-policy">Privacy Policy</a></li>
        <li><a href="/page.php?slug=terms">Terms of Service</a></li>
        <li><a href="/contact.php">Contact Us</a></li>
        <li><a href="/page.php?slug=faq">FAQs</a></li>
      </ul>
    </div>

    <div class="newsletter">
      <h4>Subscribe</h4>
      <p style="font-size: 0.86rem; line-height: 1.6; color: rgba(244,235,217,0.7); margin-bottom: 18px;">
        Recipes from grandmothers' kitchens, delivered every fortnight. No spam — pakka.
      </p>
      <form method="post" action="/api/subscribe.php">
        <?= csrf_field() ?>
        <input type="email" name="email" placeholder="your@email.com" required>
        <button type="submit">Subscribe</button>
      </form>
    </div>
  </div>

  <div class="footer-bottom">
    <span>© <?= date('Y') ?> Payodhara Foods Pvt. Ltd. All rights reserved.</span>
    <div class="legal">
      <a href="/page.php?slug=privacy-policy">Privacy</a>
      <a href="/page.php?slug=terms">Terms</a>
      <a href="/page.php?slug=cookies">Cookies</a>
    </div>
  </div>
</footer>

<button class="scroll-top" id="scrollTop" aria-label="Scroll to top">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m18 15-6-6-6 6"/></svg>
</button>

<div class="toast" id="toast"></div>

<script src="/assets/js/main.js"></script>
<?php if (!empty($extra_scripts)) echo $extra_scripts; ?>
</body>
</html>
