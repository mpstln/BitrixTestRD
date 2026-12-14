import { addToCart } from "./cart.js";
import { favoriteItems, loadFavorites } from "./favorites.js";

export function initializeProducts() {
  loadFavorites();
  const categoriesItems = document.querySelectorAll(".categories__item");
  const productsSection = document.getElementById("products-section");
  const loadMoreButton = document.getElementById("load-more");
  const productsList = document.getElementById("products-list");

  let currentPage = 1;
  const productsPerPage = 5;
  let currentCategory = null;

  let productsData = {
  }; // Данные о продуктах будут загружены сюда

  if (window.BITRIX_PRODUCTS_DATA) {
    productsData = window.BITRIX_PRODUCTS_DATA;
  }
  // Загружаем данные о продуктах через fetch
  // fetch("./assets/js/products.json")
  //   .then((response) => response.json())
  //   .then((data) => {
  //     productsData = data; // Сохраняем загруженные данные
  //   })
  //   .catch((error) => console.error("Ошибка при загрузке данных:", error));

  // при клике на карточку категории ...
  categoriesItems.forEach((item) => {
    item.addEventListener("click", () => {
      const clickedCategory = item.getAttribute("data-category");

      if (window.innerWidth <= 520) {
        // Если ширина экрана <= 520px, показываем модальное окно (мобильный режим)
        openMobileModal(clickedCategory);
      } else {
        // Обычное поведение для больших экранов (десктопный режим)
        if (clickedCategory === currentCategory) {
          // повторный клик сворачивает каталог
          productsSection.classList.remove("active");
          productsSection.classList.add("hiding");

          setTimeout(() => {
            productsSection.classList.remove("hiding");
            productsSection.style.visibility = "hidden";
          }, 500);
          currentCategory = null;
        } else {
          // клик по новой категории
          currentCategory = clickedCategory;

          // передаем filters.js о смене категории, чтобы перерисовать ползунок цен и чекбоксы цветов
          document.dispatchEvent(
            new CustomEvent("categoryChanged", {
              detail: currentCategory,
            })
          );
          currentPage = 1; // Сбрасываем пагинацию на 1-ю страницу

          // Раскрываем блок каталога и запрашиваем первую порцию товаров
          productsSection.style.visibility = "visible";
          productsSection.classList.add("active");
          loadProducts();

          // обновляем счетчик позиций из массива, сформированного в index.php и записанного в глобальные переменные
          const countElement = document.querySelector(".products-section__items-count");
          if (countElement && window.BITRIX_CATEGORY_DATA) {
            const count = window.BITRIX_CATEGORY_DATA[currentCategory]["count"] || 0;
            countElement.textContent = `ПОЗИЦИЙ В КАТЕГОРИИ: ${count}`;
          }

          loadMoreButton.style.display = "none";
        }
      }
    });
  });
  
  // функция загрузки модального окна через AJAX
  function ensureModalLoaded(productId, callback) {
    // callback — функция openProductModal(product)
    if (typeof productId === "function") {
      callback = productId;
      productId = "";
    }

    // формируем URL с GET-параметром id (может быть числом ID или строкой NAME)
    let url = "/ajax/modal.php";
    if (productId) {
      url += "?id=" + encodeURIComponent(productId);
    }

    $.ajax({
      url: url,
      method: "GET",
      success: function (data) {
         // удаляем предыдущую модалку из DOM, чтобы не копить дубликаты
        $(".product-modal, #productMobileModal").remove();
        // вставляем свежий HTML, пришедший от PHP
        $("body").append(data);
        
        // навешиваем обработчик на кнопку "Закрыть"
        const modalCloseButton = document.querySelector(".product-modal__close");
        if (modalCloseButton) {
          modalCloseButton.addEventListener("click", closeProductModal);
        }

        // закрытие мобильной модалки
        const closeModalBtn = document.getElementById("productMobileCloseModal");
        if (closeModalBtn) {
          closeModalBtn.addEventListener("click", () => {
            const mobileModal = document.getElementById("productMobileModal");
            if (mobileModal) mobileModal.classList.remove("active");
          });
        }

        // запускаем callback — функцию openProductModal(product)
        if (typeof callback === "function") callback();
      },
      error: function (xhr, status, error) {
        console.error("Ошибка загрузки модального окна:", error);
      }
    });
  }

  // Функция для загрузки продуктов на страницу
  // вызывается когда пользователь выбирает категорию, меняет цену, отмечает цвет или нажимает "Загрузить ещё"
  // загружает товары асинхронно с помощью ajax и файла catalog.php
  async function loadProducts() {
    if (!currentCategory) return;

    // если запрашиваем 1-ю страницу (новая категория или новый фильтр), очищаем старую сетку товаров.
    // если currentPage > 1 (нажали "Загрузить ещё"), старые товары оставляем на месте!
    if (currentPage === 1) productsList.innerHTML = "";

    try {
      // берем значения фильтров. Регулярка /\D/g удаляет всё, кроме цифр ("от 10 000" -> "10000")
      const minPrice = document.getElementById("price-min").value.replace(/\D/g, "");
      const maxPrice = document.getElementById("price-max").value.replace(/\D/g, "");
      const colors = [...document.querySelectorAll(".filters__checkbox:checked")].map(checkbox => checkbox.value);

      // упаковываем данные в формат формы
      const params = new URLSearchParams({
          category: currentCategory, // например, "torshery-i-lampy"
          page: currentPage, // например, 1
          min_price: minPrice, // например, "10000"
          max_price: maxPrice  // например, "50000"
      });

      // добавляем цвета как массив colors[]=Белый итд чтобы PHP увидел их в $_POST['colors']
      colors.forEach(color => params.append("colors[]", color));

      // отправляем асинхронный POST-запрос на сервер и ждем ответа (await)
      const response = await fetch("/ajax/catalog.php", {
          method: "POST",
          headers: {
              "Content-Type": "application/x-www-form-urlencoded"
          },
          body: params
      });

      if (!response.ok) throw new Error(await response.text());

      // текст ответа (HTML-код новых карточек)
      const html = await response.text();
      // превращаем строку HTML в реальные DOM-узлы через временный контейнер
      const temp = document.createElement("div");
      temp.innerHTML = html;

      const productCards = Array.from(temp.querySelectorAll(".product-card"));
      // вставляем карточки в сетку каталога (#products-list) без перезагрузки страницы
      productsList.append(...temp.childNodes);

      // Показываем карточки с анимацией
      productCards.forEach((card, index) => {
        setTimeout(() => card.classList.add("visible"), index * 50);
      });

      // Открываем модальное окно товара
      productCards.forEach((card) => {
        card.addEventListener("click", (e) => {
          if (e.target.closest(".buy-button")) return;

          const product = {
            id: card.dataset.productId,
            name: card.dataset.name,
            image: card.dataset.image,
            description: card.dataset.description,
            price: card.dataset.price,
            color_indicator: card.dataset.color
          };

          window.CURRENT_MODAL_PRODUCT = product;

          ensureModalLoaded(product.id, () => {
            openProductModal({
              ...product,
              title: product.name,
              backgroundColor: "#AE97E8",
              titleColor: "#cbb6ff"
            });
          });
        });
      });

      // навешиваем события клика на карточки (для открытия модалки) и на кнопки "Купить"
      addBuyButtonListeners(productCards);

      // готовим счетчик к следующему нажатию "Загрузить ещё"
      currentPage++;
      // читаем заголовок, который прислал PHP: если страниц больше нет — прячем кнопку
      loadMoreButton.style.display = response.headers.get("X-Has-More") === "true" ? "block" : "none";

    } catch (error) {
      console.error("Ошибка загрузки товаров:", error);
    }
  }
  
  if (productsList) {
    // Фильтр по цене
    ["price-min", "price-max"].forEach(id => {
      document.getElementById(id)?.addEventListener("change", () => {
        currentPage = 1;
        loadProducts();
      });
    });

  // Фильтр по цвету
  document.querySelector(".filters__color-options").addEventListener("change", () => {
    currentPage = 1;
    loadProducts();
  });

  // Фильтр при перемещении ползунков цены
  document.getElementById("price-slider").addEventListener("mouseup", () => {
    currentPage = 1;
    loadProducts();
  });

  // Обработчик кнопки "Загрузить еще"
  document.getElementById("load-more").addEventListener("click", () => {
    loadProducts();
  });
}

  // Добавляем обработчики на кнопки покупки
  function addBuyButtonListeners(productCards) {
    productCards.forEach((card) => {
      const button = card.querySelector(".buy-button");

      button.addEventListener("click", function () {
        const product = {
          name: card.querySelector(".product-card__name").textContent,
          description: card.querySelector(".product-card__description").textContent,
          price: card.querySelector(".product-card__price").textContent.trim(),
          color_indicator: card.querySelector(".product-color-indicator")?.style.backgroundColor || card.dataset.color || "",
          image: card.querySelector("img").src,
          quantity: 1,
          id: card.dataset.productId,
        };

        addToCartWithAnimation(product, card);
      });
    });
  }

  // Функция для добавления товара в корзину с анимацией
  function addToCartWithAnimation(product, imageElement) {
    const cartIcon = document.querySelector('.header__link img[alt="Корзина"]');

    // Клонируем изображение товара для анимации
    const productImage = imageElement.cloneNode(true);
    const productImageRect = imageElement.getBoundingClientRect();
    const cartIconRect = cartIcon.getBoundingClientRect();

    // Настраиваем стили для анимации перемещения изображения
    productImage.style.position = "fixed";
    productImage.style.transform = "none";
    productImage.style.margin = "0";
    productImage.style.left = `${productImageRect.left}px`;
    productImage.style.top = `${productImageRect.top}px`;
    productImage.style.width = `${productImageRect.width}px`;
    productImage.style.height = `${productImageRect.height}px`;
    productImage.style.zIndex = "10000";
    productImage.style.pointerEvents = "none";
    productImage.style.transition = "all 1s ease";
    document.body.appendChild(productImage);

    // Запускаем анимацию перемещения к иконке корзины
    setTimeout(() => {
      productImage.style.left = `${cartIconRect.left}px`;
      productImage.style.top = `${cartIconRect.top}px`;
      productImage.style.width = "30px";
      productImage.style.height = "30px";
      productImage.style.opacity = "0.5";
    }, 10);

    // Удаляем изображение после завершения анимации и добавляем товар в корзину
    setTimeout(() => {
      productImage.remove();
      addToCart(product); // Добавляем товар в корзину через cart.js
    }, 1000);
  }

  // Открытие модального окна продукта
  function openProductModal(product) {
    const productModal = document.querySelector(".product-modal");
    if (!productModal) return;

    const modalTitle = productModal.querySelector(".product-modal__title");
    const modalDescription = productModal.querySelector(".product-modal__description");
    const modalPriceAmount = productModal.querySelector(".product-modal__price");
    
    if (modalTitle) modalTitle.textContent = product.title;
    const modalColorIndicator = productModal.querySelector(".product-modal__color-indicator");
    if (modalColorIndicator && product.color_indicator) {
      let colorHex = product.color_indicator.trim();
      if (colorHex && !colorHex.startsWith("#") && !colorHex.startsWith("rgb")) {
        colorHex = "#" + colorHex;
      }
      modalColorIndicator.style.backgroundColor = colorHex;
    }
    if (modalDescription) modalDescription.textContent = product.description;

    const buyButton = productModal.querySelector(".product-modal__buy-button");

    if (buyButton) {
      // Удаляем предыдущие обработчики, чтобы избежать дублирования
      buyButton.replaceWith(buyButton.cloneNode(true));
      const newBuyButton = productModal.querySelector(".product-modal__buy-button");

      // Обработчик кнопки покупки в модальном окне
      newBuyButton.addEventListener("click", () => {
        const imageElement = productModal.querySelector(".product-modal__image");

        const cartProduct = {
          name: modalTitle.textContent.trim(),
          price: modalPriceAmount.textContent.trim(),
          color_indicator: "", // Цвет, если применимо
          image: imageElement.src,
          quantity: 1,
          id: product.id,
        };

        addToCartWithAnimation(cartProduct, imageElement);
      });
    }

    // Обновляем цену в модальном окне
    if (modalPriceAmount) {
      const priceWithoutCurrency = product.price.replace("₽", "").trim();
      modalPriceAmount.textContent = priceWithoutCurrency;
    }

    // Устанавливаем стили модального окна
    productModal.querySelector(".product-modal__content").style.backgroundColor =
      product.backgroundColor;

    productModal.style.backgroundColor = product.backgroundColor;
    modalTitle.style.color = product.titleColor;

    productModal.classList.add("product-modal--show");
    productModal.classList.remove("product-modal--hidden");

    // Обработчик кнопки добавления в избранное
    const favoriteButton = productModal.querySelector(".product-modal__favorite");
    if (favoriteButton) {
      const isFavorited = favoriteItems.some((item) => String(item.id) === String(product.id));
      favoriteButton.classList.toggle("favorited", isFavorited);

      favoriteButton.replaceWith(favoriteButton.cloneNode(true));
      const newFavoriteButton = productModal.querySelector(".product-modal__favorite");

      newFavoriteButton.addEventListener("click", () => {
        $.post("/ajax/favorites.php", { action: "toggle", id: product.id }, (res) => {
          if (res && res.auth) {
            loadFavorites();
            const added = res.ids.map(String).includes(String(product.id));
            newFavoriteButton.classList.toggle("favorited", added);
          } else {
            closeProductModal();
            document.querySelector(".modal-wrapper")?.classList.add("modal-wrapper--active");
            const loginModal = document.getElementById("modal-login");
            if (loginModal) {
              loginModal.classList.remove("modal--hidden");
              loginModal.classList.add("modal--show");
            }
          }
        }, "json");
      });
    }
  }

  // Закрытие модального окна
  function closeProductModal() {
    const productModal = document.querySelector(".product-modal");
    if (!productModal) return;

    productModal.classList.remove("product-modal--show");
    setTimeout(() => {
      productModal.classList.add("product-modal--hidden");
    }, 400);
  }

  // Обработчик кнопок покупки в слайдере
  document.querySelectorAll(".slider__button").forEach((buyButton) => {
  buyButton.addEventListener("click", function (event) {
    event.stopPropagation();

    const sliderItem = buyButton.closest(".slider__item");
    const imageElement = sliderItem.querySelector(".slider__image");

    const product = {
      name: sliderItem.querySelector(".slider__title").textContent.trim(),
      price: sliderItem.querySelector(".slider__price").textContent.trim(),
      color_indicator: "",
      image: imageElement ? imageElement.src : "",
      quantity: 1,
      id: buyButton.dataset.productId,
    };

    addToCartWithAnimation(product, imageElement);
  });
});

  // Обработчик для открытия модального окна при клике на изображение в слайдере
  document.querySelectorAll(".slider__image").forEach((sliderImage, index) => {
    sliderImage.addEventListener("click", function (event) {
      event.stopPropagation();

      const sliderItem = sliderImage.closest(".slider__item");
      const sliderTitle = sliderItem.querySelector(".slider__title");
      const titleColor = window.getComputedStyle(sliderTitle).color;
      const realId = sliderItem.querySelector(".slider__button")?.dataset.productId;

      const product = {
        id: realId,
        image: sliderImage.src,
        name: sliderItem.querySelector(".slider__title").textContent.trim(),
        title: sliderItem.querySelector(".slider__title").textContent,
        description: sliderItem.querySelector(".slider__description").textContent,
        price: sliderItem.querySelector(".slider__price").textContent.trim(),
        backgroundColor: window.getComputedStyle(sliderItem).backgroundColor,
        titleColor: titleColor,
        color_indicator: "", // Если применимо
      };
      if (index === 0) {
        product.backgroundColor = "#AE97E8";
      }
      // Загружаем модалку через AJAX
      ensureModalLoaded(product.id || product.name, () => {
        openProductModal(product);
      });
    });
  });

  // Функция для открытия модального окна на мобильных устройствах
  function openMobileModal(category) {
    currentCategory = category;

    ensureModalLoaded(() => {
        const mobileModal = document.getElementById("productMobileModal");

        if (mobileModal) {
            mobileModal.classList.add("active");
            initializeMobileFilters();
            loadMobileProducts();
        }
    });
    }

    // Инициализация мобильных фильтров
    function initializeMobileFilters() {
        const category = window.BITRIX_CATEGORY_DATA?.[currentCategory];
        const minInput = document.getElementById("mobile-price-min");
        const maxInput = document.getElementById("mobile-price-max");
        const colorsContainer = document.getElementById("mobile-filter-colors");

        if (!category || !minInput || !maxInput || !colorsContainer) return;

        minInput.value = category.min_price;
        maxInput.value = category.max_price;

        colorsContainer.innerHTML = "";

        category.colors.forEach(color => {
            const label = document.createElement("label");
            label.className = "mobile-filters__color";

            const checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.className = "mobile-filter-checkbox";
            checkbox.value = color.name;

            const name = document.createElement("span");
            name.textContent = color.name;

            const count = document.createElement("small");
            count.textContent = `(${color.count})`;

            label.append(checkbox, name, count);
            colorsContainer.appendChild(label);
        });

        document.getElementById("mobile-filter-button").addEventListener("click", () => {
            document.getElementById("mobile-filters-panel").classList.toggle("active");
        });

        minInput.addEventListener("change", loadMobileProducts);
        maxInput.addEventListener("change", loadMobileProducts);
        colorsContainer.addEventListener("change", loadMobileProducts);
    }

    // Загрузка товаров мобильного каталога
    function loadMobileProducts() {
        const mobileModalList = document.getElementById("productListMobile");
        if (!mobileModalList) return;

        const minPrice = Number(document.getElementById("mobile-price-min").value) || 0;
        const maxPrice = Number(document.getElementById("mobile-price-max").value) || Infinity;

        const selectedColors = [
            ...document.querySelectorAll(".mobile-filter-checkbox:checked")
        ].map(checkbox => checkbox.value);

        const productsToLoad = (productsData[currentCategory] || []).filter(product => {
            const price = Number(product.price.replace(/\D/g, ""));

            return price >= minPrice &&
                price <= maxPrice &&
                (!selectedColors.length || selectedColors.includes(product.color));
        });

        mobileModalList.innerHTML = "";

        if (!productsToLoad.length) {
            mobileModalList.textContent = "Товары не найдены";
            return;
        }

        productsToLoad.forEach(product => {
            const priceWithoutCurrency = product.price.replace("₽", "").trim();

            const productHTML = `
                <div class="product-mobile-item" data-name="${product.name}" style="cursor: pointer;">
                    <div class="product-mobile__image-wrapper">
                        <img src="${product.image}" alt="${product.name}" class="product-mobile__image" />
                    </div>
                    <div class="product-mobile__content">
                        <div class="product-mobile__header">
                            <div class="product-mobile__details">
                                <div class="product-mobile__name-wrapper">
                                    <div class="product-mobile__color-indicator" style="background-color: ${product.color_indicator};"></div>
                                    <p class="product-mobile__name">${product.name}</p>
                                </div>
                                <p class="product-mobile__type">${product.category}</p>
                            </div>
                        </div>
                        <div class="line"></div>
                        <div class="product-mobile__footer">
                            <p class="price product-mobile__price">
                                ${priceWithoutCurrency}
                                <span class="currency product-mobile__currency">₽</span>
                            </p>
                            <button class="product-mobile__button">
                                <div class='icon'></div>
                                Купить
                            </button>
                        </div>
                    </div>
                </div>
            `;

            mobileModalList.innerHTML += productHTML;
        });

        const mobileItems = mobileModalList.querySelectorAll(".product-mobile-item");

        mobileItems.forEach((item, idx) => {
            item.addEventListener("click", e => {
                if (e.target.closest(".product-mobile__button")) return;

                document.getElementById("productMobileModal").classList.remove("active");

                const product = productsToLoad[idx];

                const modalProduct = {
                    id: product.name,
                    image: product.image,
                    name: product.name,
                    title: product.name,
                    description: product.description,
                    price: product.price,
                    backgroundColor: "#AE97E8",
                    titleColor: "#cbb6ff",
                    color_indicator: product.color_indicator,
                };

                ensureModalLoaded(product.id || product.name, () => {
                    openProductModal(modalProduct);
                });
            });
        });

        addMobileBuyButtonListeners();
    }

  // Функция для добавления обработчиков на кнопки покупки в мобильном модальном окне
  function addMobileBuyButtonListeners() {
    const mobileBuyButtons = document.querySelectorAll(".product-mobile__button");

    mobileBuyButtons.forEach((button) => {
      button.addEventListener("click", function () {
        const productItem = button.closest(".product-mobile-item");
        const product = {
          name: productItem.querySelector(".product-mobile__name").textContent.trim(),
          price: productItem.querySelector(".product-mobile__price").textContent.trim(),
          color_indicator: productItem.querySelector(".product-mobile__color-indicator").style
            .backgroundColor,
          image: productItem.querySelector(".product-mobile__image").src,
          quantity: 1,
        };

        const imageElement = productItem.querySelector(".product-mobile__image");

        // Добавляем товар в корзину с анимацией
        addToCartWithAnimation(product, imageElement);
      });
    });
  }

  document.addEventListener("click", (e) => {
    const searchModalItem = e.target.closest(".js-search-modal-item");
    if (searchModalItem) {
      const overlay = document.querySelector(".search-overlay");
      if (overlay) {
        overlay.classList.remove("active");
        overlay.style.display = "none";
      }

      const product = {
        id: searchModalItem.dataset.id,
        name: searchModalItem.dataset.name,
        image: searchModalItem.dataset.image,
        description: searchModalItem.dataset.description,
        price: searchModalItem.dataset.price,
        color_indicator: searchModalItem.dataset.color
      };

      ensureModalLoaded(product.id, () => {
        openProductModal({
          ...product,
          title: product.name,
          backgroundColor: "#AE97E8",
          titleColor: "#cbb6ff"
        });
      });
      return;
    }

    const searchCard = e.target.closest(".search-page__card");
    if (searchCard && !e.target.closest(".buy-button")) {
      const product = {
        id: searchCard.dataset.productId,
        name: searchCard.dataset.name,
        image: searchCard.dataset.image,
        description: searchCard.dataset.description,
        price: searchCard.dataset.price,
        color_indicator: searchCard.dataset.color
      };

      ensureModalLoaded(product.id, () => {
        openProductModal({
          ...product,
          title: product.name,
          backgroundColor: "#AE97E8",
          titleColor: "#cbb6ff"
        });
      });
    }
  });
}