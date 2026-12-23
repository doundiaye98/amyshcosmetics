(() => {
  const widget = document.querySelector(".amysh-chat");
  if (!widget) return;

  const launcher = widget.querySelector(".amysh-chat-launcher");
  const panel = widget.querySelector(".amysh-chat-panel");
  const closeButton = widget.querySelector(".amysh-chat-close");
  const messages = widget.querySelector(".amysh-chat-messages");
  const form = widget.querySelector(".amysh-chat-form");
  const input = form.elements.message;
  const contactUrl = new URL(widget.dataset.contactUrl || "contact.php", document.baseURI).href;
  const checkoutUrl = new URL(widget.dataset.checkoutUrl || "public/checkout.php", document.baseURI);
  const apiUrl = new URL(widget.dataset.productsEndpoint || "public/api/products.php", document.baseURI);
  const appRoot = apiUrl.pathname.replace(/public\/api\/products\.php$/, "");
  const fallbackImage = `${appRoot}assets/ui/product-placeholder.svg`;
  const phone = "+221756511051";
  let products = [];
  let opened = false;

  const normalize = (value) => value.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().trim();

  const addMessage = (text, role = "assistant", actions = []) => {
    const message = document.createElement("div");
    message.className = "amysh-chat-message";
    message.dataset.role = role;
    message.textContent = text;
    actions.forEach(({ label, href, external = false }) => {
      const link = document.createElement("a");
      link.href = href;
      link.textContent = label;
      if (external) {
        link.target = "_blank";
        link.rel = "noopener noreferrer";
      }
      message.append(document.createElement("br"), link);
    });
    messages.append(message);
    messages.scrollTop = messages.scrollHeight;
    return message;
  };

  const formatPrice = (product) => {
    if (product.price_fcfa !== null && product.price_fcfa !== "" && Number.isFinite(Number(product.price_fcfa))) {
      return `${new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 0 }).format(Number(product.price_fcfa))} FCFA`;
    }
    if (product.price !== null && product.price !== "" && Number.isFinite(Number(product.price))) {
      return `${Number(product.price).toFixed(2).replace(".", ",")} €`;
    }
    return "Prix à confirmer auprès de la maison";
  };

  const addProductCards = (items) => {
    if (!items.length) return;
    const container = document.createElement("div");
    container.className = "amysh-chat-products";
    items.slice(0, 4).forEach((product) => {
      const link = document.createElement("a");
      link.className = "amysh-chat-product";
      const slug = product.slug || normalize(product.name || "produit").replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
      const buyUrl = new URL(checkoutUrl.href);
      buyUrl.searchParams.set("buy", slug);
      link.href = buyUrl.href;

      const image = document.createElement("img");
      image.alt = "";
      image.loading = "lazy";
      image.src = product.image || product.images?.[0] || fallbackImage;
      image.addEventListener("error", () => {
        if (image.src !== fallbackImage) image.src = fallbackImage;
      }, { once: true });

      const details = document.createElement("span");
      const title = document.createElement("strong");
      title.textContent = product.name || "Produit AMYSH";
      const price = document.createElement("small");
      price.textContent = formatPrice(product);
      details.append(title, price);
      link.append(image, details);
      container.append(link);
    });
    messages.lastElementChild?.append(container);
    messages.scrollTop = messages.scrollHeight;
  };

  const findProduct = (query) => {
    const normalizedQuery = normalize(query);
    return products.find((product) => {
      const name = normalize(product.name || "").replace(/[.?!]/g, "").trim();
      return name.length > 2 && normalizedQuery.includes(name);
    });
  };

  const answer = (rawQuestion) => {
    const question = normalize(rawQuestion);
    const product = findProduct(rawQuestion);
    const contact = [{ label: "Écrire à la maison", href: contactUrl }, { label: "Appeler le +221 75 651 10 51", href: `tel:${phone}` }];
    const shop = [{ label: "Voir les produits", href: `${window.location.origin}${appRoot}#produits` }];

    if (/^(bonjour|salut|bonsoir|hello|coucou|hey)\b/.test(question)) {
      return { text: "Bonjour et bienvenue chez AMYSH COSMETICS ✨ Je peux vous aider pour les produits, les prix, Wave, la livraison ou votre commande. Que souhaitez-vous savoir ?" };
    }
    if (/\b(contact|contacter|telephone|numero|appeler|joindre|support|parler a|humain|conseiller)\b/.test(question)) {
      return { text: "Vous pouvez écrire à la maison via le formulaire ou appeler le +221 75 651 10 51. Évitez d’envoyer des numéros de carte, codes bancaires ou mots de passe.", actions: contact };
    }
    if (/\b(wave|payer|paiement|payer|carte bancaire|carte bleue|visa|mastercard|stripe)\b/.test(question)) {
      return { text: "Wave est proposé en paiement manuel pour les commandes en FCFA : le QR code s’affiche après l’enregistrement de la commande. Vérifiez le bénéficiaire, puis communiquez la référence à la maison. Le paiement n’est pas confirmé automatiquement ; la maison doit vérifier la réception. Le paiement par carte bancaire n’est pas encore disponible.", actions: contact };
    }
    if (/\b(livraison|livrer|expedition|expedie|delai|frais de port|livrez|livraison a)\b/.test(question)) {
      return { text: "Les délais, frais et zones de livraison ne sont pas précisés dans les informations disponibles ici. Contactez la maison avant de commander pour confirmer le tarif et le délai applicables à votre adresse.", actions: contact };
    }
    if (/\b(retour|retourner|remboursement|rembourser|echange|echanger|annuler|annulation)\b/.test(question)) {
      return { text: "Je n’ai pas de politique de retour ou de remboursement vérifiée à vous communiquer. Contactez la maison avant de valider la commande pour connaître les conditions applicables.", actions: contact };
    }
    if (/\b(suivre|suivi|ou est ma commande|commande|reference|statut|colis)\b/.test(question)) {
      return { text: "Le suivi automatique n’est pas disponible dans l’assistant. Pour protéger vos informations, ne partagez pas votre adresse ni vos données de paiement ici. Contactez la maison avec votre référence de commande par un canal direct.", actions: contact };
    }
    if (/\b(vegan|vegane|cruelty|cruelty free|animaux|testes|teste sur les animaux|non teste)\b/.test(question)) {
      return { text: "La marque présente ses produits comme véganes et non testés sur les animaux. Pour la composition exacte d’un produit, consultez sa fiche ou demandez confirmation à la maison.", actions: shop };
    }
    if (/\b(allergie|allergique|peau sensible|irritation|irrite|eczema|grossesse|enceinte|medicament|traitement|medical|soin de la peau|reaction)\b/.test(question)) {
      return { text: "Je ne peux pas évaluer une allergie, une réaction ou donner un avis médical. Vérifiez la liste d’ingrédients complète auprès de la maison et, en cas de doute, demandez conseil à un professionnel de santé. N’utilisez pas un produit qui provoque une réaction." , actions: contact };
    }
    if (product) {
      const description = (product.description || "").replace(/\s+/g, " ").trim();
      const snippet = description ? ` ${description.slice(0, 260)}${description.length > 260 ? "…" : ""}` : "";
      return { text: `${product.name} — ${formatPrice(product)}.${snippet}`, products: [product] };
    }
    if (/\b(prix|combien|tarif|cout|cher|fcfa|euro|€)\b/.test(question)) {
      return { text: "Voici les prix renseignés sur les fiches des produits publiés. Les prix peuvent être affichés en euros ou en FCFA ; si une devise manque, demandez confirmation à la maison.", products: products.slice(0, 4), actions: shop };
    }
    if (/\b(produit|produits|catalogue|boutique|acheter|collection|recommande|conseille|essentiel|gloss|patch|blush|poudre|teint|levre|levres)\b/.test(question)) {
      return products.length
        ? { text: "Voici les produits actuellement publiés dans la boutique. Sélectionnez une fiche pour continuer votre commande.", products: products.slice(0, 4), actions: shop }
        : { text: "Je ne peux pas charger le catalogue pour le moment. Vous pouvez consulter la boutique ou contacter la maison.", actions: [...shop, ...contact.slice(0, 1)] };
    }
    return { text: "Je n’ai pas l’information vérifiée pour répondre précisément. Je préfère ne pas inventer de prix, délais ou conditions. La maison pourra vous renseigner directement.", actions: contact };
  };

  const respond = (question) => {
    const trimmed = question.trim().slice(0, 500);
    if (!trimmed) return;
    addMessage(trimmed, "user");
    const result = answer(trimmed);
    const message = addMessage(result.text, "assistant", result.actions || []);
    if (result.products) addProductCards(result.products);
  };

  const setOpen = (isOpen) => {
    panel.hidden = !isOpen;
    launcher.setAttribute("aria-expanded", String(isOpen));
    if (isOpen) {
      if (!opened) {
        opened = true;
        addMessage("Bonjour ! Je suis l’assistant automatique d’AMYSH COSMETICS. Posez-moi une question sur les produits, le paiement ou la commande. Les messages ne sont pas enregistrés.");
      }
      input.focus();
    } else {
      launcher.focus();
    }
  };

  launcher.addEventListener("click", () => setOpen(panel.hidden));
  closeButton.addEventListener("click", () => setOpen(false));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !panel.hidden) setOpen(false);
  });
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const question = input.value;
    input.value = "";
    respond(question);
    input.focus();
  });
  widget.querySelectorAll("[data-chat-question]").forEach((button) => {
    button.addEventListener("click", () => respond(button.dataset.chatQuestion || ""));
  });

  const productsRequest = window.amyshProductsRequest || fetch(apiUrl.href, { cache: "no-store", headers: { Accept: "application/json" } })
    .then((response) => {
      if (!response.ok) throw new Error(`Products API returned ${response.status}`);
      return response.json();
    });
  productsRequest
    .then((data) => { products = Array.isArray(data.products) ? data.products : []; })
    .catch(() => { products = []; });
})();
