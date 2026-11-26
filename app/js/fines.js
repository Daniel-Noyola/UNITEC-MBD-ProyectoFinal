(function () {
  'use strict';

  var chartElement = document.getElementById('chart-fines-monthly');
  var chartDataElement = document.getElementById('fines-chart-data');

  if (typeof ApexCharts !== 'undefined' && chartElement && chartDataElement) {
    var trend = { categories: [], collected: [], generated: [], has_data: false };
    try {
      trend = JSON.parse(chartDataElement.textContent || '{}');
    } catch (error) {
      trend = { categories: [], collected: [], generated: [], has_data: false };
    }

    var collectedSeries = Array.isArray(trend.collected) ? trend.collected : [];
    var generatedSeries = Array.isArray(trend.generated) ? trend.generated : [];
    var categories = Array.isArray(trend.categories) ? trend.categories : [];
    var hasPositiveValues = collectedSeries.concat(generatedSeries).some(function (value) {
      return Number(value) > 0;
    });

    var yaxisConfig = {
      labels: {
        style: { colors: '#475569', fontSize: '12px' },
        formatter: function (val) {
          return '$' + Number(val).toLocaleString('es-MX', { maximumFractionDigits: 0 });
        }
      }
    };

    if (!hasPositiveValues) {
      yaxisConfig.min = 0;
      yaxisConfig.max = 100;
      yaxisConfig.tickAmount = 4;
    }

    var finesChart = new ApexCharts(chartElement, {
      chart: {
        type: 'bar',
        height: 240,
        fontFamily: 'Inter, sans-serif',
        toolbar: { show: false }
      },
      series: [
        { name: 'Cobrado', data: collectedSeries },
        { name: 'Generado', data: generatedSeries }
      ],
      colors: ['#15803d', '#b91c1c'],
      plotOptions: {
        bar: {
          horizontal: false,
          columnWidth: '46%',
          borderRadius: 6,
          borderRadiusApplication: 'end'
        }
      },
      dataLabels: { enabled: false },
      stroke: { show: true, width: 3, colors: ['transparent'] },
      xaxis: {
        categories: categories,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: '#475569', fontSize: '12px' } }
      },
      yaxis: yaxisConfig,
      grid: {
        borderColor: '#e2e8f0',
        strokeDashArray: 4
      },
      legend: { show: false },
      tooltip: {
        theme: 'light',
        y: {
          formatter: function (val) {
            return '$' + Number(val).toLocaleString('es-MX', {
              minimumFractionDigits: 2,
              maximumFractionDigits: 2
            }) + ' MXN';
          }
        }
      }
    });

    finesChart.render();
  }

  function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) {
      return;
    }
    modal.hidden = false;
    var primaryBtn = modal.querySelector('button[type="submit"]');
    if (primaryBtn) {
      primaryBtn.focus();
    }
  }

  function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
      modal.hidden = true;
    }
  }

  function buildPayMessage(amount, willUnlock) {
    var messageEl = document.getElementById('pay-modal-message');
    if (!messageEl) {
      return;
    }
    messageEl.textContent = '';

    messageEl.appendChild(document.createTextNode('Al confirmar el pago de '));
    var amountStrong = document.createElement('strong');
    amountStrong.className = 'tabular-nums';
    amountStrong.textContent = amount;
    messageEl.appendChild(amountStrong);

    if (willUnlock) {
      messageEl.appendChild(document.createTextNode(', el usuario quedará automáticamente '));
      var statusStrong = document.createElement('strong');
      statusStrong.textContent = 'Habilitado';
      messageEl.appendChild(statusStrong);
      messageEl.appendChild(document.createTextNode(' para nuevos préstamos.'));
    } else {
      messageEl.appendChild(
        document.createTextNode(
          ', la sanción pasará a Pagada. El usuario conservará su restricción vigente mientras tenga otros adeudos, préstamos vencidos o cuenta no activa (RN-04).'
        )
      );
    }
  }

  function buildWaiveMessage(amount, willUnlock) {
    var messageEl = document.getElementById('waive-modal-message');
    if (!messageEl) {
      return;
    }
    messageEl.textContent = '';

    messageEl.appendChild(document.createTextNode('Se condonará el adeudo de '));
    var amountStrong = document.createElement('strong');
    amountStrong.className = 'tabular-nums';
    amountStrong.textContent = amount;
    messageEl.appendChild(amountStrong);

    if (willUnlock) {
      messageEl.appendChild(
        document.createTextNode(' conservando el registro contable (RN-06), y el usuario quedará ')
      );
      var statusStrong = document.createElement('strong');
      statusStrong.textContent = 'Habilitado';
      messageEl.appendChild(statusStrong);
      messageEl.appendChild(document.createTextNode(' para nuevos préstamos.'));
    } else {
      messageEl.appendChild(
        document.createTextNode(
          ' conservando el registro contable (RN-06). El usuario mantendrá bloqueo si aún tiene otros adeudos o libros vencidos.'
        )
      );
    }
  }

  document.querySelectorAll('.js-open-pay-modal').forEach(function (button) {
    button.addEventListener('click', function () {
      var fineId = button.getAttribute('data-fine-id') || '';
      var folio = button.getAttribute('data-folio') || '';
      var userName = button.getAttribute('data-user-name') || '';
      var amount = button.getAttribute('data-amount') || '$0.00 MXN';
      var willUnlock = button.getAttribute('data-will-unlock') === '1';

      var idInput = document.getElementById('pay-modal-fine-id');
      var subtitleEl = document.getElementById('pay-modal-subtitle');

      if (idInput) {
        idInput.value = fineId;
      }
      if (subtitleEl) {
        subtitleEl.textContent = folio + ' · ' + userName;
      }

      buildPayMessage(amount, willUnlock);
      openModal('pay-modal');
    });
  });

  document.querySelectorAll('.js-open-waive-modal').forEach(function (button) {
    button.addEventListener('click', function () {
      var fineId = button.getAttribute('data-fine-id') || '';
      var folio = button.getAttribute('data-folio') || '';
      var userName = button.getAttribute('data-user-name') || '';
      var amount = button.getAttribute('data-amount') || '$0.00 MXN';
      var willUnlock = button.getAttribute('data-will-unlock') === '1';

      var idInput = document.getElementById('waive-modal-fine-id');
      var subtitleEl = document.getElementById('waive-modal-subtitle');

      if (idInput) {
        idInput.value = fineId;
      }
      if (subtitleEl) {
        subtitleEl.textContent = folio + ' · ' + userName;
      }

      buildWaiveMessage(amount, willUnlock);
      openModal('waive-modal');
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach(function (button) {
    button.addEventListener('click', function () {
      closeModal(button.getAttribute('data-close-modal'));
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
    backdrop.addEventListener('click', function (event) {
      if (event.target === backdrop) {
        backdrop.hidden = true;
      }
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') {
      return;
    }
    document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(function (backdrop) {
      backdrop.hidden = true;
    });
  });
})();
