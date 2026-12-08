(() => {
  const catalog = document.querySelector("#product-catalog");
  const form = document.querySelector("#product-filters");
  if (!catalog || !form) return;

  const grid = document.querySelector("#product-grid");
  const count = document.querySelector("#product-count");
  const pagination = document.querySelector("#product-pagination");
  const emptyMessage = document.querySelector("#catalog-empty");
  const status = document.querySelector("#catalog-status");
  const currency = new Intl.NumberFormat("en-US", { style: "currency", currency: "EUR" });
  let currentRequest;

  function shoePlaceholder() {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("class", "shoe-ph");
    svg.setAttribute("viewBox", "0 0 240 150");
    const use = document.createElementNS("http://www.w3.org/2000/svg", "use");
    use.setAttribute("href", "#shoe");
    svg.append(use);
    return svg;
  }

  function productCard(product) {
    const link = document.createElement("a");
    link.href = `/products/model/${encodeURIComponent(product.id_model)}`;
    link.className = "product-card";

    const media = document.createElement("div");
    media.className = "product-card__media";
    if (product.top_type === "low") {
      const tag = document.createElement("span");
      tag.className = "tag";
      tag.textContent = "Low-top";
      media.append(tag);
    }

    if (product.image_url && product.image_url.startsWith("/") && !product.image_url.startsWith("//")) {
      const image = document.createElement("img");
      image.src = product.image_url;
      image.alt = product.modele;
      image.style.cssText = "width:100%;height:100%;object-fit:cover";
      image.addEventListener("error", () => image.replaceWith(shoePlaceholder()), { once: true });
      media.append(image);
    } else {
      media.append(shoePlaceholder());
    }

    const typeLabels = { low: "Low-top", mid: "Mid-top", high: "High-top" };
    const name = document.createElement("h2");
    name.className = "product-card__name";
    name.textContent = product.modele;

    const details = document.createElement("p");
    details.className = "product-card__meta";
    details.textContent = [
      product.categorie,
      typeLabels[product.top_type] || product.top_type,
      product.couleurs,
    ].filter(Boolean).join(" · ");

    const price = document.createElement("p");
    price.className = "price";
    price.textContent = `From ${currency.format(Number(product.prix_min))}`;
    link.append(media, name, details, price);
    return link;
  }

  function renderPagination(page, pages, params) {
    pagination.replaceChildren();
    pagination.hidden = pages <= 1;

    const first = Math.max(1, page - 2);
    const last = Math.min(pages, page + 2);
    for (let number = first; number <= last; number++) {
      const link = document.createElement("a");
      const linkParams = new URLSearchParams(params);
      linkParams.set("page", String(number));
      link.href = `/products?${linkParams}`;
      link.dataset.page = String(number);
      link.textContent = String(number);
      if (number === page) {
        link.className = "active";
        link.setAttribute("aria-current", "page");
      }
      pagination.append(link);
    }
  }

  async function loadCatalog(page) {
    currentRequest?.abort();
    const request = new AbortController();
    currentRequest = request;
    const params = new URLSearchParams(new FormData(form));
    params.set("page", String(page));
    catalog.setAttribute("aria-busy", "true");
    status.hidden = false;
    status.textContent = "Loading products...";

    try {
      const response = await fetch(`${catalog.dataset.catalogUrl}?${params}`, {
        headers: { Accept: "application/json" },
        signal: request.signal,
      });
      if (!response.ok) throw new Error(`Catalog request failed (${response.status}).`);

      const result = await response.json();
      grid.replaceChildren(...result.items.map(productCard));
      count.textContent = `${result.total} product${result.total === 1 ? "" : "s"}`;
      emptyMessage.hidden = result.items.length > 0;
      renderPagination(result.page, result.pages, params);
      status.hidden = true;
      history.replaceState(null, "", `/products?${params}`);
    } catch (error) {
      if (error.name !== "AbortError") {
        status.textContent = "Products could not be loaded. Please try again.";
        console.error(error);
      }
    } finally {
      if (currentRequest === request) catalog.removeAttribute("aria-busy");
    }
  }

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    loadCatalog(1);
  });

  pagination.addEventListener("click", (event) => {
    const link = event.target.closest("a[data-page]");
    if (!link) return;
    event.preventDefault();
    loadCatalog(Number(link.dataset.page));
  });
})();
