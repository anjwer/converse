(() => {
  const lines = document.querySelector("[data-order-lines]");
  const template = document.querySelector("#order-line-template");
  const addButton = document.querySelector("[data-add-order-line]");
  const summary = document.querySelector("[data-order-summary]");

  if (!lines || !template || !addButton) return;

  const subtotalEl = summary?.querySelector("[data-order-subtotal]");
  const totalEl = summary?.querySelector("[data-order-total]");

  const formatPrice = (value) => {
    // format fr-FR : 1 234,50 €
    return new Intl.NumberFormat("fr-FR", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(value) + " €";
  };

  const readPrice = (selectEl) => {
    const opt = selectEl.selectedOptions[0];
    if (!opt || !opt.dataset.price) return 0;
    const n = parseFloat(opt.dataset.price);
    return Number.isFinite(n) ? n : 0;
  };

  const recalc = () => {
    let subtotal = 0;
    lines.querySelectorAll("[data-order-line]").forEach((row) => {
      const select = row.querySelector('select[name$="[product_id]"]');
      const qtyInput = row.querySelector('input[name$="[quantity]"]');
      if (!select) return;
      const price = readPrice(select);
      const qty = Math.max(1, parseInt(qtyInput?.value ?? "1", 10) || 1);
      subtotal += price * qty;
    });
    if (subtotalEl) subtotalEl.textContent = formatPrice(subtotal);
    if (totalEl) totalEl.textContent = formatPrice(subtotal);
  };

  let nextIndex = Number(lines.dataset.nextIndex) || 0;

  addButton.addEventListener("click", () => {
    const rowTemplate = document.createElement("template");
    rowTemplate.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
    lines.append(rowTemplate.content.cloneNode(true));
    recalc();
  });

  lines.addEventListener("click", (event) => {
    const removeButton = event.target.closest("[data-remove-order-line]");
    if (!removeButton) return;

    const row = removeButton.closest("[data-order-line]");
    const rows = lines.querySelectorAll("[data-order-line]");
    if (rows.length === 1) {
      // dernier ligne : on ne supprime pas, on vide
      row.querySelector("select").value = "";
      row.querySelector('input[type="number"]').value = "1";
    } else {
      row.remove();
    }
    recalc();
  });

  // Changement de produit ou de quantité → recalcul
  lines.addEventListener("change", (event) => {
    const target = event.target;
    if (target.matches('select[name$="[product_id]"]') || target.matches('input[name$="[quantity]"]')) {
      recalc();
    }
  });

  // Saisie directe dans le champ quantité (sans blur), on debounce un peu
  let typingTimer = null;
  lines.addEventListener("input", (event) => {
    if (!event.target.matches('input[name$="[quantity]"]')) return;
    clearTimeout(typingTimer);
    typingTimer = setTimeout(recalc, 120);
  });

  // Calcul initial (utile si le serveur a re-rendu le formulaire après une erreur)
  recalc();
})();