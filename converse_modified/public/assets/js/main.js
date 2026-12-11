// Konversa — mobile menu, size/color selection, and a simple cart counter
(function () {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  function shoePlaceholder() {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("class", "shoe-ph");
    svg.setAttribute("viewBox", "0 0 240 150");
    const use = document.createElementNS("http://www.w3.org/2000/svg", "use");
    use.setAttribute("href", "#shoe");
    svg.append(use);
    return svg;
  }

  $$(".product-card__media img, .gallery img").forEach((image) => {
    const showPlaceholder = () => image.replaceWith(shoePlaceholder());
    image.addEventListener("error", showPlaceholder, { once: true });
    if (image.complete && image.naturalWidth === 0) showPlaceholder();
  });

  /* --- Menu mobile --- */
  const toggle = $(".menu-toggle");
  const nav = $(".nav");
  if (toggle && nav) toggle.addEventListener("click", () => nav.classList.toggle("open"));

  /* --- Mobile filters --- */
  const filterBtn = $("#toggle-filters");
  const filters = $(".filters");
  if (filterBtn && filters) filterBtn.addEventListener("click", () => filters.classList.toggle("open"));

  /* --- Exclusive selection (size, color) --- */
  function selectable(container, itemSel) {
    $$(container).forEach((group) => {
      group.addEventListener("click", (e) => {
        const btn = e.target.closest(itemSel);
        if (!btn) return;
        $$(itemSel, group).forEach((b) => b.classList.remove("selected"));
        btn.classList.add("selected");
        const label = group.previousElementSibling && $("[data-selected]", group.previousElementSibling);
        if (label) label.textContent = btn.dataset.label || btn.textContent.trim();
      });
    });
  }
  selectable(".size-options", "button");
  selectable(".size-grid", "button");
  selectable(".color-options", "button");

  /* --- Product gallery --- */
  const thumbs = $$(".gallery__thumbs button");
  const main = $(".gallery__main");
  thumbs.forEach((t) =>
    t.addEventListener("click", () => {
      thumbs.forEach((x) => x.classList.remove("active"));
      t.classList.add("active");
      if (main && t.dataset.bg) main.style.background = t.dataset.bg;
    })
  );

  /* --- Favorites --- */
  $$(".fav").forEach((b) =>
    b.addEventListener("click", (e) => {
      e.preventDefault();
      b.textContent = b.textContent.trim() === "♡" ? "♥" : "♡";
    })
  );

  /* --- Cart counter (localStorage) --- */
  const KEY = "Konversa_cart_count";
  const badge = $("#cart-count");
  const get = () => parseInt(localStorage.getItem(KEY) || "0", 10);
  const render = () => { if (badge) badge.textContent = get(); };
  render();

  const add = $("#add-to-cart");
  if (add) {
    add.addEventListener("click", () => {
      const size = $(".size-options .selected");
      if (!size) { alert("Choose a size."); return; }
      localStorage.setItem(KEY, get() + 1);
      render();
      add.textContent = "Added ✓";
      setTimeout(() => (add.textContent = "Add to cart"), 1500);
    });
  }

  const newsletter = $("#newsletter-form");
  if (newsletter) {
    newsletter.addEventListener("submit", (event) => {
      event.preventDefault();
      newsletter.innerHTML = "<strong>Thank you!</strong>";
    });
  }

  /* --- Cart quantities --- */
  $$(".cart-item").forEach((item) => {
    const out = $(".qty span", item);
    item.addEventListener("click", (e) => {
      const b = e.target.closest("button");
      if (!b) return;
      if (b.dataset.act === "plus") out.textContent = +out.textContent + 1;
      if (b.dataset.act === "minus") out.textContent = Math.max(1, +out.textContent - 1);
      if (b.classList.contains("remove")) item.remove();
      updateTotal();
    });
  });

  function updateTotal() {
    const sub = $$(".cart-item").reduce(
      (s, i) => s + parseFloat(i.dataset.price) * +$(".qty span", i).textContent, 0);
    const fmt = (n) => new Intl.NumberFormat("en-US", { style: "currency", currency: "EUR" }).format(n);
    const subEl = $("#subtotal"), totEl = $("#total");
    if (subEl) subEl.textContent = fmt(sub);
    if (totEl) totEl.textContent = fmt(sub);
  }
  updateTotal();
})();
