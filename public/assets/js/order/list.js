(() => {
  const form = document.querySelector("#order-filters");
  const search = document.querySelector("#order-search");
  if (!form || !search) return;

  let typingTimer;

  search.addEventListener("input", () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => form.requestSubmit(), 500);
  });

  form.addEventListener("submit", () => clearTimeout(typingTimer));

  form.querySelectorAll('input[type="date"], select').forEach((filter) => {
    filter.addEventListener("change", () => form.requestSubmit());
  });
})();
