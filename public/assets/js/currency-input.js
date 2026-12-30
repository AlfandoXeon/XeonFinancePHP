(function () {
  function formatDigits(raw) {
    var digits = String(raw || '').replace(/\D/g, '');
    if (!digits) return '';
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function bindCurrencyInputs() {
    document.querySelectorAll('[data-currency-input]').forEach(function (input) {
      if (input.value) {
        input.value = formatDigits(input.value);
      }
      input.addEventListener('input', function () {
        input.value = formatDigits(input.value);
      });
    });
  }

  document.addEventListener('DOMContentLoaded', bindCurrencyInputs);
})();
