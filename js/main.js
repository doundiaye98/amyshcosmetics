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

  const typeTarget = document.querySelector("#typewriter");
  if (typeTarget && !reduce && window.Typed) {
    const fallback = typeTarget.textContent;
    typeTarget.textContent = "";
    new Typed("#typewriter", {
      strings: [
        "Défatigue le regard.",
        "Hydrate intensément.",
        "Illumine l’éclat.",
        "Quinze minutes pour soi."
      ],
      typeSpeed: 52,
      backSpeed: 26,
      backDelay: 1500,
      startDelay: 400,
      loop: true,
      showCursor: true,
      cursorChar: "|"
    });
    typeTarget.dataset.fallback = fallback;
  } else if (typeTarget) {
    typeTarget.parentElement.classList.add("is-done");
  }

  let lenis = null;
  if (!reduce && window.Lenis) {
    lenis = new Lenis({
      duration: 1.15,
      smoothWheel: true,
      wheelMultiplier: 0.9
    });
    const raf = (time) => {
      lenis.raf(time);
      requestAnimationFrame(raf);
    };
    requestAnimationFrame(raf);
    lenis.on("scroll", onScroll);
  }

  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", (event) => {
      const id = anchor.getAttribute("href");
      if (!id || id === "#") return;
      const target = document.querySelector(id);
      if (!target) return;
      event.preventDefault();
      closeMenu();
      if (lenis) lenis.scrollTo(target, { offset: -84 });
      else target.scrollIntoView();
    });
  });

  if (!reduce && window.AOS) {
    AOS.init({
      duration: 850,
      once: true,
      offset: 60,
      easing: "ease-out-cubic"
    });
  } else {
    document.querySelectorAll("[data-aos]").forEach((el) => {
      el.style.opacity = "1";
      el.style.transform = "none";
    });
  }

  if (window.Swiper) {
    const kinds = {
      care: { slidesPerView: 1.15, breakpoints: { 720: { slidesPerView: 2.15 }, 1100: { slidesPerView: 3.2 } } },
      portrait: { slidesPerView: 1.12, breakpoints: { 720: { slidesPerView: 1.7 }, 1100: { slidesPerView: 2.45 } } },
      story: { slidesPerView: 1.12, breakpoints: { 720: { slidesPerView: 2.15 }, 1100: { slidesPerView: 3.25 } } },
      collab: { slidesPerView: 1.12, breakpoints: { 720: { slidesPerView: 2.15 }, 1100: { slidesPerView: 3.6 } } }
    };
    document.querySelectorAll(".product-swiper").forEach((el) => {
      const kind = kinds[el.dataset.kind] || kinds.care;
      const swiper = new Swiper(el, {
        slidesPerView: kind.slidesPerView,
        spaceBetween: 16,
        speed: reduce ? 0 : 650,
        grabCursor: true,
        watchOverflow: true,
        pagination: { el: el.querySelector(".swiper-pagination"), clickable: true },
        breakpoints: kind.breakpoints
      });
      const controls = el.previousElementSibling?.querySelector(".rail-nav");
      controls?.querySelector("[data-next]")?.addEventListener("click", () => swiper.slideNext());
      controls?.querySelector("[data-prev]")?.addEventListener("click", () => swiper.slidePrev());
    });
  }

  if (!reduce && window.gsap) {
    if (window.ScrollTrigger) {
      gsap.registerPlugin(ScrollTrigger);
      if (lenis) lenis.on("scroll", ScrollTrigger.update);
    }
    gsap.timeline({ defaults: { ease: "power3.out" } })
      .from(".hero .eyebrow", { y: 18, autoAlpha: 0, duration: 0.55 })
      .from(".type-line", { y: 16, autoAlpha: 0, duration: 0.55 }, "-=0.3")
      .from(".hero h1", { y: 28, autoAlpha: 0, duration: 0.8 }, "-=0.35")
      .from(".hero .lede", { y: 16, autoAlpha: 0, duration: 0.55 }, "-=0.45")
      .from(".hero-actions", { y: 16, autoAlpha: 0, duration: 0.5 }, "-=0.35")
      .from(".hero-frame", { y: 36, scale: 0.97, autoAlpha: 0, duration: 1 }, "-=0.55")
      .from(".facts li", { y: 14, autoAlpha: 0, duration: 0.4, stagger: 0.08 }, "-=0.45");

    if (window.ScrollTrigger) {
      gsap.fromTo(".hero-frame img", { yPercent: -6, scale: 1.08 }, {
        yPercent: 8,
        ease: "none",
        scrollTrigger: { trigger: ".hero", start: "top top", end: "bottom top", scrub: true }
      });
      gsap.from(".launch h2", {
        y: 48,
        autoAlpha: 0,
        scale: 0.92,
        duration: 1,
        ease: "power3.out",
        scrollTrigger: { trigger: ".launch", start: "top 78%" }
      });
      gsap.fromTo(".editorial figure img", { scale: 1.12 }, {
        scale: 1,
        ease: "none",
        scrollTrigger: { trigger: ".editorial", start: "top 85%", end: "bottom 30%", scrub: true }
      });
    }
  }

  const menuWas = closeMenu;
  burger.addEventListener("click", () => {
    if (!lenis) return;
    if (document.body.classList.contains("nav-open")) lenis.stop();
    else lenis.start();
  });
  panel.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => lenis && lenis.start());
  });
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
