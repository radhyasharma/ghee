/* ═══════════════════════════════════════════════════
   PAYODHARA — Storefront JS
   ═══════════════════════════════════════════════════ */

/* Toast utility */
function showToast(message, type = '') {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = message;
  toast.className = 'toast show' + (type ? ' ' + type : '');
  clearTimeout(window.__toastTO);
  window.__toastTO = setTimeout(() => toast.classList.remove('show'), 2400);
}

/* Mobile menu toggle */
(function () {
  const btn = document.getElementById('menuToggle');
  const nav = document.getElementById('mainNav');
  if (btn && nav) {
    btn.addEventListener('click', () => nav.classList.toggle('open'));
  }
})();

/* Scroll-to-top */
(function () {
  const btn = document.getElementById('scrollTop');
  if (!btn) return;
  window.addEventListener('scroll', () => {
    btn.classList.toggle('show', window.scrollY > 600);
  });
  btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
})();

/* Reveal on scroll */
(function () {
  const els = document.querySelectorAll('.reveal');
  if (!els.length) return;
  const io = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.classList.add('in');
        io.unobserve(e.target);
      }
    });
  }, { threshold: 0.08 });
  els.forEach(el => io.observe(el));
})();

/* AJAX add to cart — used by product cards everywhere */
async function addToCart(button, productId, variantId, qty = 1) {
  if (button.classList.contains('adding')) return;
  const original = button.textContent;
  button.classList.add('adding');
  button.textContent = 'Adding…';
  button.disabled = true;

  try {
    const res = await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'add',
        product_id: productId,
        variant_id: variantId || '',
        qty: qty,
        csrf_token: window.CSRF_TOKEN || ''
      })
    });
    const data = await res.json();

    if (data.ok) {
      button.classList.remove('adding');
      button.classList.add('added');
      button.textContent = 'Added ✓';
      showToast(data.message || 'Added to cart');
      /* update cart count badge */
      const cc = document.querySelector('.cart-count');
      if (data.cart_count > 0) {
        if (cc) {
          cc.textContent = data.cart_count;
        } else {
          /* create badge if it didn't exist */
          const cartLink = document.querySelector('.header-icons a[href="/cart.php"]');
          if (cartLink) {
            const badge = document.createElement('span');
            badge.className = 'cart-count';
            badge.textContent = data.cart_count;
            cartLink.appendChild(badge);
          }
        }
      }
      setTimeout(() => {
        button.classList.remove('added');
        button.textContent = original;
        button.disabled = false;
      }, 1800);
    } else {
      button.classList.remove('adding');
      button.textContent = original;
      button.disabled = false;
      showToast(data.message || 'Could not add to cart', 'error');
    }
  } catch (err) {
    button.classList.remove('adding');
    button.textContent = original;
    button.disabled = false;
    showToast('Network error — please try again', 'error');
  }
}

/* Wire up product cards: variant change -> price update; add button -> cart */
function initProductCards(scope) {
  scope = scope || document;
  scope.querySelectorAll('.pcard').forEach(card => {
    const select = card.querySelector('.variant-select');
    const now = card.querySelector('.price .now');
    const was = card.querySelector('.price .was');
    const pct = card.querySelector('.price .pct');
    const btn = card.querySelector('.btn-add');

    if (select && now) {
      select.addEventListener('change', () => {
        const opt = select.selectedOptions[0];
        const p = parseFloat(opt.dataset.price || 0);
        const w = parseFloat(opt.dataset.was || 0);
        now.textContent = '₹' + p.toLocaleString('en-IN');
        if (was) {
          if (w > p) {
            was.textContent = '₹' + w.toLocaleString('en-IN');
            was.style.display = '';
            if (pct) {
              pct.textContent = Math.round(((w - p) / w) * 100) + '% off';
              pct.style.display = '';
            }
          } else {
            was.style.display = 'none';
            if (pct) pct.style.display = 'none';
          }
        }
        /* update btn data */
        if (btn) btn.dataset.variantId = opt.value;
      });
    }

    if (btn) {
      btn.addEventListener('click', () => {
        const productId = btn.dataset.productId;
        const variantId = btn.dataset.variantId || (select && select.value) || '';
        addToCart(btn, productId, variantId, 1);
      });
    }
  });
}

document.addEventListener('DOMContentLoaded', () => initProductCards());
