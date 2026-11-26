(function () {
  'use strict';

  function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) {
      return;
    }
    modal.hidden = false;
    var firstInput = modal.querySelector('input:not([type="hidden"]):not([type="file"]), select');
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

  var openCreateBookBtn = document.getElementById('open-create-book-modal');
  if (openCreateBookBtn) {
    openCreateBookBtn.addEventListener('click', function () {
      openModal('create-book-modal');
    });
  }

  document.querySelectorAll('.js-edit-book').forEach(function (button) {
    button.addEventListener('click', function (event) {
      event.stopPropagation();

      var idInput = document.getElementById('edit-book-id');
      var titleInput = document.getElementById('edit-book-title');
      var isbnInput = document.getElementById('edit-book-isbn');
      var yearInput = document.getElementById('edit-book-year');
      var authorSelect = document.getElementById('edit-book-author');
      var categorySelect = document.getElementById('edit-book-category');
      var editorialInput = document.getElementById('edit-book-editorial');
      var preview = document.getElementById('edit-cover-preview');
      var coverUrl = button.getAttribute('data-cover-url') || '';

      if (idInput) idInput.value = button.getAttribute('data-id') || '';
      if (titleInput) titleInput.value = button.getAttribute('data-title') || '';
      if (isbnInput) isbnInput.value = button.getAttribute('data-isbn') || '';
      if (yearInput) yearInput.value = button.getAttribute('data-year') || '';
      if (authorSelect) authorSelect.value = button.getAttribute('data-author-id') || '';
      if (categorySelect) categorySelect.value = button.getAttribute('data-category-id') || '';
      if (editorialInput) editorialInput.value = button.getAttribute('data-editorial') || '';

      if (preview) {
        if (coverUrl !== '') {
          preview.innerHTML = '<img src="' + coverUrl.replace(/"/g, '&quot;') + '" alt="Portada actual">';
        } else {
          preview.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">image</span>';
        }
      }

      openModal('edit-book-modal');
    });
  });

  document.querySelectorAll('.js-open-create-copy').forEach(function (button) {
    button.addEventListener('click', function () {
      var bookIdInput = document.getElementById('create-copy-book-id');
      var subtitle = document.getElementById('create-copy-subtitle');
      var bookTitle = button.getAttribute('data-book-title') || '';

      if (bookIdInput) bookIdInput.value = button.getAttribute('data-book-id') || '';
      if (subtitle && bookTitle !== '') {
        subtitle.textContent = 'Nueva copia física para "' + bookTitle + '".';
      }

      openModal('create-copy-modal');
    });
  });

  document.querySelectorAll('.js-edit-copy').forEach(function (button) {
    button.addEventListener('click', function () {
      var copyIdInput = document.getElementById('edit-copy-id');
      var bookIdInput = document.getElementById('edit-copy-book-id');
      var shelfInput = document.getElementById('edit-copy-shelf');
      var conservationSelect = document.getElementById('edit-copy-conservation');
      var availabilitySelect = document.getElementById('edit-copy-availability');
      var subtitle = document.getElementById('edit-copy-subtitle');

      if (copyIdInput) copyIdInput.value = button.getAttribute('data-copy-id') || '';
      if (bookIdInput) bookIdInput.value = button.getAttribute('data-book-id') || '';
      if (shelfInput) shelfInput.value = button.getAttribute('data-shelf') || '';
      if (conservationSelect) conservationSelect.value = button.getAttribute('data-conservation') || 'Bueno';
      if (availabilitySelect) availabilitySelect.value = button.getAttribute('data-availability') || 'Disponible';
      if (subtitle) {
        subtitle.textContent = 'Ejemplar ' + (button.getAttribute('data-code') || '');
      }

      openModal('edit-copy-modal');
    });
  });

  document.querySelectorAll('.js-cover-input').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      var targetId = input.getAttribute('data-preview-target');
      var preview = targetId ? document.getElementById(targetId) : null;
      if (!file || !preview) {
        return;
      }
      var reader = new FileReader();
      reader.onload = function (event) {
        if (event.target && typeof event.target.result === 'string') {
          preview.innerHTML = '<img src="' + event.target.result + '" alt="Vista previa">';
        }
      };
      reader.readAsDataURL(file);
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
