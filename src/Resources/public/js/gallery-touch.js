(() => {
  const mobile = window.matchMedia("(max-width: 767.98px), (hover: none)");
  let expanded;

  function closePreview(restoreFocus) {
    if (!expanded) return;

    const { panel, content, source, link } = expanded;
    source.append(...content.childNodes);
    panel.remove();
    link.setAttribute("aria-expanded", "false");
    link.removeAttribute("aria-controls");
    expanded = null;

    if (restoreFocus) link.focus();
  }

  mobile.addEventListener("change", () => {
    closePreview(false);
    document.querySelectorAll(".besslich-gallery .gallery-product").forEach((link) => {
      if (mobile.matches) link.setAttribute("aria-expanded", "false");
      else link.removeAttribute("aria-expanded");
    });
  });

  if (mobile.matches) {
    document.querySelectorAll(".besslich-gallery .gallery-product").forEach((link) => {
      link.setAttribute("aria-expanded", "false");
    });
  }

  document.addEventListener("click", (event) => {
    const link = event.target.closest(".besslich-gallery .gallery-product");
    if (!mobile.matches || !link || event.defaultPrevented ||
        event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    const item = link.parentElement;
    const source = link.nextElementSibling;
    if (!source?.matches(".article-detail")) return;

    event.preventDefault();
    const alreadyOpen = expanded?.link === link;
    closePreview(false);
    if (alreadyOpen) return;

    const grid = item.parentElement;
    const items = [...grid.children];
    const index = items.indexOf(item);
    const columns = getComputedStyle(grid).gridTemplateColumns.split(" ").length;
    const lastInRow = Math.min(items.length, Math.ceil((index + 1) / columns) * columns) - 1;

    const panel = document.createElement("section");
    panel.id = "besslich-gallery-preview";
    panel.className = "besslich-inline-preview";
    panel.setAttribute("aria-label", link.querySelector("img").alt);

    const content = document.createElement("div");
    content.className = "besslich-preview-content";
    content.append(...source.childNodes);
    panel.append(content);

    const actions = document.createElement("div");
    actions.className = "besslich-preview-actions";

    if (link.hasAttribute("data-detail-page")) {
      const detailLink = document.createElement("a");
      detailLink.className = "besslich-preview-action";
      detailLink.href = link.href;
      const label = document.createElement("span");
      label.append("Detail", document.createElement("br"), "Anfrage");
      detailLink.append(label);
      actions.append(detailLink);
    }

    const close = document.createElement("button");
    close.className = "besslich-preview-action";
    close.type = "button";
    close.textContent = "Schließen";
    close.addEventListener("click", () => closePreview(true));
    actions.append(close);
    panel.append(actions);

    items[lastInRow].after(panel);
    link.setAttribute("aria-expanded", "true");
    link.setAttribute("aria-controls", panel.id);
    expanded = { panel, content, source, link };
    panel.scrollIntoView({ block: "nearest" });
  });
})();
