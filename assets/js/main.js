// Swift-Way Logistics — main.js

// ── Header scroll shrink ──────────────────────────────────
const siteHeader = document.getElementById('site-header');
if (siteHeader) {
  window.addEventListener('scroll', () => {
    siteHeader.classList.toggle('scrolled', window.scrollY > 60);
  }, { passive: true });
}

// ── Mobile nav toggle ─────────────────────────────────────
const hamburger = document.getElementById('hamburger');
const nav       = document.querySelector('.header-nav');
if (hamburger && nav) {
  hamburger.addEventListener('click', () => {
    nav.classList.toggle('open');
  });
}

// ── Admin mobile sidebar toggle ───────────────────────────
const sidebarToggle = document.getElementById('adminSidebarToggle');
const adminSidebar  = document.querySelector('.admin-sidebar');
if (sidebarToggle && adminSidebar) {
  sidebarToggle.addEventListener('click', () => {
    adminSidebar.classList.toggle('mobile-open');
  });
}

// ── Toast utility ─────────────────────────────────────────
function showToast(msg, duration = 3000) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), duration);
}

// Auto-show toast from URL param
(function() {
  const params = new URLSearchParams(window.location.search);
  if (params.get('deleted') === '1') showToast('Shipment deleted successfully.');
  if (params.get('updated') === '1') showToast('Status updated successfully.');
})();

// ── Tracking number uppercase input ───────────────────────
const trackInput = document.querySelector('.tracker-input');
if (trackInput) {
  trackInput.addEventListener('input', function() {
    const pos = this.selectionStart;
    this.value = this.value.toUpperCase();
    this.setSelectionRange(pos, pos);
  });
}

// ── Copy tracking number on click ─────────────────────────
document.querySelectorAll('.tn-mono').forEach(el => {
  el.style.cursor = 'pointer';
  el.title = 'Click to copy tracking number';
  el.addEventListener('click', () => {
    const text = el.textContent.trim();
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(() => {
        showToast('Tracking number ' + text + ' copied!');
      });
    }
  });
});

// ── Animate progress bar on load ─────────────────────────
window.addEventListener('load', () => {
  const bar = document.querySelector('.progress-bar');
  if (bar) {
    const target = bar.style.width;
    bar.style.width = '0';
    setTimeout(() => { bar.style.width = target; }, 100);
  }
});

// ── Smooth scroll for anchor links ───────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});


// ── Hero Background Slider ────────────────────────────────
(function() {
  const slider = document.getElementById('heroSlider');
  if (!slider) return;
  const slides  = Array.from(slider.querySelectorAll('.hero-slide'));
  const dots    = Array.from(document.querySelectorAll('#heroSlideDots .hero-dot'));
  const eyebrow = document.getElementById('heroSlideEyebrow');
  const prevBtn = document.getElementById('heroPrev');
  const nextBtn = document.getElementById('heroNext');
  if (slides.length < 2) return;

  let current = 0;
  let timer = null;

  function goTo(idx) {
    current = (idx + slides.length) % slides.length;
    slides.forEach((s, i) => s.classList.toggle('active', i === current));
    dots.forEach((d, i) => d.classList.toggle('active', i === current));
    if (eyebrow && slides[current].dataset.eyebrow) {
      eyebrow.textContent = slides[current].dataset.eyebrow;
    }
  }

  function startAuto() {
    clearInterval(timer);
    timer = setInterval(() => goTo(current + 1), 5500);
  }

  if (prevBtn) prevBtn.addEventListener('click', () => { goTo(current - 1); startAuto(); });
  if (nextBtn) nextBtn.addEventListener('click', () => { goTo(current + 1); startAuto(); });
  dots.forEach((d, i) => d.addEventListener('click', () => { goTo(i); startAuto(); }));

  startAuto();
})();
