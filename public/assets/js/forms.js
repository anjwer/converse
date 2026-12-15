// Formulaires : afficher/masquer le mot de passe, validation, confirmation avant suppression,
// protection contre le double envoi.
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

  // --- Protection contre le double envoi -----------------------------------
  // Pour chaque <form method="post"> :
  //  - au submit, on desactive le bouton submitter (apres avoir laisse l'envoi partir)
  //  - si l'utilisateur revient via bfcache, on reactive tout (pageshow)
  //
  // Note : on ecoute sur `document` pour couvrir aussi les formulaires
  // injectes dynamiquement (ex. lignes de commande clonees depuis un <template>).
  var doubleSubmitGuard = function (e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;

    // Submit annule (validation, confirm, CSRF manquant...) -> ne rien desactiver.
    if (e.defaultPrevented) return;

    // Bouton reellement utilise pour soumettre (peut etre null si Enter dans un input).
    var submitter = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
    if (!submitter) return;

    // On differe : laisser le navigateur construire la requete AVANT de desactiver.
    // Sinon, dans Firefox notamment, le bouton desactive est retire du FormData
    // et le champ "name" du bouton n'est pas envoye.
    setTimeout(function () {
      submitter.disabled = true;
      submitter.setAttribute('aria-busy', 'true');
      // Optionnel : si tu veux un retour visuel, ajoute une classe ;
      // le bouton sera reactive sur pageshow (retour arriere).
      submitter.dataset.originalLabel = submitter.dataset.originalLabel || submitter.textContent;
      submitter.textContent = submitter.dataset.busyLabel || 'Sending…';
    }, 0);
  };

  document.addEventListener('submit', doubleSubmitGuard);

  // Retour arriere / bfcache : reactiver tous les boutons desactives
  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return; // seulement si restaure depuis le cache
    document.querySelectorAll('form[method="post"] [disabled][aria-busy="true"]').forEach(function (btn) {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      if (btn.dataset.originalLabel) {
        btn.textContent = btn.dataset.originalLabel;
      }
    });
  });
})();