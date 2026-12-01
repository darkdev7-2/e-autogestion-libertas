(function () {
  "use strict";

  // ======= Sticky header
  const ud_header = document.querySelector(".ud-header");
  if (ud_header) {
    window.onscroll = function () {
      if (window.pageYOffset > ud_header.offsetTop) {
        ud_header.classList.add("sticky");
      } else {
        ud_header.classList.remove("sticky");
      }

      const backToTop = document.querySelector(".back-to-top");
      if (backToTop) {
        backToTop.style.display =
          document.body.scrollTop > 50 || document.documentElement.scrollTop > 50
            ? "flex"
            : "none";
      }
    };
  }

  // ===== Navbar toggler
  const navbarToggler = document.querySelector(".navbar-toggler");
  const navbarCollapse = document.querySelector(".navbar-collapse");
  if (navbarToggler && navbarCollapse) {
    document.querySelectorAll(".ud-menu-scroll").forEach((e) =>
      e.addEventListener("click", () => {
        navbarToggler.classList.remove("active");
        navbarCollapse.classList.remove("show");
      })
    );
    navbarToggler.addEventListener("click", function () {
      navbarToggler.classList.toggle("active");
      navbarCollapse.classList.toggle("show");
    });
  }

  // ===== WOW animations
  if (typeof WOW !== "undefined") {
    new WOW().init();
  }

  // ===== Back to top
  Math.easeInOutQuad = function (t, b, c, d) {
    t /= d / 2;
    if (t < 1) return (c / 2) * t * t + b;
    t--;
    return (-c / 2) * (t * (t - 2) - 1) + b;
  };

  const backToTopBtn = document.querySelector(".back-to-top");
  if (backToTopBtn) {
    backToTopBtn.onclick = () => {
      window.scrollTo({ top: 0, behavior: "smooth" });
    };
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
