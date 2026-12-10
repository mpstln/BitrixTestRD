<?
  require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
  global $USER; 
?>

<!DOCTYPE html>
<html lang="Ru">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Elfen Lied - Product Page</title>
  <link rel="stylesheet" href="<?= SITE_TEMPLATE_PATH ?>/assets/css/main.css" />
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
  <meta name="robots" content="noindex, nofollow" />

  <?= $APPLICATION->ShowHead() ?>
</head>
<?= $APPLICATION->ShowPanel() ?>
<? 
CModule::IncludeModule('iblock'); 
CModule::includeModule('catalog');
?>
<body class="page">
  <!-- HEADER -->
  <header class="header">
    <!--   Основной контейнер для шапки -->
    <div class="header__container">
      <!--  контейнер для логотипа и 2 секций  -->
      <div class="header__main">
        <div class="header__logo">
          <a href="/">Elfen lied</a>
        </div>
        <nav class="header__nav">
          <div class="header__section">
            <a href="/#catalog" class="header__link">
              <img src="<?= SITE_TEMPLATE_PATH ?>/assets/icons/menu.svg" alt="Каталог" class="header__icon" />Каталог
            </a>
          </div>
          <div class="header__section">
            <a href="/#blog" class="header__link">Блог</a>
            <a href="#" class="header__link">Контакты</a>
          </div>
        </nav>
      </div>
      <!--  контейнер для 2 секций  -->
      <nav class="header__nav--second">
        <div class="header__section">
          <a href="#" class="header__link" id="header__link--search">
            <img src="<?= SITE_TEMPLATE_PATH ?>/assets/icons/search.svg" alt="" class="header__icon" />
            <span>Поиск</span>
          </a>
        </div>
        <div class="header__section">
          <div class="header__link--wrapper">
            <a href="#" class="header__link" id="header__favorites">
              <img src="<?= SITE_TEMPLATE_PATH ?>/assets/icons/favorites.svg" alt="Избранное" class="header__icon" />
            </a>
            <?php if ($USER->IsAuthorized()): ?>
              <form method="post" action="/ajax/logout_handler.php" class="header__logout-form">
                  <?= bitrix_sessid_post() ?>
                  <button type="submit" class="header__link header__logout">
                      Выйти
                  </button>
              </form>
          <?php else: ?>
            <a href="#" class="header__link" id="header__profile">
                <img src="<?= SITE_TEMPLATE_PATH ?>/assets/icons/profile.svg" alt="Вход" class="header__icon" />
            </a>
          <?php endif; ?>
            <a href="#" class="header__link" id="header__cart">
              <img src="<?= SITE_TEMPLATE_PATH ?>/assets/icons/basket.svg" alt="Корзина" class="header__icon" />
            </a>
            <a href="#" class="header__link">
              <img src="<?= SITE_TEMPLATE_PATH ?>/assets/icons/phone.svg" alt="Телефон" class="header__icon">
            </a>
          </div>
        </div>
      </nav>
    </div>

    <!-- MODAL WRAPPER -->
    <div class="modal-wrapper">
      <!-- Cart Modal -->
      <div id="modal-cart" class="modal modal--hidden">
        <div class="modal__overlay"></div>
        <div class="modal__content">
          <span class="modal__title">Ваша корзина</span>
          <button class="modal__close"></button>

          <div class="title-empty-message">
            Корзина пуста
          </div>
          <!-- start cart list -->
          <div class="cart__list">
          </div>
          <!-- end cart list -->
          <!-- cart footer -->
          <div class="cart__footer">
            <div class="cart__total-wrapper">
              <span class="cart__total-text">ИТОГО:</span>
              <span class="price cart__total-amount">
                450 000
                <span class="currency cart__total-currency">₽</span>
              </span>
            </div>
            <button class="cart__checkout-button">Оформить</button>
          </div>
          <!-- end cart footer -->
        </div>
      </div>

      <!-- Favorites Modal -->
      <div id="modal-favorites" class="modal modal--hidden">
        <div class="modal__overlay"></div>
        <div class="modal__content">
          <button class="modal__close"></button>
          <h2 class="modal__title">Товары в избранном</h2>
          <div class="title-empty-message">Список пуст</div>

          <div class="favorites__list">

          </div>
        </div>
      </div>

      <!-- Login Modal -->
      <div id="modal-login" class="modal modal--hidden">
        <div class="modal__overlay"></div>
        <div class="modal__content">
          <button class="modal__close"></button>
          <h2 class="modal__title">Вход</h2>
          <form id="login-form" class="modal__form" novalidate>
            <div class="input-wrapper">
              <label class="modal__label" for="email">E-MAIL</label>
              <input class="modal__field" type="email" id="email" name="email" placeholder=" " />
            </div>
            <div class="input-wrapper last-input-wrapper">
              <label class="modal__label" for="password">ПАРОЛЬ</label>
              <input class="modal__field" type="password" id="password" name="password" placeholder=" " />
            </div>
            <button type="submit" class="modal__submit modal__submit--login">Войти</button>
            <div class="modal__switch modal__switch--login">
              <span>НЕТ АККАУНТА?</span>
              <a href="#" id="switch-to-registration">Регистрация</a>
            </div>
          </form>
        </div>
      </div>

      <!-- Registration Modal -->
      <div id="modal-registration" class="modal modal--hidden">
        <div class="modal__overlay"></div>
        <div class="modal__content">
          <button class="modal__close"></button>
          <h2 class="modal__title">Регистрация</h2>
          <form id="registration-form" class="modal__form" novalidate>
            <div class="input-wrapper">
              <label class="modal__label" for="reg-email">E-MAIL</label>
              <input class="modal__field" type="email" id="reg-email" name="reg-email" />
            </div>
            <div class="input-wrapper">
              <label class="modal__label" for="reg-password">ПАРОЛЬ</label>
              <input class="modal__field" type="password" id="reg-password" name="reg-password" />
            </div>
            <div class="input-wrapper last-input-wrapper">
              <label class="modal__label" for="confirm-password">ПОВТОРИТЕ ПАРОЛЬ</label>
              <input class="modal__field" type="password" id="confirm-password" name="confirm-password" />
            </div>
            <button type="submit" class="modal__submit modal__submit--registration">Регистрация</button>
            <div class="modal__switch modal__switch--registration">
              <a href="#" id="switch-to-login">Вход</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </header>

	