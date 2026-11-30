(function () {
  'use strict';

  var chartsDataEl = document.getElementById('dashboard-charts-data');
  if (typeof ApexCharts === 'undefined' || !chartsDataEl) {
    return;
  }

  var payload = {};
  try {
    payload = JSON.parse(chartsDataEl.textContent || '{}');
  } catch (error) {
    payload = {};
  }

  // 1. Gráfica de Dona: Estado del Acervo
  var donutEl = document.getElementById('chart-collection-status');
  var collectionData = payload.collectionStatus || {};
  if (donutEl) {
    var totalCopies = Number(collectionData.total || 0);
    var collectionChart = new ApexCharts(donutEl, {
      chart: {
        type: 'donut',
        height: 220,
        fontFamily: 'Inter, sans-serif'
      },
      series: Array.isArray(collectionData.series) ? collectionData.series : [],
      labels: Array.isArray(collectionData.labels) ? collectionData.labels : [],
      colors: Array.isArray(collectionData.colors) ? collectionData.colors : ['#15803d', '#1e3a8a', '#b45309'],
      dataLabels: { enabled: false },
      stroke: { width: 2, colors: ['#ffffff'] },
      plotOptions: {
        pie: {
          donut: {
            size: '68%',
            labels: {
              show: true,
              name: {
                show: true,
                fontSize: '12px',
                color: '#475569',
                offsetY: -4
              },
              value: {
                show: true,
                fontSize: '20px',
                fontWeight: 600,
                color: '#0f172a',
                offsetY: 4,
                formatter: function (val) {
                  return Number(val).toLocaleString('es-MX');
                }
              },
              total: {
                show: true,
                label: 'Total Acervo',
                fontSize: '12px',
                color: '#475569',
                formatter: function () {
                  return totalCopies.toLocaleString('es-MX');
                }
              }
            }
          }
        }
      },
      legend: {
        position: 'bottom',
        fontSize: '12px',
        labels: { colors: '#475569' },
        markers: { width: 8, height: 8, radius: 99 },
        itemMargin: { horizontal: 8, vertical: 2 }
      },
      tooltip: {
        theme: 'light',
        y: {
          formatter: function (val) {
            return Number(val).toLocaleString('es-MX') + ' ejemplares';
          }
        }
      }
    });
    collectionChart.render();
  }

  // 2. Gráfica Protagonista Mixta: Flujo de Circulación (Préstamos, Devoluciones y Retrasos)
  var flowEl = document.getElementById('chart-circulation-flow');
  var flowData = payload.circulationFlow || {};
  if (flowEl) {
    var loanSeries = Array.isArray(flowData.loans) ? flowData.loans : [];
    var returnSeries = Array.isArray(flowData.returns) ? flowData.returns : [];
    var overdueSeries = Array.isArray(flowData.overdue) ? flowData.overdue : [];
    var hasFlowValues = loanSeries.concat(returnSeries, overdueSeries).some(function (value) {
      return Number(value) > 0;
    });

    var flowYaxis = {
      labels: {
        style: { colors: '#475569', fontSize: '12px' },
        formatter: function (val) {
          return Math.round(val);
        }
      }
    };

    if (!hasFlowValues) {
      flowYaxis.min = 0;
      flowYaxis.max = 5;
      flowYaxis.tickAmount = 5;
    }

    var circulationChart = new ApexCharts(flowEl, {
      chart: {
        type: 'line',
        height: 285,
        fontFamily: 'Inter, sans-serif',
        toolbar: { show: false },
        zoom: { enabled: false }
      },
      series: [
        { name: 'Préstamos', type: 'area', data: loanSeries },
        { name: 'Devoluciones', type: 'area', data: returnSeries },
        { name: 'Con retraso', type: 'line', data: overdueSeries }
      ],
      colors: ['#1e3a8a', '#0f766e', '#b91c1c'],
      dataLabels: { enabled: false },
      stroke: {
        curve: 'smooth',
        width: [2.5, 2.5, 2],
        dashArray: [0, 0, 5]
      },
      fill: {
        type: ['gradient', 'gradient', 'solid'],
        opacity: [1, 1, 1],
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.22,
          opacityTo: 0.02,
          stops: [0, 95, 100]
        }
      },
      markers: {
        size: [0, 0, 3],
        strokeWidth: 0,
        hover: { sizeOffset: 2 }
      },
      xaxis: {
        categories: Array.isArray(flowData.categories) ? flowData.categories : [],
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: '#475569', fontSize: '12px' } }
      },
      yaxis: flowYaxis,
      grid: {
        borderColor: '#e2e8f0',
        strokeDashArray: 4,
        padding: { left: 6, right: 6 }
      },
      legend: { show: false },
      tooltip: {
        theme: 'light',
        shared: true,
        intersect: false,
        y: {
          formatter: function (val) {
            return Number(val).toLocaleString('es-MX') + ' ejemplares';
          }
        }
      }
    });
    circulationChart.render();
  }

  // 3. Gráfica de Barras Horizontales: Demanda por Categoría
  var categoryEl = document.getElementById('chart-category-demand');
  var categoryData = payload.categoryDemand || {};
  if (categoryEl && categoryData.has_data) {
    var fullNames = Array.isArray(categoryData.full_names) ? categoryData.full_names : [];
    var activeCounts = Array.isArray(categoryData.active_counts) ? categoryData.active_counts : [];

    var categoryChart = new ApexCharts(categoryEl, {
      chart: {
        type: 'bar',
        height: 250,
        fontFamily: 'Inter, sans-serif',
        toolbar: { show: false }
      },
      series: [
        {
          name: 'Préstamos',
          data: Array.isArray(categoryData.loan_counts) ? categoryData.loan_counts : []
        }
      ],
      colors: ['#0f766e'],
      plotOptions: {
        bar: {
          horizontal: true,
          barHeight: '56%',
          borderRadius: 4,
          borderRadiusApplication: 'end'
        }
      },
      dataLabels: {
        enabled: true,
        style: { fontSize: '11px', fontWeight: 600, colors: ['#ffffff'] },
        formatter: function (val) {
          return val;
        }
      },
      xaxis: {
        categories: Array.isArray(categoryData.categories) ? categoryData.categories : [],
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: {
          style: { colors: '#475569', fontSize: '11px' },
          formatter: function (val) {
            return Math.round(val);
          }
        }
      },
      yaxis: {
        labels: {
          maxWidth: 165,
          style: { colors: '#0f172a', fontSize: '12px', fontWeight: 500 }
        }
      },
      grid: {
        borderColor: '#e2e8f0',
        strokeDashArray: 4,
        xaxis: { lines: { show: true } },
        yaxis: { lines: { show: false } },
        padding: { top: -8, bottom: -6, left: 4, right: 8 }
      },
      tooltip: {
        theme: 'light',
        x: {
          formatter: function (val, opts) {
            var idx = opts && typeof opts.dataPointIndex === 'number' ? opts.dataPointIndex : -1;
            return idx >= 0 && fullNames[idx] ? fullNames[idx] : val;
          }
        },
        y: {
          formatter: function (val, opts) {
            var idx = opts && typeof opts.dataPointIndex === 'number' ? opts.dataPointIndex : -1;
            var active = idx >= 0 && typeof activeCounts[idx] === 'number' ? activeCounts[idx] : 0;
            return Number(val).toLocaleString('es-MX') + ' préstamos (' + active + ' activos en calle)';
          }
        }
      }
    });
    categoryChart.render();
  }
})();
