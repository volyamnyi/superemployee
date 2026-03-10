document.addEventListener("DOMContentLoaded", function () {
  /* ================= SWIPER ================= */
  const swiperEl = document.querySelector(".eom-slider-container");
  let swiper = null;

  if (swiperEl) {
    swiper = new Swiper(".eom-slider-container", {
      slidesPerView: 3,
      spaceBetween: 30,
      loop: true,
      centeredSlides: true,
      pagination: { el: ".swiper-pagination", clickable: true },
      navigation: {
        nextEl: ".swiper-button-next",
        prevEl: ".swiper-button-prev",
      },
      breakpoints: {
        0: { slidesPerView: 1 },
        768: { slidesPerView: 2 },
        1024: { slidesPerView: 3 },
      },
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
      btn.disabled = true;
      btn.textContent = "Вже проголосовано";
      btn.classList.add("voted");
    });
  });

  /* ================= VOTE ================= */
  if (confirmBtn)
    confirmBtn.addEventListener("click", async () => {
      const gratitude = document.getElementById("gratitude-text").value.trim();
      const valueType = document.querySelector(
        'input[name="value_type"]:checked',
      )?.value;
      if (!gratitude || !valueType) {
        alert("Заповніть всі поля");
        return;
      }

      const fingerprint = btoa(
        navigator.userAgent + screen.width + screen.height,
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

  /* ================= SEARCH ================= */
  const searchInput = document.getElementById("employee-search");
  const suggestionsEl = document.getElementById("search-suggestions");

  if (searchInput && swiper) {
    // Беремо тільки оригінальні слайди (без клонів)
    const originalSlides = swiper.slides.filter(
      (slide) => !slide.classList.contains("swiper-slide-duplicate"),
    );

    function filterSlides(query) {
      const words = query.toLowerCase().trim().split(/\s+/);
      return originalSlides.filter((slide) => {
        const name = (slide.querySelector("h3")?.innerText || "").toLowerCase();
        return words.every((word) => name.includes(word));
      });
    }

    function showSuggestions(matches) {
      suggestionsEl.innerHTML = "";
      if (!matches.length) {
        suggestionsEl.style.display = "none";
        return;
      }

      matches.forEach((slide) => {
        const name = slide.querySelector("h3")?.innerText;
        const li = document.createElement("li");
        li.textContent = name;
        li.classList.add("search-suggestion-item");

        li.addEventListener("click", () => {
          // Знаходимо реальний індекс у Swiper (враховує loop)
          const realIndex = swiper.slides.indexOf(slide);
          swiper.slideTo(realIndex); // плавне переміщення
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
      const matches = filterSlides(query);
      showSuggestions(matches);
    });

    searchInput.addEventListener("keydown", function (e) {
      if (e.key === "Enter") {
        e.preventDefault();
        const matches = filterSlides(this.value);
        if (matches.length) {
          const realIndex = swiper.slides.indexOf(matches[0]);
          swiper.slideTo(realIndex);
          searchInput.value = "";
          suggestionsEl.style.display = "none";
        }
      }
    });

    document.addEventListener("click", (e) => {
      if (
        !searchInput.contains(e.target) &&
        !suggestionsEl.contains(e.target)
      ) {
        suggestionsEl.style.display = "none";
      }
    });
  }

  /* =============== Google Auth ==================== */
  document.getElementById("google-login-btn")?.addEventListener("click", () => {
    const clientId = eomData.googleClientId;
    const redirectUri = encodeURIComponent(eomData.googleRedirectUri);
    const scope = encodeURIComponent("email profile openid");

    const authUrl = `https://accounts.google.com/o/oauth2/v2/auth?client_id=${clientId}&redirect_uri=${redirectUri}&response_type=code&scope=${scope}&prompt=select_account`;

    window.location.href = authUrl;
  });
});

document.addEventListener("DOMContentLoaded", async () => {
  let votedEmails = [];

  try {
    const res = await fetch(eomData.restUrl + "my-votes");
    votedEmails = await res.json(); // масив email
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
});
