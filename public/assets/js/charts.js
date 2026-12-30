(function () {
  var PALETTE = ['#FFCC00', '#141413', '#15803D', '#1D4ED8', '#B45309', '#B91C1C', '#57534E', '#0F766E'];

  function formatCompactIdr(value) {
    var abs = Math.abs(value);
    var sign = value < 0 ? '-' : '';
    if (abs >= 1000000000) return sign + (abs / 1000000000).toFixed(1).replace(/\.0$/, '') + 'M';
    if (abs >= 1000000) return sign + (abs / 1000000).toFixed(1).replace(/\.0$/, '') + 'jt';
    if (abs >= 1000) return sign + (abs / 1000).toFixed(0) + 'rb';
    return sign + String(abs);
  }

  function formatFullIdr(value) {
    var n = Number(value || 0);
    var prefix = n < 0 ? '-Rp' : 'Rp';
    return prefix + Math.abs(Math.round(n)).toLocaleString('id-ID');
  }

  function renderSixMonthChart(container) {
    var raw = container.getAttribute('data-series');
    if (!raw) return;
    var series;
    try {
      series = JSON.parse(raw);
    } catch (e) {
      return;
    }
    if (!Array.isArray(series) || series.length === 0) return;

    var maxVal = 0;
    series.forEach(function (d) {
      if (d.income > maxVal) maxVal = d.income;
      if (d.expense > maxVal) maxVal = d.expense;
    });

    if (maxVal === 0) {
      container.innerHTML = '<div class="empty-state"><p style="margin:0;">Belum ada transaksi pemasukan atau pengeluaran dalam 6 bulan terakhir.</p></div>';
      return;
    }

    // Prefer Chart.js 4 when available
    if (typeof window.Chart !== 'undefined') {
      container.innerHTML = '<div class="chart-canvas-wrap"><canvas></canvas></div>';
      var ctx = container.querySelector('canvas').getContext('2d');
      var labels = series.map(function (d) { return d.label; });
      var incomes = series.map(function (d) { return d.income; });
      var expenses = series.map(function (d) { return d.expense; });
      var nets = series.map(function (d) { return d.income - d.expense; });

      new window.Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            {
              label: 'Pemasukan',
              data: incomes,
              backgroundColor: '#15803D',
              borderRadius: 6,
              maxBarThickness: 28,
            },
            {
              label: 'Pengeluaran',
              data: expenses,
              backgroundColor: '#B91C1C',
              borderRadius: 6,
              maxBarThickness: 28,
            },
            {
              type: 'line',
              label: 'Selisih Bersih',
              data: nets,
              borderColor: '#141413',
              backgroundColor: '#FFCC00',
              borderWidth: 2,
              borderDash: [4, 4],
              pointRadius: 4,
              pointHoverRadius: 6,
              tension: 0.25,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#141413',
              titleColor: '#FAF9F5',
              bodyColor: '#FAF9F5',
              padding: 10,
              cornerRadius: 8,
              callbacks: {
                label: function (context) {
                  return context.dataset.label + ': ' + formatFullIdr(context.parsed.y);
                },
              },
            },
          },
          scales: {
            x: {
              grid: { display: false },
              ticks: { color: '#57534E', font: { weight: '600' } },
            },
            y: {
              beginAtZero: true,
              grid: { color: '#ECE8DD' },
              ticks: {
                color: '#57534E',
                callback: function (value) { return formatCompactIdr(value); },
              },
            },
          },
        },
      });
      return;
    }

    // Offline pure-SVG fallback
    var W = 640, H = 240, padL = 56, padR = 16, padT = 16, padB = 34;
    var plotW = W - padL - padR, plotH = H - padT - padB;
    var groupW = plotW / series.length, barW = Math.min(26, groupW * 0.28);
    var svg = ['<svg viewBox="0 0 ' + W + ' ' + H + '" width="100%" role="img" aria-label="Grafik arus kas 6 bulan terakhir">'];
    for (var i = 0; i <= 4; i++) {
      var ratio = i / 4;
      var y = padT + plotH - ratio * plotH;
      svg.push('<line x1="' + padL + '" y1="' + y.toFixed(1) + '" x2="' + (W - padR) + '" y2="' + y.toFixed(1) + '" stroke="#E6E2D6" stroke-width="1"/>');
      svg.push('<text x="' + (padL - 8) + '" y="' + (y + 4).toFixed(1) + '" text-anchor="end" font-size="11" fill="#57534E">' + formatCompactIdr(Math.round(maxVal * ratio)) + '</text>');
    }
    series.forEach(function (item, idx) {
      var cx = padL + idx * groupW + groupW / 2;
      var incH = (item.income / maxVal) * plotH;
      var expH = (item.expense / maxVal) * plotH;
      svg.push('<rect x="' + (cx - barW - 3).toFixed(1) + '" y="' + (padT + plotH - incH).toFixed(1) + '" width="' + barW.toFixed(1) + '" height="' + incH.toFixed(1) + '" rx="4" fill="#15803D"><title>' + item.label + ' Pemasukan: ' + formatFullIdr(item.income) + '</title></rect>');
      svg.push('<rect x="' + (cx + 3).toFixed(1) + '" y="' + (padT + plotH - expH).toFixed(1) + '" width="' + barW.toFixed(1) + '" height="' + expH.toFixed(1) + '" rx="4" fill="#B91C1C"><title>' + item.label + ' Pengeluaran: ' + formatFullIdr(item.expense) + '</title></rect>');
      svg.push('<text x="' + cx.toFixed(1) + '" y="' + (H - 10) + '" text-anchor="middle" font-size="11" font-weight="600" fill="#141413">' + item.label + '</text>');
    });
    svg.push('</svg>');
    container.innerHTML = svg.join('');
  }

  function renderCategoryDoughnut(container) {
    var raw = container.getAttribute('data-categories');
    if (!raw || typeof window.Chart === 'undefined') return;
    var items;
    try {
      items = JSON.parse(raw);
    } catch (e) {
      return;
    }
    if (!Array.isArray(items) || items.length === 0) return;

    var compact = container.getAttribute('data-compact') === '1';
    container.innerHTML = '<div class="chart-canvas-wrap ' + (compact ? 'chart-canvas-wrap--sm' : '') + '"><canvas></canvas></div>';
    var ctx = container.querySelector('canvas').getContext('2d');

    new window.Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: items.map(function (i) { return i.category_name; }),
        datasets: [
          {
            data: items.map(function (i) { return i.total; }),
            backgroundColor: items.map(function (_, idx) { return PALETTE[idx % PALETTE.length]; }),
            borderColor: '#FFFFFF',
            borderWidth: 2,
            hoverOffset: 6,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '64%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              usePointStyle: true,
              boxWidth: 8,
              color: '#57534E',
              padding: 12,
              font: { size: 11, weight: '600' },
            },
          },
          tooltip: {
            backgroundColor: '#141413',
            padding: 10,
            cornerRadius: 8,
            callbacks: {
              label: function (context) {
                var item = items[context.dataIndex];
                return context.label + ': ' + formatFullIdr(item.total) + ' (' + item.percent + '%)';
              },
            },
          },
        },
      },
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-six-month-chart]').forEach(renderSixMonthChart);
    document.querySelectorAll('[data-category-doughnut]').forEach(renderCategoryDoughnut);
  });
})();
