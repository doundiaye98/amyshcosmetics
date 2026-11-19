(() => {
  const nav = document.querySelector(".nav");
  const burger = document.querySelector(".burger");
  const progress = document.querySelector(".progress");
  const panel = document.querySelector(".nav-panel");

  const onScroll = () => {
    nav.classList.toggle("scrolled", window.scrollY > 12);
    const max = document.documentElement.scrollHeight - window.innerHeight;
    progress.style.transform = `scaleX(${max > 0 ? window.scrollY / max : 0})`;
  };
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });

  const closeMenu = () => {
    document.body.classList.remove("nav-open");
    burger.setAttribute("aria-expanded", "false");
  };

  burger.addEventListener("click", () => {
    const open = document.body.classList.toggle("nav-open");
    burger.setAttribute("aria-expanded", open ? "true" : "false");
  });

  panel.querySelectorAll("a").forEach((link) => link.addEventListener("click", closeMenu));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeMenu();
  });

  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const revealables = document.querySelectorAll(".reveal");
  if (reduce || !("IntersectionObserver" in window)) {
    revealables.forEach((el) => el.classList.add("in"));
  } else {
    const revealObserver = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add("in");
          revealObserver.unobserve(entry.target);
        });
      },
      { threshold: 0.16, rootMargin: "0px 0px -8% 0px" }
    );
    revealables.forEach((el) => revealObserver.observe(el));
  }
  document.querySelectorAll(".film video").forEach((video) => {
    if (reduce) return;
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) video.play().catch(() => {});
          else video.pause();
        });
      },
      { threshold: 0.45 }
    );
    observer.observe(video);
  });

  const TOTAL = 15 * 60;
  let remaining = TOTAL;
  let timerId = null;
  const timeEl = document.querySelector(".time b");
  const phaseEl = document.querySelector(".phase");
  const ring = document.querySelector(".ring-prog");
  const startBtn = document.querySelector("[data-timer='start']");
  const pauseBtn = document.querySelector("[data-timer='pause']");
  const resetBtn = document.querySelector("[data-timer='reset']");
  const radius = 90;
  const circumference = 2 * Math.PI * radius;
  ring.style.strokeDasharray = String(circumference);

  const phaseFor = (seconds) => {
    if (seconds <= 0) return "Retirez les patchs. Le rituel est complet.";
    if (seconds > 10 * 60) return "Posez les patchs sur une peau propre, sous les yeux.";
    if (seconds > 5 * 60) return "Laissez les actifs agir. Ce moment vous appartient.";
    return "Encore un instant. Le regard se dépose.";
  };

  const paint = () => {
    const minutes = String(Math.floor(remaining / 60)).padStart(2, "0");
    const seconds = String(remaining % 60).padStart(2, "0");
    timeEl.textContent = `${minutes}:${seconds}`;
    const elapsed = TOTAL - remaining;
    ring.style.strokeDashoffset = String(circumference * (elapsed / TOTAL));
    phaseEl.textContent = phaseFor(remaining);
  };

  const chime = () => {
    if (reduce) return;
    const context = new (window.AudioContext || window.webkitAudioContext)();
    const osc = context.createOscillator();
    const gain = context.createGain();
    osc.frequency.value = 528;
    osc.type = "sine";
    gain.gain.setValueAtTime(0.0001, context.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.05, context.currentTime + 0.04);
    gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 1.1);
    osc.connect(gain);
    gain.connect(context.destination);
    osc.start();
    osc.stop(context.currentTime + 1.15);
  };

  const stop = () => {
    if (timerId) clearInterval(timerId);
    timerId = null;
  };

  startBtn.addEventListener("click", () => {
    if (timerId || remaining <= 0) return;
    startBtn.classList.add("hidden");
    pauseBtn.classList.remove("hidden");
    timerId = setInterval(() => {
      remaining -= 1;
      paint();
      if (remaining <= 0) {
        stop();
        pauseBtn.classList.add("hidden");
        startBtn.classList.add("hidden");
        chime();
      }
    }, 1000);
  });

  pauseBtn.addEventListener("click", () => {
    stop();
    pauseBtn.classList.add("hidden");
    startBtn.classList.remove("hidden");
    startBtn.textContent = "Reprendre";
  });

  resetBtn.addEventListener("click", () => {
    stop();
    remaining = TOTAL;
    paint();
    pauseBtn.classList.add("hidden");
    startBtn.classList.remove("hidden");
    startBtn.textContent = "Commencer";
  });

  paint();

  const dialog = document.querySelector(".lightbox");
  const shot = dialog.querySelector("img");
  const caption = dialog.querySelector("p");
  document.querySelectorAll("[data-full]").forEach((button) => {
    button.addEventListener("click", () => {
      shot.src = button.dataset.full;
      shot.alt = button.dataset.alt || "";
      caption.textContent = button.dataset.alt || "";
      dialog.showModal();
    });
  });
  dialog.querySelector(".lightbox-close").addEventListener("click", () => dialog.close());
  dialog.addEventListener("click", (event) => {
    if (event.target === dialog) dialog.close();
  });

  const form = document.querySelector("#ecrire-form");
  const error = document.querySelector(".error");
  const success = document.querySelector(".success");
  const preview = document.querySelector(".success pre");

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    if (form.company.value) return;
    const data = new FormData(form);
    const name = String(data.get("name") || "").trim();
    const email = String(data.get("email") || "").trim();
    const city = String(data.get("city") || "").trim();
    const intent = String(data.get("intent") || "").trim();
    const message = String(data.get("message") || "").trim();
    if (!name || !email || !intent || !message || !email.includes("@")) {
      error.textContent = "Indiquez votre nom, un email valide, votre intention et un message.";
      return;
    }
    error.textContent = "";
    const composed = [
      `Nom : ${name}`,
      `Email : ${email}`,
      city ? `Ville : ${city}` : "",
      `Intention : ${intent}`,
      "",
      message
    ].filter(Boolean).join("\n");
    preview.textContent = composed;
    form.classList.add("hidden");
    success.classList.remove("hidden");
  });

  document.querySelector("[data-copy]").addEventListener("click", async () => {
    try {
      await navigator.clipboard.writeText(preview.textContent);
      document.querySelector("[data-copy]").textContent = "Message copié";
    } catch {
      document.querySelector("[data-copy]").textContent = "Sélectionnez le texte pour le copier";
    }
  });

  document.querySelector("[data-again]").addEventListener("click", () => {
    form.reset();
    form.classList.remove("hidden");
    success.classList.add("hidden");
    document.querySelector("[data-copy]").textContent = "Copier le message";
  });
})();
