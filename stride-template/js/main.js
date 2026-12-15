// Konversa — JS minimal (menu mobile, sélection taille/couleur, panier simple)
(function () {
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  /* --- Menu mobile --- */
  const toggle = $(".menu-toggle");
  const nav = $(".nav");
  if (toggle && nav) toggle.addEventListener("click", () => nav.classList.toggle("open"));

  /* --- Filtres (mobile) --- */
  const filterBtn = $("#toggle-filters");
  const filters = $(".filters");
  if (filterBtn && filters) filterBtn.addEventListener("click", () => filters.classList.toggle("open"));

  /* --- Sélection exclusive (taille, couleur) --- */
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

  /* --- Galerie fiche produit --- */
  const thumbs = $$(".gallery__thumbs button");
  const main = $(".gallery__main");
  thumbs.forEach((t) =>
    t.addEventListener("click", () => {
      thumbs.forEach((x) => x.classList.remove("active"));
      t.classList.add("active");
      if (main && t.dataset.bg) main.style.background = t.dataset.bg;
    })
  );

  /* --- Favoris --- */
  $$(".fav").forEach((b) =>
    b.addEventListener("click", (e) => {
      e.preventDefault();
      b.textContent = b.textContent.trim() === "♡" ? "♥" : "♡";
    })
  );

  /* --- Panier (compteur en localStorage) --- */
  const KEY = "Konversa_cart_count";
  const badge = $("#cart-count");
  const get = () => parseInt(localStorage.getItem(KEY) || "0", 10);
  const render = () => { if (badge) badge.textContent = get(); };
  render();

  const add = $("#add-to-cart");
  if (add) {
    add.addEventListener("click", () => {
      const size = $(".size-options .selected");
      if (!size) { alert("Choisissez une taille."); return; }
      localStorage.setItem(KEY, get() + 1);
      render();
      add.textContent = "Ajouté ✓";
      setTimeout(() => (add.textContent = "Ajouter au panier"), 1500);
    });
  }

  /* --- Quantités dans le panier --- */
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
    const fmt = (n) => n.toFixed(2).replace(".", ",") + " €";
    const subEl = $("#subtotal"), totEl = $("#total");
    if (subEl) subEl.textContent = fmt(sub);
    if (totEl) totEl.textContent = fmt(sub);
  }
  updateTotal();
})();

// --- Formulaires connexion / inscription : validation minimale ---
(function () {
  document.querySelectorAll(".pw__toggle").forEach((b) =>
    b.addEventListener("click", () => {
      const i = b.parentElement.querySelector("input");
      const show = i.type === "password";
      i.type = show ? "text" : "password";
      b.textContent = show ? "Masquer" : "Afficher";
    })
  );

  document.querySelectorAll("#login-form, #signup-form").forEach((form) => {
    form.addEventListener("submit", (e) => {
      e.preventDefault();
      let ok = true;
      form.querySelectorAll(".field").forEach((f) => {
        const input = f.querySelector("input");
        let valid = input.checkValidity();
        if (input.id === "password2") valid = valid && input.value === form.querySelector("#password").value;
        f.classList.toggle("invalid", !valid);
        if (!valid) ok = false;
      });
      const terms = form.querySelector('.check input[required]');
      if (terms && !terms.checked) { ok = false; alert("Veuillez accepter les conditions."); }
      if (ok) {
        // TODO : envoyer les données à votre serveur (fetch / form POST)
        alert("Formulaire valide — branchez ici votre backend.");
      }
    });
  });
})();
