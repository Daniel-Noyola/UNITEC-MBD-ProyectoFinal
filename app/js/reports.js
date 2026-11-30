(function () {
  'use strict';

  var printButtons = document.querySelectorAll('[data-print-report]');
  printButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      window.print();
    });
  });

  var chartDataEl = document.getElementById('report-chart-data');
  var chartCanvasEl = document.getElementById('chart-report-hero');
  if (typeof ApexCharts === 'undefined' || !chartDataEl || !chartCanvasEl) {
    return;
  }

  var chartConfig = {};
  try {
    chartConfig = JSON.parse(chartDataEl.textContent || '{}');
  } catch (error) {
    chartConfig = {};
  }

  if (!chartConfig.has_data) {
    return;
  }

  var categories = Array.isArray(chartConfig.categories) ? chartConfig.categories : [];
  var fullLabels = Array.isArray(chartConfig.full_labels) ? chartConfig.full_labels : [];
  var colors = Array.isArray(chartConfig.colors) ? chartConfig.colors : ['#1e3a8a'];
  var series = Array.isArray(chartConfig.series) ? chartConfig.series : [];
  var options = null;

  if (chartConfig.type === 'stacked_combo_currency') {
    options = {
      chart: {
        type: 'line',
        height: 340,
        fontFamily: 'Inter, sans-serif',
        toolbar: { show: false },
        zoom: { enabled: false }
      },
      series: series,
      colors: colors,
      stroke: {
        width: [0, 0, 0, 3],
        curve: 'smooth'
      },
      plotOptions: {
        bar: {
          columnWidth: '54%',
          borderRadius: 4
        }
      },
      markers: {
        size: [0, 0, 0, 4],
        strokeWidth: 0
      },
      dataLabels: { enabled: false },
      xaxis: {
        categories: categories,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: '#475569', fontSize: '12px' } }
      },
      yaxis: [
        {
          title: {
            text: 'Monto (MXN)',
            style: { color: '#475569', fontSize: '12px', fontWeight: 500 }
          },
          labels: {
            style: { colors: '#475569', fontSize: '12px' },
            formatter: function (val) {
              return '$' + Number(val).toLocaleString('es-MX', { maximumFractionDigits: 0 });
            }
          }
        },
        {
          opposite: true,
          min: 0,
          max: 100,
          tickAmount: 5,
          title: {
            text: '% Recuperación',
            style: { color: '#1e3a8a', fontSize: '12px', fontWeight: 500 }
          },
          labels: {
            style: { colors: '#1e3a8a', fontSize: '12px' },
            formatter: function (val) {
              return Math.round(val) + '%';
            }
          }
        }
      ],
      grid: {
        borderColor: '#e2e8f0',
        strokeDashArray: 4
      },
      legend: {
        position: 'top',
        horizontalAlign: 'left',
        fontSize: '12px',
        labels: { colors: '#475569' }
      },
      tooltip: {
        theme: 'light',
        shared: true,
        intersect: false,
        y: {
          formatter: function (val, opts) {
            var sIdx = opts && typeof opts.seriesIndex === 'number' ? opts.seriesIndex : 0;
            if (sIdx === 3) {
              return Number(val).toFixed(1) + '%';
            }
            return '$' + Number(val).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MXN';
          }
        }
      }
    };
  } else if (chartConfig.type === 'stacked_bar_horizontal') {
    options = {
      chart: {
        type: 'bar',
        stacked: true,
        height: Math.max(280, categories.length * 44),
        fontFamily: 'Inter, sans-serif',
        toolbar: { show: false }
      },
      series: series,
      colors: colors,
      plotOptions: {
        bar: {
          horizontal: true,
          barHeight: '58%',
          borderRadius: 3
        }
      },
      dataLabels: {
        enabled: true,
        style: { fontSize: '11px', fontWeight: 600, colors: ['#ffffff'] },
        formatter: function (val) {
          return Number(val) > 0 ? val : '';
        }
      },
      xaxis: {
        categories: categories,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: {
          style: { colors: '#475569', fontSize: '12px' },
          formatter: function (val) {
            return Math.round(val);
          }
        }
      },
      yaxis: {
        labels: {
          maxWidth: 185,
          style: { colors: '#0f172a', fontSize: '12px', fontWeight: 500 }
        }
      },
      grid: {
        borderColor: '#e2e8f0',
        strokeDashArray: 4,
        xaxis: { lines: { show: true } },
        yaxis: { lines: { show: false } }
      },
      legend: {
        position: 'top',
        horizontalAlign: 'left',
        fontSize: '12px',
        labels: { colors: '#475569' }
      },
      tooltip: {
        theme: 'light',
        shared: true,
        intersect: false,
        x: {
          formatter: function (val, opts) {
            var idx = opts && typeof opts.dataPointIndex === 'number' ? opts.dataPointIndex : -1;
            return idx >= 0 && fullLabels[idx] ? fullLabels[idx] : val;
          }
        },
        y: {
          formatter: function (val) {
            return Number(val).toLocaleString('es-MX') + ' ejemplares';
          }
        }
      }
    };
  } else {
    // grouped_bar_horizontal
    options = {
      chart: {
        type: 'bar',
        height: Math.max(300, categories.length * 46),
        fontFamily: 'Inter, sans-serif',
        toolbar: { show: false }
      },
      series: series,
      colors: colors,
      plotOptions: {
        bar: {
          horizontal: true,
          barHeight: '66%',
          borderRadius: 4,
          dataLabels: { position: 'top' }
        }
      },
      dataLabels: {
        enabled: true,
        offsetX: 16,
        style: { fontSize: '11px', fontWeight: 600, colors: ['#0f172a'] },
        formatter: function (val) {
          return Number(val) > 0 ? val : '';
        }
      },
      stroke: {
        show: true,
        width: 2,
        colors: ['transparent']
      },
      xaxis: {
        categories: categories,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: {
          style: { colors: '#475569', fontSize: '12px' },
          formatter: function (val) {
            return Math.round(val);
          }
        }
      },
      yaxis: {
        labels: {
          maxWidth: 205,
          style: { colors: '#0f172a', fontSize: '12px', fontWeight: 500 }
        }
      },
      grid: {
        borderColor: '#e2e8f0',
        strokeDashArray: 4,
        xaxis: { lines: { show: true } },
        yaxis: { lines: { show: false } }
      },
      legend: {
        position: 'top',
        horizontalAlign: 'left',
        fontSize: '12px',
        labels: { colors: '#475569' }
      },
      tooltip: {
        theme: 'light',
        shared: true,
        intersect: false,
        x: {
          formatter: function (val, opts) {
            var idx = opts && typeof opts.dataPointIndex === 'number' ? opts.dataPointIndex : -1;
            return idx >= 0 && fullLabels[idx] ? fullLabels[idx] : val;
          }
        },
        y: {
          formatter: function (val) {
            return Number(val).toLocaleString('es-MX');
          }
        }
      }
    };
  }

  var chart = new ApexCharts(chartCanvasEl, options);
  chart.render();
})();
