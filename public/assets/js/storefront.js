(() => {
  const menuToggle = document.querySelector(".menu-toggle");
  const mainNav = document.querySelector("#primary-navigation");

  if (menuToggle && mainNav) {
    const closeMenu = (restoreFocus = false) => {
      menuToggle.setAttribute("aria-expanded", "false");
      menuToggle.setAttribute("aria-label", "Ouvrir le menu");
      mainNav.classList.remove("is-open");
      if (restoreFocus) menuToggle.focus();
    };

    menuToggle.addEventListener("click", () => {
      const isOpen = menuToggle.getAttribute("aria-expanded") === "true";
      if (isOpen) {
        closeMenu();
        return;
      }
      menuToggle.setAttribute("aria-expanded", "true");
      menuToggle.setAttribute("aria-label", "Fermer le menu");
      mainNav.classList.add("is-open");
    });

    mainNav.addEventListener("click", (event) => {
      if (event.target instanceof Element && event.target.closest("a")) closeMenu();
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && menuToggle.getAttribute("aria-expanded") === "true") {
        closeMenu(true);
      }
    });

    window.addEventListener("resize", () => {
      if (window.matchMedia("(min-width: 761px)").matches) closeMenu();
    });
  }

  const search = document.querySelector(".search");
  const searchToggle = search?.querySelector(".search__toggle");
  const searchInput = search?.querySelector("input[type='search'], input[name='q']");

  if (search && searchToggle && searchInput) {
    const closeSearch = (restoreFocus = false) => {
      search.classList.remove("is-open");
      searchToggle.setAttribute("aria-expanded", "false");
      searchToggle.setAttribute("aria-label", "Ouvrir la recherche");
      searchToggle.textContent = "⌕";
      if (restoreFocus) searchToggle.focus();
    };

    searchToggle.addEventListener("click", () => {
      const isOpen = searchToggle.getAttribute("aria-expanded") === "true";
      if (isOpen) {
        closeSearch();
        return;
      }
      search.classList.add("is-open");
      searchToggle.setAttribute("aria-expanded", "true");
      searchToggle.setAttribute("aria-label", "Fermer la recherche");
      searchToggle.textContent = "×";
      searchInput.focus();
    });

    search.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && searchToggle.getAttribute("aria-expanded") === "true") {
        event.preventDefault();
        closeSearch(true);
      }
    });
  }
})();
