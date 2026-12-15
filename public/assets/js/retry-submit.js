(function () {
  const forms = Array.from(document.querySelectorAll('form[data-network-retry]'));
  if (forms.length === 0) return;

  function getStatus(form) {
    let status = form.querySelector('[data-network-status]');
    if (!status) {
      status = document.createElement('div');
      status.className = 'network-retry-status';
      status.dataset.networkStatus = '';
      status.setAttribute('role', 'alert');
      status.setAttribute('aria-live', 'assertive');

      const message = document.createElement('p');
      message.dataset.networkMessage = '';
      status.appendChild(message);

      const retry = document.createElement('button');
      retry.type = 'button';
      retry.className = 'btn btn--outline';
      retry.dataset.networkRetryButton = '';
      retry.textContent = form.dataset.retryLabel;
      retry.hidden = true;
      retry.addEventListener('click', function () {
        const submitter = form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitter && submitter.disabled) {
          submitter.disabled = false;
          submitter.removeAttribute('aria-busy');
        }
        form.requestSubmit(submitter || undefined);
      });
      status.appendChild(retry);
      form.prepend(status);
    }
    return status;
  }

  function showStatus(form, message, retryAvailable) {
    const status = getStatus(form);
    status.querySelector('[data-network-message]').textContent = message;
    status.querySelector('[data-network-retry-button]').hidden = !retryAvailable;
    status.hidden = false;
  }

  function restoreSubmitter(submitter) {
    if (!submitter) return;
    submitter.disabled = false;
    submitter.removeAttribute('aria-busy');
    if (submitter.dataset.originalLabel) {
      submitter.textContent = submitter.dataset.originalLabel;
    }
  }

  forms.forEach(function (form) {
    form.addEventListener('submit', async function (event) {
      if (form.dataset.networkNativeFallback === 'true') {
        delete form.dataset.networkNativeFallback;
        return;
      }

      event.preventDefault();
      if (form.dataset.networkInFlight === 'true') return;

      if (!navigator.onLine) {
        showStatus(form, form.dataset.offlineMessage, true);
        return;
      }

      const submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
      form.dataset.networkInFlight = 'true';
      if (submitter) {
        submitter.disabled = true;
        submitter.setAttribute('aria-busy', 'true');
        if (submitter.tagName === 'BUTTON') {
          submitter.dataset.originalLabel = submitter.dataset.originalLabel || submitter.textContent;
          submitter.textContent = form.dataset.sendingLabel;
        }
      }
      showStatus(form, form.dataset.sendingLabel, false);

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          credentials: 'same-origin',
          redirect: 'follow',
        });

        if (new URL(response.url, window.location.href).origin !== window.location.origin) {
          window.location.assign(response.url);
          return;
        }
        if (response.redirected) {
          window.location.assign(response.url);
          return;
        }

        if (response.status === 422) {
          form.dataset.networkInFlight = 'false';
          restoreSubmitter(submitter);
          form.dataset.networkNativeFallback = 'true';
          form.requestSubmit();
          return;
        }

        form.dataset.networkInFlight = 'false';
        restoreSubmitter(submitter);
        showStatus(form, form.dataset.responseMessage, true);
      } catch (error) {
        form.dataset.networkInFlight = 'false';
        restoreSubmitter(submitter);
        showStatus(form, form.dataset.offlineMessage, true);
      }
    });
  });

  window.addEventListener('offline', function () {
    forms.forEach(function (form) {
      if (form.dataset.networkInFlight !== 'true') {
        showStatus(form, form.dataset.offlineMessage, true);
      }
    });
  });

  window.addEventListener('online', function () {
    forms.forEach(function (form) {
      if (form.dataset.networkInFlight !== 'true' && form.querySelector('[data-network-status]')) {
        showStatus(form, form.dataset.onlineMessage, true);
      }
    });
  });

  if (!navigator.onLine) {
    forms.forEach(function (form) {
      showStatus(form, form.dataset.offlineMessage, true);
    });
  }
})();
