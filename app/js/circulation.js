(function () {
  'use strict';

  var conditionGroup = document.querySelector('[data-condition-group]');
  if (!conditionGroup) {
    return;
  }

  function syncConditionCards() {
    conditionGroup.querySelectorAll('.condition-card').forEach(function (card) {
      var radio = card.querySelector('input[type="radio"]');
      card.classList.toggle('is-selected', Boolean(radio && radio.checked));
    });
  }

  conditionGroup.querySelectorAll('input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', syncConditionCards);
  });

  syncConditionCards();
})();
