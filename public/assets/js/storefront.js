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

  const hero = document.querySelector("[data-hero]");
  const heroTrack = hero?.querySelector("[data-hero-track]");
  const heroSlides = hero ? Array.from(hero.querySelectorAll("[data-hero-slide]")) : [];
  const heroControls = hero?.querySelector("[data-hero-controls]");

  if (hero && heroTrack && heroSlides.length > 1 && heroControls) {
    const indicators = Array.from(hero.querySelectorAll("[data-hero-indicator]"));
    const previousButton = hero.querySelector("[data-hero-previous]");
    const nextButton = hero.querySelector("[data-hero-next]");
    const toggleButton = hero.querySelector("[data-hero-toggle]");
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let activeSlide = 0;
    let paused = reducedMotion.matches;
    let timer = null;

    const showSlide = (nextIndex) => {
      activeSlide = (nextIndex + heroSlides.length) % heroSlides.length;
      heroTrack.style.transform = `translate3d(-${activeSlide * 100}%, 0, 0)`;
      heroSlides.forEach((slide, index) => {
        const isActive = index === activeSlide;
        slide.setAttribute("aria-hidden", String(!isActive));
        slide.toggleAttribute("inert", !isActive);
        const heading = slide.querySelector("h1");
        slide.setAttribute("aria-label", `${index + 1} sur ${heroSlides.length}${heading ? ` : ${heading.textContent.trim()}` : ""}`);
      });
      indicators.forEach((indicator, index) => {
        if (index === activeSlide) indicator.setAttribute("aria-current", "true");
        else indicator.removeAttribute("aria-current");
      });
    };

    const syncTimer = () => {
      if (timer !== null) window.clearInterval(timer);
      timer = null;
      if (!paused && !document.hidden) {
        timer = window.setInterval(() => showSlide(activeSlide + 1), 8000);
      }
    };

    const setPaused = (shouldPause) => {
      paused = shouldPause;
      toggleButton.textContent = paused ? "Lire" : "Pause";
      toggleButton.setAttribute("aria-pressed", String(paused));
      toggleButton.setAttribute("aria-label", paused ? "Reprendre le carrousel" : "Mettre en pause le carrousel");
      syncTimer();
    };

    heroControls.hidden = false;
    previousButton?.addEventListener("click", () => showSlide(activeSlide - 1));
    nextButton?.addEventListener("click", () => showSlide(activeSlide + 1));
    indicators.forEach((indicator) => {
      indicator.addEventListener("click", () => showSlide(Number(indicator.dataset.heroIndicator)));
    });
    toggleButton?.addEventListener("click", () => setPaused(!paused));
    document.addEventListener("visibilitychange", syncTimer);
    setPaused(paused);
  }
})();
