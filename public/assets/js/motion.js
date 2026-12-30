(function () {
  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reducedMotion || typeof window.gsap === 'undefined') {
    return;
  }

  function formatIdr(value, withSign) {
    var rounded = Math.round(value);
    var absStr = Math.abs(rounded).toLocaleString('id-ID');
    if (rounded < 0) return '-Rp' + absStr;
    if (withSign && rounded > 0) return '+Rp' + absStr;
    return 'Rp' + absStr;
  }

  document.addEventListener('DOMContentLoaded', function () {
    // 1. Staggered reveal for cards and metric tiles
    var animatedEls = document.querySelectorAll('[data-animate="card"]');
    if (animatedEls.length > 0) {
      window.gsap.from(animatedEls, {
        y: 14,
        opacity: 0,
        duration: 0.45,
        stagger: 0.045,
        ease: 'power2.out',
        clearProps: 'transform,opacity',
      });
    }

    // 2. Smooth Rupiah count-up for hero & cashflow metrics
    document.querySelectorAll('[data-countup]').forEach(function (el) {
      var target = Number(el.getAttribute('data-countup'));
      if (!Number.isFinite(target) || target === 0) return;
      var withSign = el.getAttribute('data-countup-sign') === '1';
      var state = { val: 0 };
      window.gsap.to(state, {
        val: target,
        duration: 0.75,
        ease: 'power2.out',
        onUpdate: function () {
          el.textContent = formatIdr(state.val, withSign);
        },
        onComplete: function () {
          el.textContent = formatIdr(target, withSign);
        },
      });
    });

    // 3. Subtle entrance for auth card
    var authCard = document.querySelector('.auth-card');
    if (authCard) {
      window.gsap.from(authCard, {
        y: 16,
        opacity: 0,
        duration: 0.5,
        ease: 'power2.out',
        clearProps: 'transform,opacity',
      });
    }
  });
})();
