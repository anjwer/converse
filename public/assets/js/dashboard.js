(() => {
  const dashboard = document.querySelector("#dashboard");
  const form = document.querySelector("#dashboard-filters");
  const canvas = document.querySelector("#revenue-chart");
  if (!dashboard || !form || !canvas) return;

  const initialStats = JSON.parse(dashboard.dataset.initialStats);
  const status = document.querySelector("#dashboard-status");
  const currency = new Intl.NumberFormat("en-US", { style: "currency", currency: "EUR" });
  const number = new Intl.NumberFormat("en-US");
  const fromInput = form.elements.from;
  const toInput = form.elements.to;
  const periodInput = form.elements.period;
  const statusInput = form.elements.status;
  const statusLabels = { draft: "Draft", validated: "Validated", cancelled: "Cancelled" };
  let request;

  function chartData(rows, from, to) {
    const revenueByDate = new Map(rows.map((row) => [row.date, Number(row.revenue)]));
    const labels = [];
    const values = [];
    const current = new Date(`${from}T12:00:00`);
    const end = new Date(`${to}T12:00:00`);

    while (current <= end) {
      const date = [
        current.getFullYear(),
        String(current.getMonth() + 1).padStart(2, "0"),
        String(current.getDate()).padStart(2, "0"),
      ].join("-");
      labels.push(current.toLocaleDateString("en-US", { month: "short", day: "numeric" }));
      values.push(revenueByDate.get(date) || 0);
      current.setDate(current.getDate() + 1);
    }

    return { labels, values };
  }

  const initialChart = chartData(initialStats.chart, fromInput.value, toInput.value);
  const revenueChart = new Chart(canvas, {
    type: "line",
    data: {
      labels: initialChart.labels,
      datasets: [{
        label: "Revenue",
        data: initialChart.values,
        borderColor: "#e63b2e",
        backgroundColor: "rgba(230, 59, 46, 0.12)",
        fill: true,
        tension: 0.25,
      }],
    },
    options: {
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: (context) => currency.format(context.parsed.y) } },
      },
      scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, ticks: { callback: (value) => currency.format(value) } },
      },
    },
  });

  function updateDashboard(stats, from, to) {
    document.querySelector("#dashboard-orders").textContent = number.format(stats.summary.orders);
    document.querySelector("#dashboard-revenue").textContent = currency.format(stats.summary.revenue);
    document.querySelector("#dashboard-units").textContent = number.format(stats.summary.units);
    document.querySelector("#dashboard-average").textContent = currency.format(stats.summary.average_order);
    const statusKey = stats.summary.status || "draft";
    document.querySelector("#dashboard-status-kpi-label").textContent = `${statusLabels[statusKey] || statusKey} orders`;
    document.querySelector("#dashboard-status-kpi-count").textContent = number.format(stats.summary.status_orders ?? 0);

    const values = chartData(stats.chart, from, to);
    revenueChart.data.labels = values.labels;
    revenueChart.data.datasets[0].data = values.values;
    revenueChart.update();

    const sellers = document.querySelector("#best-sellers");
    sellers.replaceChildren();
    if (stats.best_sellers.length === 0) {
      const empty = document.createElement("li");
      empty.className = "dashboard-empty";
      empty.textContent = "No sales in this period.";
      sellers.append(empty);
      return;
    }

    for (const seller of stats.best_sellers) {
      const item = document.createElement("li");
      const model = document.createElement("span");
      const quantity = document.createElement("strong");
      model.textContent = seller.model;
      quantity.textContent = `${number.format(seller.quantity)} sold`;
      item.append(model, quantity);
      sellers.append(item);
    }
  }

  function setPeriod() {
    const days = Number(periodInput.value);
    if (!days) return;

    const to = new Date(`${dashboard.dataset.today}T12:00:00`);
    const from = new Date(to);
    from.setDate(from.getDate() - days + 1);
    const formatDate = (date) => [
      date.getFullYear(),
      String(date.getMonth() + 1).padStart(2, "0"),
      String(date.getDate()).padStart(2, "0"),
    ].join("-");
    toInput.value = formatDate(to);
    fromInput.value = formatDate(from);
  }

  periodInput.addEventListener("change", setPeriod);
  fromInput.addEventListener("change", () => { periodInput.value = "custom"; });
  toInput.addEventListener("change", () => { periodInput.value = "custom"; });
  statusInput?.addEventListener("change", () => { form.requestSubmit(); });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!fromInput.value || !toInput.value || fromInput.value > toInput.value) {
      status.textContent = "Choose a valid date range.";
      status.hidden = false;
      return;
    }

    request?.abort();
    const currentRequest = new AbortController();
    request = currentRequest;
    dashboard.setAttribute("aria-busy", "true");
    status.hidden = true;

    try {
      const params = new URLSearchParams({
        from: fromInput.value,
        to: toInput.value,
        status: statusInput?.value || "draft",
      });
      const response = await fetch(`${dashboard.dataset.statsUrl}?${params}`, {
        headers: { Accept: "application/json" },
        signal: currentRequest.signal,
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.error || "Dashboard data could not be loaded.");

      updateDashboard(result, fromInput.value, toInput.value);
      history.replaceState(null, "", `/dashboard?${params}`);
    } catch (error) {
      if (error.name !== "AbortError") {
        status.textContent = error.message || "Dashboard data could not be loaded.";
        status.hidden = false;
        console.error(error);
      }
    } finally {
      if (request === currentRequest) dashboard.removeAttribute("aria-busy");
    }
  });
})();
