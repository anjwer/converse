// Formulaires : afficher/masquer le mot de passe, validation, confirmation avant suppression.
// Chargé par modal.php sur les pages auth/*, customer/form et les pages order/*.
(function () {
  // --- Bouton "Afficher / Masquer" du mot de passe (.pw > input + .pw__toggle) ---
  document.querySelectorAll('.pw__toggle').forEach(function (btn) {
    var showLabel = btn.dataset.show || btn.textContent.trim();
    var hideLabel = btn.dataset.hide || 'Hide';
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      if (!input) return;
      var reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      btn.textContent = reveal ? hideLabel : showLabel;
      btn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
    });
  });

  // --- Formulaires marques data-validate : on bloque l'envoi seulement si un champ est invalide.
  // Quand tout est valide, le formulaire part normalement (POST) vers le serveur,
  // qui revalide de son cote.
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      var ok = true;
      form.querySelectorAll('.field').forEach(function (field) {
        var input = field.querySelector('input');
        if (!input) return;
        var valid = input.checkValidity();
        if (valid && input.dataset.match) {
          var other = form.querySelector(input.dataset.match);
          valid = !!other && input.value === other.value;
        }
        field.classList.toggle('invalid', !valid);
        if (!valid) ok = false;
      });
      if (!ok) e.preventDefault();
    });
  });

  // <form data-confirm="Message ?"> : demande confirmation avant d'envoyer 
  document.addEventListener('submit', function (e) {
    var msg = e.target.dataset && e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
  });
})();
