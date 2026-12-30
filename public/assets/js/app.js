(function () {
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

    var confirmText = form.getAttribute('data-confirm');
    if (confirmText && !window.confirm(confirmText)) {
      e.preventDefault();
      return;
    }
  });

  // Transaction form dynamic toggle (income / expense / transfer)
  document.addEventListener('DOMContentLoaded', function () {
    var typeSelect = document.querySelector('[data-tx-type-select]');
    if (!typeSelect) return;

    var targetWrap = document.querySelector('[data-tx-target-wrap]');
    var categoryWrap = document.querySelector('[data-tx-category-wrap]');
    var categorySelect = document.querySelector('[data-tx-category-select]');

    function syncFields() {
      var val = typeSelect.value;
      if (targetWrap) {
        targetWrap.style.display = val === 'transfer' ? '' : 'none';
      }
      if (categoryWrap) {
        categoryWrap.style.display = val === 'transfer' ? 'none' : '';
      }
      if (categorySelect && val !== 'transfer') {
        var options = Array.from(categorySelect.options);
        var currentValid = false;
        options.forEach(function (opt) {
          var optType = opt.getAttribute('data-cat-type');
          if (!optType) return;
          var match = optType === val;
          opt.hidden = !match;
          opt.disabled = !match;
          if (match && opt.selected) currentValid = true;
        });
        if (!currentValid) {
          var firstMatch = options.find(function (o) { return o.getAttribute('data-cat-type') === val; });
          if (firstMatch) categorySelect.value = firstMatch.value;
        }
      }
    }

    typeSelect.addEventListener('change', syncFields);
    syncFields();
  });
})();
