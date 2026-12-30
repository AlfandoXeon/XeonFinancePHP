(function () {
  var lastTrigger = null;

  function openModal(modal) {
    if (!modal) return;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    var dialog = modal.querySelector('.modal-dialog');
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduced && dialog && typeof window.gsap !== 'undefined') {
      window.gsap.fromTo(dialog, { y: 12, scale: 0.97, opacity: 0 }, { y: 0, scale: 1, opacity: 1, duration: 0.22, ease: 'power2.out', clearProps: 'transform,opacity' });
    }
    var firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea, button');
    if (firstInput) {
      firstInput.focus();
    }
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
    lastTrigger = null;
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) {
      e.preventDefault();
      lastTrigger = opener;
      var modalId = opener.getAttribute('data-modal-open');
      var modal = document.getElementById(modalId);
      if (modal) {
        // Populate optional data-fill-* fields
        Array.from(opener.attributes).forEach(function (attr) {
          if (attr.name.indexOf('data-fill-') === 0) {
            var fieldName = attr.name.slice('data-fill-'.length);
            var target = modal.querySelector('[data-modal-field="' + fieldName + '"]');
            if (target) {
              if (target.tagName === 'INPUT' || target.tagName === 'SELECT' || target.tagName === 'TEXTAREA') {
                target.value = attr.value;
              } else {
                target.textContent = attr.value;
              }
            }
          }
        });
        if (opener.hasAttribute('data-modal-action')) {
          var form = modal.querySelector('form');
          if (form) {
            form.setAttribute('action', opener.getAttribute('data-modal-action'));
          }
        }
        openModal(modal);
      }
      return;
    }

    var closer = e.target.closest('[data-modal-close]');
    if (closer) {
      e.preventDefault();
      closeModal(closer.closest('.modal-backdrop'));
      return;
    }

    if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
      closeModal(e.target);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop.is-open').forEach(closeModal);
    }
  });
})();
