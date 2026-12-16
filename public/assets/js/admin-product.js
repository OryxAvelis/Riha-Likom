(() => {
  const rows = document.querySelector("[data-variant-rows]");
  const template = document.querySelector("#variant-template");
  if (!rows || !template) return;

  let nextIndex = Number(rows.dataset.nextIndex || rows.children.length);
  document.querySelector("[data-add-variant]")?.addEventListener("click", () => {
    const markup = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
    rows.insertAdjacentHTML("beforeend", markup);
  });

  rows.addEventListener("click", (event) => {
    const button = event.target.closest("[data-remove-variant]");
    if (!button) return;
    if (rows.querySelectorAll("[data-variant-row]").length < 2) return;
    button.closest("[data-variant-row]").remove();
  });
})();
