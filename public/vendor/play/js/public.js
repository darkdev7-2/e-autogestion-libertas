(function () {
  "use strict";

  const menu = document.getElementById("public-navigation");
  const toggle = document.querySelector('[aria-controls="public-navigation"]');
  if (menu && toggle && typeof bootstrap !== "undefined") {
    toggle.closest("nav").addEventListener("keydown", (event) => {
      if (event.key !== "Escape" || toggle.getAttribute("aria-expanded") !== "true" || toggle.offsetParent === null) {
        return;
      }

      bootstrap.Collapse.getOrCreateInstance(menu, { toggle: false }).hide();
      toggle.focus();
    });
  }

  const backToTop = document.querySelector(".site-back-to-top");
  if (backToTop) {
    const updateBackToTop = () => {
      backToTop.hidden = window.scrollY < 320;
    };

    window.addEventListener("scroll", updateBackToTop, { passive: true });
    window.addEventListener("pageshow", updateBackToTop);
    updateBackToTop();
  }

  // ===== WOW animations
  if (typeof WOW !== "undefined") {
    new WOW().init();
  }

  // ===== JS POUR L'ANIMATION DES COMPTEURS (HERO) =====
  function animateCounters() {
    const counters = document.querySelectorAll('.ud-counter');
    const speed = 200;

    counters.forEach(counter => {
      const updateCount = () => {
        const target = +counter.getAttribute('data-target');
        const count = +counter.innerText.replace(/\D/g, '');
        const suffix = counter.getAttribute('data-suffix') || '';
        
        const inc = target / speed;

        if (count < target) {
          counter.innerText = Math.ceil(count + inc) + suffix;
          setTimeout(updateCount, 15);
        } else {
          counter.innerText = target + suffix;
        }
      };
      updateCount();
    });
  }

  // Observer pour déclencher l'animation uniquement quand la section est visible
  const statsSection = document.querySelector('.ud-hero-stats');
  if (statsSection) {
    const observer = new IntersectionObserver((entries) => {
      if(entries[0].isIntersecting) {
        animateCounters();
        observer.disconnect();
      }
    });
    observer.observe(statsSection);
  }

  // ===== JS POUR L'ACCORDÉON FAQ =====
  const faqItems = document.querySelectorAll('.ud-faq-item');
  faqItems.forEach(item => {
    const btn = item.querySelector('.ud-faq-question');
    if(btn) {
      btn.addEventListener('click', () => {
        // Optionnel : fermer les autres (accordéon strict)
        faqItems.forEach(otherItem => {
          if(otherItem !== item) {
            otherItem.classList.remove('open');
          }
        });
        
        item.classList.toggle('open');
      });
    }
  });
})();
