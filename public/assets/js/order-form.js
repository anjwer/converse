(() => {
  const lines = document.querySelector("[data-order-lines]");
  const template = document.querySelector("#order-line-template");
  const addButton = document.querySelector("[data-add-order-line]");

  if (!lines || !template || !addButton) return;

  let nextIndex = Number(lines.dataset.nextIndex) || 0;

  addButton.addEventListener("click", () => {
    const rowTemplate = document.createElement("template");
    rowTemplate.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
    lines.append(rowTemplate.content.cloneNode(true));
  });

  lines.addEventListener("click", (event) => {
    const removeButton = event.target.closest("[data-remove-order-line]");
    if (!removeButton) return;

    const row = removeButton.closest("[data-order-line]");
    const rows = lines.querySelectorAll("[data-order-line]");
    if (rows.length === 1) {
      row.querySelector("select").value = "";
      row.querySelector('input[type="number"]').value = "1";
      return;
    }

    row.remove();
  });
})();
