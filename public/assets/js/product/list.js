(() => {
  const catalog = document.querySelector("#product-catalog");
  const form = document.querySelector("#product-filters");
  if (!catalog || !form) return;

  const grid = document.querySelector("#product-grid");
  const count = document.querySelector("#product-count");
  const emptyMessage = document.querySelector("#catalog-empty");
  const status = document.querySelector("#catalog-status");
  const sortSelect = document.querySelector("#sort");
  const currency = new Intl.NumberFormat("en-US", { style: "currency", currency: "EUR" });
  const typeLabels = JSON.parse(catalog.dataset.topTypeLabels);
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
    link.href = `/products/${encodeURIComponent(product.id)}`;
    link.className = "product-card";

    const media = document.createElement("div");
    media.className = "product-card__media";
    if (product.top_type === "low") {
      const tag = document.createElement("span");
      tag.className = "tag";
      tag.textContent = typeLabels[product.top_type] || product.top_type;
      media.append(tag);
    }

    if (product.image_url && product.image_url.startsWith("/") && !product.image_url.startsWith("//")) {
      const image = document.createElement("img");
      image.src = product.image_url;
      image.alt = product.model_name;
      image.style.cssText = "width:100%;height:100%;object-fit:cover";
      image.addEventListener("error", () => image.replaceWith(shoePlaceholder()), { once: true });
      media.append(image);
    } else {
      media.append(shoePlaceholder());
    }

    const name = document.createElement("h2");
    name.className = "product-card__name";
    name.textContent = product.model_name;

    const details = document.createElement("p");
    details.className = "product-card__meta";
    details.textContent = [
      product.category,
      product.color,
      `Size ${product.size}`,
    ].filter(Boolean).join(" · ");

    const stockCount = Number(product.stock ?? 0);
    const stockWrap = document.createElement("p");
    const stockBadge = document.createElement("span");
    stockBadge.className = `stock-badge ${stockCount > 0 ? "stock-badge--in" : "stock-badge--out"}`;
    stockBadge.textContent = stockCount > 0 ? `In stock (${stockCount})` : "Not available";
    stockWrap.append(stockBadge);

    const price = document.createElement("p");
    price.className = "price";
    price.textContent = currency.format(Number(product.price));

    link.append(media, name, details, stockWrap, price);
    return link;
  }

  async function loadCatalog() {
    currentRequest?.abort();
    const request = new AbortController();
    currentRequest = request;

    const params = new URLSearchParams(new FormData(form));
    catalog.setAttribute("aria-busy", "true");
    status.hidden = false;
    status.textContent = "Loading products...";

    try {
      const response = await fetch(`${catalog.dataset.catalogUrl}?${params}`, {
        headers: { Accept: "application/json" },
        signal: request.signal,
      });
      if (!response.ok) throw new Error(`Catalog request failed (${response.status}).`);

      const products = await response.json();
      grid.replaceChildren(...products.map(productCard));
      count.textContent = `${products.length} product${products.length === 1 ? "" : "s"}`;
      emptyMessage.hidden = products.length > 0;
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
    loadCatalog();
  });

  // Le tri s'applique immédiatement
  sortSelect.addEventListener("change", () => loadCatalog());
})();