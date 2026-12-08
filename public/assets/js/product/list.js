(function () {
  const catalog = document.querySelector("#product-catalog");
  const form = document.querySelector("#product-filters");
  if (!catalog || !form) return;

  const grid = document.querySelector("#product-grid");
  const count = document.querySelector("#product-count");
  const pagination = document.querySelector("#product-pagination");
  const emptyMessage = document.querySelector("#catalog-empty");
  const status = document.querySelector("#catalog-status");
  const sort = document.querySelector("#product-sort");
  const clear = document.querySelector("#clear-product-filters");
  const formatter = new Intl.NumberFormat("en-US", { style: "currency", currency: "EUR" });
  let requestController;
  let searchTimer;

  function setStatus(message) {
    status.textContent = message;
    status.hidden = !message;
  }

  function shoePlaceholder() {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("class", "shoe-ph");
    svg.setAttribute("viewBox", "0 0 240 150");
    const use = document.createElementNS("http://www.w3.org/2000/svg", "use");
    use.setAttribute("href", "#shoe");
    svg.append(use);
    return svg;
  }

  function setProductImage(media, product) {
    const imageUrl = product.image_url || "";
    if (imageUrl && /^\/(?!\/)/.test(imageUrl)) {
      const image = document.createElement("img");
      image.src = imageUrl;
      image.alt = product.model_name;
      image.style.cssText = "width:100%;height:100%;object-fit:cover";
      image.addEventListener("error", () => image.replaceWith(shoePlaceholder()), { once: true });
      media.append(image);
      if (image.complete && image.naturalWidth === 0) image.replaceWith(shoePlaceholder());
      return;
    }

    media.append(shoePlaceholder());
  }

  function productCard(product) {
    const link = document.createElement("a");
    link.href = `/products/model/${encodeURIComponent(product.model_id)}`;
    link.className = "product-card";

    const media = document.createElement("div");
    media.className = "product-card__media";
    if (product.top_type === "low") {
      const tag = document.createElement("span");
      tag.className = "tag";
      tag.textContent = "Low-top";
      media.append(tag);
    }
    setProductImage(media, product);

    const title = document.createElement("h3");
    title.className = "product-card__name";
    title.textContent = product.model_name;

    const metadata = document.createElement("p");
    metadata.className = "product-card__meta";
    const typeLabels = { low: "Low-top", mid: "Mid-top", high: "High-top" };
    metadata.textContent = [
      product.category,
      typeLabels[product.top_type] || product.top_type,
      (product.colors || "").replace(/,\s*/g, ", "),
    ].filter(Boolean).join(" · ");

    const price = document.createElement("div");
    price.className = "price";
    price.textContent = `From ${formatter.format(Number(product.min_price))}`;

    link.append(media, title, metadata, price);
    return link;
  }

  function renderPagination(page, pages, params) {
    pagination.replaceChildren();
    pagination.hidden = pages <= 1;
    const start = Math.max(1, page - 2);
    const end = Math.min(pages, page + 2);

    for (let number = start; number <= end; number++) {
      const pageLink = document.createElement("a");
      const pageParams = new URLSearchParams(params);
      pageParams.set("page", String(number));
      pageLink.href = `/products?${pageParams.toString()}`;
      pageLink.dataset.page = String(number);
      pageLink.textContent = String(number);
      if (number === page) {
        pageLink.className = "active";
        pageLink.setAttribute("aria-current", "page");
      }
      pagination.append(pageLink);
    }
  }

  async function loadCatalog(page = 1, updateUrl = true) {
    if (requestController) requestController.abort();
    const controller = new AbortController();
    requestController = controller;
    const params = new URLSearchParams(new FormData(form));
    params.set("page", String(page));
    catalog.setAttribute("aria-busy", "true");
    setStatus("Loading products...");

    try {
      const response = await fetch(`${catalog.dataset.catalogUrl}?${params.toString()}`, {
        headers: { Accept: "application/json" },
        signal: controller.signal,
      });
      if (!response.ok) throw new Error(`Catalog request failed (${response.status}).`);

      const result = await response.json();
      grid.replaceChildren(...result.items.map(productCard));
      count.textContent = `${result.total} product${result.total === 1 ? "" : "s"}`;
      emptyMessage.hidden = result.items.length > 0;
      renderPagination(result.page, result.pages, params);
      setStatus("");

      if (updateUrl) {
        const query = params.toString();
        history.replaceState(null, "", query ? `/products?${query}` : "/products");
      }
    } catch (error) {
      if (error.name !== "AbortError") {
        setStatus("Products could not be loaded. Please try again.");
        console.error(error);
      }
    } finally {
      if (requestController === controller) catalog.removeAttribute("aria-busy");
    }
  }

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    loadCatalog(1);
  });

  form.addEventListener("change", (event) => {
    if (event.target.name !== "search") loadCatalog(1);
  });

  form.elements.search.addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => loadCatalog(1), 250);
  });

  sort.addEventListener("change", () => loadCatalog(1));

  pagination.addEventListener("click", (event) => {
    const link = event.target.closest("a[data-page]");
    if (!link) return;
    event.preventDefault();
    loadCatalog(Number(link.dataset.page));
  });

  clear.addEventListener("click", (event) => {
    event.preventDefault();
    form.reset();
    loadCatalog(1);
  });

  window.addEventListener("popstate", () => {
    const params = new URLSearchParams(window.location.search);
    for (const control of form.elements) {
      if (!control.name) continue;
      const values = params.getAll(control.name);
      if (control.type === "checkbox" || control.type === "radio") {
        control.checked = values.includes(control.value);
      } else if (control.tagName === "SELECT") {
        control.value = values[0] || "name-asc";
      } else if (control.name === "search") {
        control.value = params.get("search") || "";
      }
    }
    loadCatalog(Number(params.get("page")) || 1, false);
  });

  loadCatalog(Number(new URLSearchParams(window.location.search).get("page")) || 1, false);
})();
