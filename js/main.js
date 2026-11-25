(() => {
  const nav = document.querySelector(".nav");
  const burger = document.querySelector(".burger");
  const panel = document.querySelector(".nav-panel");
  const drawer = document.querySelector(".drawer");
  const list = document.querySelector(".drawer-list");
  const empty = document.querySelector(".drawer-empty");
  const preview = document.querySelector(".drawer-preview");
  const counts = document.querySelectorAll("[data-count]");
  const KEY = "amysh-panier";

  const read = () => {
    try { return JSON.parse(localStorage.getItem(KEY)) || []; }
    catch { return []; }
  };
  const write = (items) => localStorage.setItem(KEY, JSON.stringify(items));

  const paint = () => {
    const items = read();
    counts.forEach((node) => { node.textContent = `(${items.length})`; });
    list.innerHTML = "";
    items.forEach((name, index) => {
      const li = document.createElement("li");
      const span = document.createElement("span");
      span.textContent = name;
      const button = document.createElement("button");
      button.type = "button";
      button.textContent = "Retirer";
      button.addEventListener("click", () => {
        const next = read();
        next.splice(index, 1);
        write(next);
        preview.classList.add("hidden");
        paint();
      });
      li.append(span, button);
      list.append(li);
    });
    empty.hidden = items.length > 0;
  };

  const openDrawer = () => {
    drawer.hidden = false;
    paint();
  };
  const closeDrawer = () => { drawer.hidden = true; };

  document.querySelectorAll(".bag-btn").forEach((button) => {
    button.addEventListener("click", () => {
      document.body.classList.remove("nav-open");
      burger.setAttribute("aria-expanded", "false");
      openDrawer();
    });
  });
  drawer.querySelector("[data-close]").addEventListener("click", closeDrawer);
  drawer.addEventListener("click", (event) => {
    if (event.target === drawer) closeDrawer();
  });

  document.querySelectorAll("[data-add]").forEach((button) => {
    button.addEventListener("click", () => {
      const items = read();
      items.push(button.dataset.add);
      write(items);
      preview.classList.add("hidden");
      openDrawer();
    });
  });

  document.querySelector("[data-prepare]").addEventListener("click", async () => {
    const items = read();
    if (!items.length) return;
    const text = ["Bonjour,", "", "Je souhaite :", ...items.map((name) => `– ${name}`), "", "Merci de me confirmer le prix et les modalités."].join("\n");
    preview.textContent = text;
    preview.classList.remove("hidden");
    try { await navigator.clipboard.writeText(text); }
    catch { /* le texte reste visible */ }
  });

  const closeMenu = () => {
    document.body.classList.remove("nav-open");
    burger.setAttribute("aria-expanded", "false");
  };

  burger.addEventListener("click", () => {
    setChrome();
    const open = document.body.classList.toggle("nav-open");
    burger.setAttribute("aria-expanded", open ? "true" : "false");
  });
  panel.querySelectorAll("a").forEach((link) => link.addEventListener("click", closeMenu));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      closeMenu();
      closeDrawer();
    }
  });

  const setChrome = () => {
    const bottom = Math.ceil(nav.getBoundingClientRect().bottom);
    document.documentElement.style.setProperty("--chrome", `${Math.max(bottom, nav.offsetHeight)}px`);
  };
  const onScroll = () => nav.classList.toggle("scrolled", window.scrollY > 8);
  setChrome();
  onScroll();
  window.addEventListener("resize", setChrome);
  window.addEventListener("scroll", onScroll, { passive: true });

  const form = document.querySelector("#wait-form");
  const error = document.querySelector(".form-error");
  const success = document.querySelector(".form-success");
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const email = form.email.value.trim();
    if (!email.includes("@")) {
      error.textContent = "Indique un e-mail valide.";
      return;
    }
    error.textContent = "";
    success.querySelector("pre").textContent = `Liste d’attente patchs yeux\nE-mail : ${email}`;
    form.classList.add("hidden");
    success.classList.remove("hidden");
  });
  success.querySelector("[data-copy]").addEventListener("click", async () => {
    const button = success.querySelector("[data-copy]");
    try {
      await navigator.clipboard.writeText(success.querySelector("pre").textContent);
      button.textContent = "Copié";
    } catch {
      button.textContent = "Sélectionne le texte";
    }
  });

  paint();
})();
