document.addEventListener("DOMContentLoaded", function () {
  /* ================= GLIDER ================= */
  const sliderContainer = document.querySelector(".eom-slider-container");
  let swiper = null;
  let gliderSlides = [];

  if (sliderContainer && typeof Glider !== "undefined") {
    const glider = new Glider(sliderContainer, {
      slidesToShow: 3,
      slidesToScroll: 1,
      draggable: true,
      scrollLock: true,
      duration: 0,
      arrows: {
        prev: ".swiper-button-prev",
        next: ".swiper-button-next",
      },
      responsive: [
        { breakpoint: 0, settings: { slidesToShow: 1 } },
        { breakpoint: 768, settings: { slidesToShow: 2 } },
        { breakpoint: 1024, settings: { slidesToShow: 3 } },
      ],
    });
  
    swiper = {
      instance: glider,
      slides: Array.from(sliderContainer.querySelectorAll(".swiper-slide")),
      slideTo(index) {
        if (index < 0) index = 0;
        if (index >= glider.slides.length) index = glider.slides.length - 1;
        glider.scrollItem(index, false);
      },
    };

    gliderSlides = swiper.slides;
  }

  /* ================= SEARCH ================= */
  const searchInput = document.getElementById("employee-search");
  const suggestionsEl = document.getElementById("search-suggestions");

  if (searchInput && swiper) {
    function filterSlides(query) {
      const words = query.toLowerCase().trim().split(/\s+/);
      return gliderSlides.filter((slide) => {
        const name = (slide.querySelector("h3")?.innerText || "").toLowerCase();
        return words.every((word) => name.includes(word));
      });
    }

    function centerSlide(index) {
      const slide = gliderSlides[index];
      if (!slide) return;

      const containerWidth = sliderContainer.offsetWidth;
      const slideLeft = slide.offsetLeft;
      const slideWidth = slide.offsetWidth;

      const scrollPos = slideLeft - (containerWidth / 2 - slideWidth / 2);
      sliderContainer.scrollTo({ left: scrollPos, behavior: "instant" });
    }

    function showSuggestions(matches) {
      suggestionsEl.innerHTML = "";
      if (!matches.length) {
        suggestionsEl.style.display = "none";
        return;
      }

      matches.forEach((slide) => {
        const li = document.createElement("li");
        li.textContent = slide.querySelector("h3")?.innerText || "";
        li.classList.add("search-suggestion-item");

        li.addEventListener("click", () => {
          const index = gliderSlides.indexOf(slide);
          if (index !== -1) centerSlide(index);
          console.log(index)
          searchInput.value = "";
          suggestionsEl.style.display = "none";
        });

        suggestionsEl.appendChild(li);
      });

      suggestionsEl.style.display = "block";
    }

    searchInput.addEventListener("input", function () {
      const query = this.value;
      if (!query.trim()) {
        suggestionsEl.style.display = "none";
        return;
      }
      showSuggestions(filterSlides(query));
    });

    searchInput.addEventListener("keydown", function (e) {
      if (e.key === "Enter") {
        e.preventDefault();
        const matches = filterSlides(this.value);
        if (matches.length) {
          const index = gliderSlides.indexOf(matches[0]);
          if (index !== -1) centerSlide(index);
          searchInput.value = "";
          suggestionsEl.style.display = "none";
        }
      }
    });

    document.addEventListener("click", (e) => {
      if (!searchInput.contains(e.target) && !suggestionsEl.contains(e.target)) {
        suggestionsEl.style.display = "none";
      }
    });
  }

  /* ================= ARROWS ================= */
  const prevBtn = document.querySelector(".swiper-button-prev");
  const nextBtn = document.querySelector(".swiper-button-next");

  if (prevBtn) {
    prevBtn.addEventListener("click", () => {
      const current = swiper.instance.getCurrentSlide();
      swiper.instance.scrollItem(current - 1, false);
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener("click", () => {
      const current = swiper.instance.getCurrentSlide();
      console.log(current)
      swiper.instance.scrollItem(current + 1, false);
    });
  }

  /* ================= MODAL ================= */
  const modal = document.getElementById("vote-modal");
  const closeBtn = document.querySelector(".eom-close");
  const confirmBtn = document.getElementById("confirm-vote");

  let selectedEmail = null;
  let selectedAnonymous = false;

  function openModal(email, name, anonymous) {
    selectedEmail = email;
    selectedAnonymous = anonymous;
    document.getElementById("modal-employee-name").innerText =
      "Подяка для: " + name;
    document.getElementById("gratitude-text").value = "";
    document
      .querySelectorAll('input[name="value_type"]')
      .forEach((r) => (r.checked = false));
    modal.style.display = "block";
  }

  function closeModal() {
    modal.style.display = "none";
  }

  if (closeBtn) closeBtn.addEventListener("click", closeModal);
  window.addEventListener("click", (e) => {
    if (e.target === modal) closeModal();
  });

  document.querySelectorAll(".vote-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      const card = btn.closest(".employee-card");
      const anonymous =
        card.querySelector(".anonymous-checkbox")?.checked || false;
      openModal(btn.dataset.email, btn.dataset.name, anonymous);
    });
  });

  /* ================= VOTE ================= */
  if (confirmBtn)
    confirmBtn.addEventListener("click", async () => {
      const gratitude = document.getElementById("gratitude-text").value.trim();
      const valueType = document.querySelector(
        'input[name="value_type"]:checked'
      )?.value;

      if (!gratitude || !valueType) {
        alert("Заповніть всі поля");
        return;
      }

      const fingerprint = btoa(
        navigator.userAgent + screen.width + screen.height
      );

      try {
        const res = await fetch(eomData.restUrl + "vote", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            employees: [selectedEmail],
            anonymous: selectedAnonymous,
            fingerprint,
            gratitude_text: gratitude,
            value_type: valueType,
          }),
        });

        const data = await res.json();
        alert(data.message || "Голосування успішне");
        closeModal();
      } catch (err) {
        console.error(err);
        alert("Помилка при голосуванні");
      }
    });

  /* =============== Google Auth ==================== */
  document.getElementById("google-login-btn")?.addEventListener("click", () => {
    const clientId = eomData.googleClientId;
    const redirectUri = encodeURIComponent(eomData.googleRedirectUri);
    const scope = encodeURIComponent("email profile openid");
    const authUrl =
      `https://accounts.google.com/o/oauth2/v2/auth?client_id=${clientId}` +
      `&redirect_uri=${redirectUri}` +
      `&response_type=code&scope=${scope}&prompt=select_account`;
    window.location.href = authUrl;
  });

  /* ================= CHECK VOTED EMAILS ================= */
  (async () => {
    let votedEmails = [];
    try {
      const res = await fetch(eomData.restUrl + "my-votes");
      votedEmails = await res.json();
    } catch (err) {
      console.error("Не вдалося отримати голоси користувача:", err);
    }

    document.querySelectorAll(".vote-btn").forEach((btn) => {
      const email = btn.dataset.email;
      if (votedEmails.includes(email)) {
        btn.disabled = true;
        btn.textContent = "Вже проголосовано";
        btn.classList.add("voted");
      }
    });
  })();
});