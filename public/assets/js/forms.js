// STRIDE — validation des formulaires + confirmation avant suppression
// (l'affichage/masquage du mot de passe reste géré par main.js)
(function () {
  // Formulaires marqués data-validate : on bloque l'envoi seulement si un champ est invalide.
  // Quand tout est valide, le formulaire part normalement (POST) vers le serveur,
  // qui revalide de son côté.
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
