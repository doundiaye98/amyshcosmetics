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
  const CONSENT = "amysh-confidentialite";
  const consent = () => {
    try { return localStorage.getItem(CONSENT); }
    catch { return null; }
  };
  let memory = null;

  const read = () => {
    if (consent() !== "accepte") return memory || [];
    try { return JSON.parse(localStorage.getItem(KEY)) || []; }
    catch { return []; }
  };
  const write = (items) => {
    if (consent() === "accepte") {
      try { localStorage.setItem(KEY, JSON.stringify(items)); } catch { /* lecture seule */ }
      memory = null;
      return;
    }
    memory = items;
  };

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

  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-add]");
    if (!button) return;
    const items = read();
    items.push(button.dataset.add);
    write(items);
    preview.classList.add("hidden");
    openDrawer();
  });

  document.querySelectorAll("[data-buy]").forEach((button) => {
    button.addEventListener("click", () => {
      const checkout = new URL("public/checkout.php", window.location.href);
      checkout.searchParams.set("buy", button.dataset.buy);
      window.location.href = checkout.toString();
    });
  });

  document.querySelector("[data-prepare]").addEventListener("click", async () => {
    const items = read();
    if (!items.length) return;
    try { sessionStorage.setItem("amysh-panier-commande", JSON.stringify(items)); }
    catch { alert("Impossible de transférer le panier. Autorise le stockage temporaire dans ton navigateur pour continuer."); return; }
    window.location.href = new URL("public/checkout.php", window.location.href).href;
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
  const heroVideo = document.querySelector(".hero-video");
  if (heroVideo && window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    heroVideo.removeAttribute("autoplay");
    heroVideo.pause();
  }

  const onScroll = () => {
    if (document.body.classList.contains("subpage")) return;
    const hero = document.querySelector(".hero");
    const limit = hero ? Math.max(80, hero.offsetHeight - 90) : 80;
    nav.classList.toggle("scrolled", window.scrollY > limit);
  };
  setChrome();
  onScroll();
  window.addEventListener("resize", setChrome);
  window.addEventListener("scroll", onScroll, { passive: true });

  const bindCopy = (success) => {
    success.querySelector("[data-copy]").addEventListener("click", async () => {
      const button = success.querySelector("[data-copy]");
      try {
        await navigator.clipboard.writeText(success.querySelector("pre").textContent);
        button.textContent = "Copié";
      } catch {
        button.textContent = "Sélectionne le texte";
      }
    });
  };

  const form = document.querySelector("#wait-form");
  if (form) {
    const error = document.querySelector(".form-error");
    const success = document.querySelector(".form-success");
    form.addEventListener("submit", (event) => {
      event.preventDefault();
      const email = form.email.value.trim();
      if (!email.includes("@")) { error.textContent = "Indique un e-mail valide."; return; }
      fetch("public/api/waitlist.php", {method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:new URLSearchParams({email})})
        .then((response)=>response.json())
        .then((data)=>{ if(!data.success) throw new Error(data.error||"Erreur"); error.textContent=""; success.querySelector("pre").textContent=`Liste d’attente patchs yeux\nE-mail : ${email}`; form.classList.add("hidden"); success.classList.remove("hidden"); })
        .catch(()=>{ error.textContent="Impossible d’enregistrer ton e-mail pour le moment."; });
    });
    bindCopy(success);
  }

  const contact = document.querySelector("#contact-form");
  if (contact) {
    const error = contact.querySelector(".form-error");
    const success = contact.querySelector(".form-success");
    contact.addEventListener("submit", (event) => {
      event.preventDefault();
      const name = contact.elements.namedItem("name").value.trim();
      const email = contact.elements.email.value.trim();
      const message = contact.elements.message.value.trim();
      if (!name || !email.includes("@") || !message) { error.textContent="Indique ton nom, un e-mail valide et un message."; return; }
      fetch("public/api/contact.php", {method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:new URLSearchParams({name,email,message})})
        .then((response)=>response.json())
        .then((data)=>{ if(!data.success) throw new Error(data.error||"Erreur"); error.textContent=""; success.querySelector("pre").textContent=`Message pour AMYSH COSMETICS\nNom : ${name}\nE-mail : ${email}\n\n${message}`; contact.querySelectorAll('label, input, textarea, button[type="submit"], .form-note').forEach((element)=>{element.classList.add("hidden");}); success.classList.remove("hidden"); })
        .catch(()=>{ error.textContent="Impossible d’envoyer ton message pour le moment."; });
    });
    bindCopy(success);
  }

  paint();

  const legal = document.querySelector("#legal");
  if (legal) {
    const openLegal = () => {
      if (!legal.open) legal.showModal();
    };
    const closeLegal = () => {
      if (legal.open) legal.close();
    };
    document.querySelectorAll("[data-legal]").forEach((button) => {
      button.addEventListener("click", openLegal);
    });
    legal.querySelector("[data-legal-close]").addEventListener("click", closeLegal);
    legal.addEventListener("cancel", (event) => {
      event.preventDefault();
      closeLegal();
    });
    legal.addEventListener("click", (event) => {
      if (event.target === legal) closeLegal();
    });
  }

  const privacy = document.querySelector("#privacy");
  if (privacy) {
    const hidePrivacy = () => { privacy.hidden = true; };
    const choose = (value) => {
      try { localStorage.setItem(CONSENT, value); }
      catch { /* le bandeau se ferme quand même */ }
      if (value === "refuse") {
        memory = [];
        try { localStorage.removeItem(KEY); } catch { /* déjà vide */ }
        paint();
      } else if (memory) {
        write(memory);
      }
      hidePrivacy();
    };
    if (!consent()) privacy.hidden = false;
    privacy.querySelectorAll("[data-privacy]").forEach((button) => {
      button.addEventListener("click", () => choose(button.dataset.privacy));
    });
  }

  const shop = document.querySelector(".shop");
  if (shop) {
    if ("IntersectionObserver" in window) {
      const shopObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            shop.classList.add("is-visible");
            observer.unobserve(shop);
          }
        });
      }, { threshold: 0.12 });
      shopObserver.observe(shop);
    } else {
      shop.classList.add("is-visible");
    }
  }

  document.querySelectorAll(".ingredient").forEach((button) => {
    button.addEventListener("click", () => {
      document.querySelectorAll(".ingredient").forEach((item) => item.classList.remove("active"));
      button.classList.add("active");
    });
  });

  document.querySelectorAll(".product-next").forEach((button) => {
    button.addEventListener("click", () => {
      const viewport = button.closest(".products")?.querySelector(".product-viewport");
      if (!viewport) return;
      const isMobile = window.matchMedia("(max-width:760px)").matches;
      const distance = isMobile ? viewport.clientWidth + 12 : viewport.clientWidth * 0.75;
      viewport.scrollBy({ left: distance, behavior: "smooth" });
    });
  });

  document.querySelectorAll(".product-prev").forEach((button) => {
    button.addEventListener("click", () => {
      const viewport = button.closest(".products")?.querySelector(".product-viewport");
      if (!viewport) return;
      const isMobile = window.matchMedia("(max-width:760px)").matches;
      const distance = isMobile ? viewport.clientWidth + 12 : viewport.clientWidth * 0.75;
      viewport.scrollBy({ left: -distance, behavior: "smooth" });
    });
  });

  const productTrack = document.querySelector(".products .product-track");
  const gallery = document.querySelector("#product-gallery");
  let enableProductGallery = null;
  if (gallery && productTrack) {
    const galleryTitle = gallery.querySelector("#product-gallery-title");
    const galleryImage = gallery.querySelector(".product-gallery-image");
    const galleryCount = gallery.querySelector(".product-gallery-count");
    const thumbnails = gallery.querySelector(".product-gallery-thumbnails");
    const previous = gallery.querySelector("[data-gallery-prev]");
    const next = gallery.querySelector("[data-gallery-next]");
    const placeholder = "assets/ui/product-placeholder.svg";
    let galleryImages = [];
    let galleryIndex = 0;
    let galleryName = "";

    const showImage = (index) => {
      galleryIndex = (index + galleryImages.length) % galleryImages.length;
      galleryImage.alt = `${galleryName} — photo ${galleryIndex + 1}`;
      galleryImage.src = galleryImages[galleryIndex];
      galleryCount.textContent = `${galleryIndex + 1} / ${galleryImages.length}`;
      thumbnails.querySelectorAll("button").forEach((button, buttonIndex) => {
        button.setAttribute("aria-current", String(buttonIndex === galleryIndex));
      });
    };

    galleryImage.addEventListener("error", () => {
      if (galleryImage.getAttribute("src") !== placeholder) {
        galleryImage.alt = "Image du produit indisponible";
        galleryImage.src = placeholder;
      }
    });
    previous.addEventListener("click", () => showImage(galleryIndex - 1));
    next.addEventListener("click", () => showImage(galleryIndex + 1));
    gallery.querySelector("[data-gallery-close]").addEventListener("click", () => gallery.close());
    gallery.addEventListener("click", (event) => { if (event.target === gallery) gallery.close(); });
    gallery.addEventListener("keydown", (event) => {
      if (event.key === "Escape") {
        event.preventDefault();
        gallery.close();
        return;
      }
      if (galleryImages.length < 2) return;
      if (event.key === "ArrowLeft" || event.key === "ArrowRight") {
        event.preventDefault();
        showImage(galleryIndex + (event.key === "ArrowRight" ? 1 : -1));
      }
    });

    const openGallery = (name, images) => {
      galleryName = name;
      galleryImages = images.length ? images : [placeholder];
      galleryTitle.textContent = name;
      thumbnails.replaceChildren();
      galleryImages.forEach((url, index) => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "product-gallery-thumbnail";
        button.setAttribute("aria-label", `Voir la photo ${index + 1} de ${name}`);
        const thumbnail = document.createElement("img");
        thumbnail.alt = "";
        thumbnail.addEventListener("error", () => {
          if (thumbnail.getAttribute("src") !== placeholder) thumbnail.src = placeholder;
        });
        thumbnail.src = url;
        button.append(thumbnail);
        button.addEventListener("click", () => showImage(index));
        thumbnails.append(button);
      });
      previous.disabled = next.disabled = galleryImages.length < 2;
      showImage(0);
      gallery.showModal();
    };

    enableProductGallery = (card, name, images) => {
      const media = card.querySelector(".product-media");
      const title = card.querySelector("h3");
      if (!media || !title) return;
      const open = () => openGallery(name, images);
      const imageButton = document.createElement("button");
      imageButton.type = "button";
      imageButton.className = "product-gallery-open";
      imageButton.setAttribute("aria-label", `Voir les photos de ${name}`);
      const label = document.createElement("span");
      label.textContent = "Voir les photos";
      imageButton.append(label);
      imageButton.addEventListener("click", open);
      media.append(imageButton);
      const titleButton = document.createElement("button");
      titleButton.type = "button";
      titleButton.className = "product-title-button";
      titleButton.textContent = name;
      titleButton.addEventListener("click", open);
      title.replaceChildren(titleButton);
      card.addEventListener("click", (event) => {
        if (!event.target.closest("button, a")) open();
      });
    };

    productTrack.querySelectorAll(".product-card").forEach((card) => {
      const name = card.querySelector("h3")?.textContent.trim() || "Produit AMYSH COSMETICS";
      const images = [...new Set([...card.querySelectorAll(".product-media img")].map((image) => image.getAttribute("src")).filter(Boolean))];
      enableProductGallery(card, name, images);
    });
  }
  if (productTrack) {
    const productsRequest = fetch("public/api/products.php", { cache: "no-store" })
      .then((response) => {
        if (!response.ok) throw new Error(`Products API returned ${response.status}`);
        return response.json();
      });
    window.amyshProductsRequest = productsRequest;
    productsRequest
      .then((data) => {
        if (!Array.isArray(data.products)) throw new Error("Products API response is invalid");
        const products = data.products;
        productTrack.replaceChildren();

        if (!products.length) {
          const message = document.createElement("p");
          message.className = "description";
          message.textContent = "Les produits seront bientôt disponibles.";
          productTrack.append(message);
          return;
        }

        products.forEach((product) => {
          const article = document.createElement("article");
          article.className = "product-card";

          const media = document.createElement("figure");
          media.className = "product-media";
          const image = document.createElement("img");
          image.alt = product.name || "Produit AMYSH COSMETICS";
          const fallback = "assets/ui/product-placeholder.svg";
          const images = [...new Set([product.image, ...(Array.isArray(product.images) ? product.images : [])]
            .filter((url) => typeof url === "string" && url.trim()))];
          let imageIndex = 0;
          image.addEventListener("error", () => {
            if (imageIndex < images.length) {
              image.src = images[imageIndex++];
            } else if (image.dataset.fallback !== "true") {
              image.dataset.fallback = "true";
              image.alt = "Image du produit indisponible";
              image.src = fallback;
            }
          });
          if (images.length) {
            image.src = images[imageIndex++];
          } else {
            image.dataset.fallback = "true";
            image.alt = "Image du produit indisponible";
            image.src = fallback;
          }
          media.append(image);

          const category = document.createElement("p");
          category.className = "category";
          category.textContent = product.category_name || "AMYSH COSMETICS";

          const title = document.createElement("h3");
          title.textContent = product.name || "Produit AMYSH COSMETICS";

          const reference = document.createElement("p");
          reference.className = "product-reference";
          reference.textContent = product.reference ? `Référence : ${product.reference}` : "";
          const colors = document.createElement("p");
          colors.className = "product-colors";
          colors.textContent = product.colors ? `Couleurs disponibles : ${product.colors}` : "";

          const description = document.createElement("p");
          description.className = "description";
          description.textContent = product.description || "";

          const price = document.createElement("span");
          if (product.price !== null && product.price !== "" && Number.isFinite(Number(product.price))) {
            price.textContent = `${Number(product.price).toFixed(2).replace(".", ",")} €`;
          } else if (product.price_fcfa !== null && product.price_fcfa !== "" && Number.isFinite(Number(product.price_fcfa))) {
            price.textContent = `${new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 }).format(Number(product.price_fcfa))} FCFA`;
          } else {
            price.textContent = "Prix communiqué par la maison";
          }

          const actions = document.createElement("div");
          actions.className = "product-actions";
          const add = document.createElement("button");
          add.type = "button";
          add.dataset.add = product.name || "Produit AMYSH COSMETICS";
          add.textContent = "Ajouter";

          const buy = document.createElement("a");
          buy.className = "buy-button";
          const slug = product.slug || (product.name || "produit")
            .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
          buy.href = `public/checkout.php?buy=${encodeURIComponent(slug)}`;
          buy.textContent = "Acheter";

          if (Number.isFinite(Number(product.stock)) && Number(product.stock) <= 0) {
            add.disabled = true;
            add.textContent = "Rupture de stock";
            add.style.opacity = ".6";
            add.style.cursor = "not-allowed";
            actions.append(add);
          } else {
            actions.append(add, buy);
          }
          const priceRow = document.createElement("div");
          priceRow.className = "product-price";
          priceRow.append(price, actions);
          article.append(media, category);
          if (reference.textContent) article.append(reference);
          if (colors.textContent) article.append(colors);
          article.append(title, description, priceRow);
          if (enableProductGallery) enableProductGallery(article, product.name || "Produit AMYSH COSMETICS", images);
          productTrack.append(article);
        });
      })
      .catch((error) => {
        console.error("Impossible de charger les produits publiés sur la page d’accueil.", error);
        const message = document.createElement("p");
        message.className = "description";
        message.setAttribute("role", "status");
        message.textContent = "Le catalogue est momentanément indisponible. Merci de réessayer ou de contacter la maison.";
        productTrack.replaceChildren(message);
      });
  }

  const packTrack = document.querySelector(".pack-track");
  const packSection = document.querySelector(".packs");
  if (packTrack && packSection) {
    fetch("public/api/coffrets.php")
      .then((response) => response.json())
      .then((data) => {
        const setting = data.setting;
        if (setting) {
          const eyebrow = packSection.querySelector(".section-heading .eyebrow");
          const heading = packSection.querySelector(".section-heading h2");
          if (eyebrow) eyebrow.textContent = setting.eyebrow;
          if (heading) heading.textContent = setting.title;
        }
        const coffrets = data.coffrets || [];
        if (!coffrets.length) return;
        packTrack.replaceChildren();
        coffrets.forEach((coffret) => {
          const article = document.createElement("article");
          article.className = "pack-card";
          const image = document.createElement("img");
          image.src = coffret.image || "assets/ui/gloss-open.jpg";
          image.alt = coffret.title || "Coffret AMYSH";
          const category = document.createElement("p");
          category.className = "category";
          category.textContent = coffret.category;
          const title = document.createElement("h3");
          title.textContent = coffret.title;
          const description = document.createElement("p");
          description.textContent = coffret.description || "";
          const price = document.createElement("strong");
          const prices = [];
          if (coffret.price_eur !== null && coffret.price_eur !== undefined && coffret.price_eur !== "" && Number.isFinite(Number(coffret.price_eur))) {
            prices.push(`${Number(coffret.price_eur).toFixed(2).replace(".", ",")} €`);
          }
          if (coffret.price_fcfa !== null && coffret.price_fcfa !== undefined && coffret.price_fcfa !== "" && Number.isFinite(Number(coffret.price_fcfa))) {
            prices.push(`${new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 }).format(Number(coffret.price_fcfa))} FCFA`);
          }
          price.textContent = prices.join(" · ");
          const actions = document.createElement("div");
          actions.className = "pack-actions";
          const buy = document.createElement("a");
          buy.className = "buy-button";
          const configuredLink = (coffret.link || "#produits").trim();
          buy.href = /^(https?:\/\/|#|\/|public\/)/i.test(configuredLink) ? configuredLink : "#produits";
          buy.textContent = coffret.button_text || "Voir les produits";
          actions.append(buy);
          article.append(image, category, title, description);
          if (prices.length) article.append(price);
          article.append(actions);
          packTrack.append(article);
        });
      })
      .catch(() => {});

    if (window.matchMedia("(max-width:760px)").matches) {
      const arrows = packSection.querySelectorAll(".carousel-arrows button");
      let packIndex = 0;
      let packTimer;
      const packStep = () => {
        const card = packTrack.querySelector(".pack-card");
        return card ? card.offsetWidth + 12 : 292;
      };
      const movePack = (nextIndex) => {
        const cards = packTrack.querySelectorAll(".pack-card");
        if (!cards.length) return;
        if (nextIndex < 0) nextIndex = cards.length - 1;
        if (nextIndex >= cards.length) nextIndex = 0;
        packIndex = nextIndex;
        packTrack.scrollTo({ left: packIndex * packStep(), behavior: "smooth" });
      };
      arrows.forEach((button, arrowIndex) => {
        button.addEventListener("click", () => movePack(packIndex + (arrowIndex === 0 ? -1 : 1)));
      });
      const startPackAutoScroll = () => {
        window.clearInterval(packTimer);
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
        packTimer = window.setInterval(() => movePack(packIndex + 1), 2500);
      };
      packTrack.addEventListener("pointerdown", () => window.clearInterval(packTimer));
      packTrack.addEventListener("pointerup", startPackAutoScroll);
      startPackAutoScroll();
    }
  }

  const revealTargets = document.querySelectorAll(".products, .packs, .values, .ingredients, .gallery, .philosophy");
  if ("IntersectionObserver" in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) entry.target.classList.add("is-visible");
      });
    }, { threshold: 0.12 });
    revealTargets.forEach((target) => observer.observe(target));
  }
})();
