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

/* Read selected options from a card.
   Returns object: { groupId: valueId, ... } */
function gatherCardOptions(card) {
  const selected = {};
  card.querySelectorAll('.opt-row').forEach(row => {
    const gid = row.dataset.groupId;
    const active = row.querySelector('.opt-chip.active');
    if (gid && active && active.dataset.valueId) {
      selected[gid] = active.dataset.valueId;
    }
  });
  return selected;
}

/* Sum of deltas from currently-active option chips in a card. */
function cardOptionsDelta(card) {
  let d = 0;
  card.querySelectorAll('.opt-chip.active').forEach(chip => {
    d += parseFloat(chip.dataset.delta || '0') || 0;
  });
  return d;
}

/* Recompute and render the card's price = base + sum(option deltas).
   `base` defaults to btn.dataset.basePrice (kept up-to-date by variant select). */
function recomputeCardPrice(card) {
  const btn = card.querySelector('.btn-add');
  if (!btn) return;
  const base = parseFloat(btn.dataset.basePrice || '0') || 0;
  const baseWas = parseFloat(btn.dataset.baseWas || '0') || 0;
  const delta = cardOptionsDelta(card);
  const p = base + delta;
  const w = baseWas > 0 ? baseWas + delta : 0;
  const now = card.querySelector('.price .now');
  const was = card.querySelector('.price .was');
  const pct = card.querySelector('.price .pct');
  if (now) now.textContent = '₹' + p.toLocaleString('en-IN');
  if (w > p) {
    if (was) { was.textContent = '₹' + w.toLocaleString('en-IN'); was.style.display = ''; }
    if (pct) { pct.textContent = Math.round((w - p) / w * 100) + '% off'; pct.style.display = ''; }
  } else {
    if (was) was.style.display = 'none';
    if (pct) pct.style.display = 'none';
  }
}

/* AJAX add to cart — used by product cards everywhere.
   `options` is a flat object { groupId: valueId, ... } or omitted. */
async function addToCart(button, productId, variantId, qty = 1, options = null) {
  if (button.classList.contains('adding')) return;
  const original = button.textContent;
  button.classList.add('adding');
  button.textContent = 'Adding…';
  button.disabled = true;

  const params = new URLSearchParams({
    action: 'add',
    product_id: productId,
    variant_id: variantId || '',
    qty: qty,
    csrf_token: window.CSRF_TOKEN || ''
  });
  if (options) {
    Object.entries(options).forEach(([gid, vid]) => {
      params.append('options[' + gid + ']', vid);
    });
  }

  try {
    const res = await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: params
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

/* Wire up product cards: variant change -> price update; option chips -> price update;
   add button -> cart */
function initProductCards(scope) {
  scope = scope || document;
  scope.querySelectorAll('.pcard').forEach(card => {
    if (card.__cardInit) return;          // idempotent guard
    card.__cardInit = true;

    const select = card.querySelector('select.variant-select');
    const btn = card.querySelector('.btn-add');

    /* Variant <select> change: update base price + variant id, then recompute */
    if (select && btn) {
      select.addEventListener('change', () => {
        const opt = select.selectedOptions[0];
        if (!opt) return;
        btn.dataset.basePrice = opt.dataset.price || btn.dataset.basePrice || '0';
        btn.dataset.baseWas   = opt.dataset.was   || '0';
        btn.dataset.variantId = opt.value;
        recomputeCardPrice(card);
      });
    }

    /* Option chip click: toggle active inside its row, then recompute */
    card.querySelectorAll('.opt-row').forEach(row => {
      const chips = row.querySelectorAll('.opt-chip');
      chips.forEach(chip => {
        chip.addEventListener('click', (e) => {
          e.preventDefault();
          chips.forEach(c => c.classList.remove('active'));
          chip.classList.add('active');
          recomputeCardPrice(card);
        });
      });
    });

    /* Add to Cart click: gather options from chips, pass to addToCart */
    if (btn && !btn.__bound) {
      btn.__bound = true;
      btn.addEventListener('click', () => {
        const productId = btn.dataset.productId;
        const variantId = btn.dataset.variantId || (select && select.value) || '';
        const options = gatherCardOptions(card);
        addToCart(btn, productId, variantId, 1, options);
      });
    }
  });
}

document.addEventListener('DOMContentLoaded', () => initProductCards());
