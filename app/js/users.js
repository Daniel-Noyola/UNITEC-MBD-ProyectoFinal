(function () {
  'use strict';

  function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) {
      return;
    }
    modal.hidden = false;
    var firstInput = modal.querySelector('input[type="text"], input[type="email"]');
    if (firstInput) {
      firstInput.focus();
    }
  }

  function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) {
      modal.hidden = true;
    }
  }

  function syncRoleGroup(groupElement) {
    if (!groupElement) {
      return;
    }
    groupElement.querySelectorAll('.role-radio-card').forEach(function (card) {
      var radio = card.querySelector('input[type="radio"]');
      card.classList.toggle('is-selected', Boolean(radio && radio.checked));
    });
  }

  document.querySelectorAll('[data-role-group]').forEach(function (group) {
    group.querySelectorAll('input[type="radio"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        syncRoleGroup(group);
      });
    });
  });

  var openCreateBtn = document.getElementById('open-create-user-modal');
  if (openCreateBtn) {
    openCreateBtn.addEventListener('click', function () {
      openModal('create-user-modal');
    });
  }

  document.querySelectorAll('.js-edit-user').forEach(function (button) {
    button.addEventListener('click', function (event) {
      event.stopPropagation();

      var idInput = document.getElementById('edit-user-id');
      var matriculaInput = document.getElementById('edit-matricula');
      var nameInput = document.getElementById('edit-name');
      var emailInput = document.getElementById('edit-email');
      var phoneInput = document.getElementById('edit-phone');
      var typeId = button.getAttribute('data-type-id') || '';

      if (idInput) idInput.value = button.getAttribute('data-id') || '';
      if (matriculaInput) matriculaInput.value = button.getAttribute('data-matricula') || '';
      if (nameInput) nameInput.value = button.getAttribute('data-name') || '';
      if (emailInput) emailInput.value = button.getAttribute('data-email') || '';
      if (phoneInput) phoneInput.value = button.getAttribute('data-phone') || '';

      document.querySelectorAll('.js-edit-type-radio').forEach(function (radio) {
        radio.checked = radio.value === typeId;
      });
      syncRoleGroup(document.querySelector('[data-role-group="edit"]'));

      openModal('edit-user-modal');
    });
  });

  document.querySelectorAll('.js-status-user').forEach(function (button) {
    button.addEventListener('click', function (event) {
      event.stopPropagation();

      var idInput = document.getElementById('status-user-id');
      var subtitle = document.getElementById('status-user-subtitle');
      var currentStatus = button.getAttribute('data-status') || 'Activo';
      var userName = button.getAttribute('data-name') || '';

      if (idInput) idInput.value = button.getAttribute('data-id') || '';
      if (subtitle) {
        subtitle.textContent = 'Seleccione el estado administrativo para ' + userName + '.';
      }

      document.querySelectorAll('.js-status-radio').forEach(function (radio) {
        radio.checked = radio.value === currentStatus;
      });

      openModal('status-user-modal');
    });
  });

  document.querySelectorAll('tr[data-select-url]').forEach(function (row) {
    row.addEventListener('click', function (event) {
      if (event.target.closest('button, a, input, form')) {
        return;
      }
      var url = row.getAttribute('data-select-url');
      if (url) {
        window.location.href = url;
      }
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
