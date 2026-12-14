<?
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

// id инфоблока Товары
$iBlockId = 7;

$productId = $_GET['id'] ?? '';
$arProduct = [];

if (!empty($productId) && CModule::IncludeModule('iblock')) {
    $arFilter = ['IBLOCK_ID' => $iBlockId, 'ACTIVE' => 'Y'];

    // гибкий поиск: если передано число — ищем по ID, если строка — по точному названию NAME
    if (is_numeric($productId)) {
        $arFilter['ID'] = $productId;
    } else {
        $arFilter['NAME'] = $productId;
    }

    // выбираем элемент
    $res = CIBlockElement::GetList([], $arFilter, false, false, [
        'ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 
        'PROPERTY_ART', 'PROPERTY_COLOR', 'PROPERTY_HEX', 'PROPERTY_HEIGHT'
    ]);

    if ($ob = $res->GetNext()) {
        // нормализуем HEX-код цвета (добавляем '#', если не указан)
        $hex = trim($ob['PROPERTY_HEX_VALUE'] ?? '');
        if ($hex === '') {$hex = '#FFFFFF';} 
        elseif ($hex[0] !== '#') {$hex = '#' . $hex;}
        global $USER;
        $arPrice = CCatalogProduct::GetOptimalPrice($ob['ID'], 1, $USER->GetUserGroupArray());
        $arProduct = [
            "name"        => $ob['NAME'],
            "article"     => $ob['PROPERTY_ART_VALUE'] ?? '',
            "description" => $ob['PREVIEW_TEXT'] ?? '',
            "price" => number_format($arPrice['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0, 0, '', ' '),
            "color"       => $ob['PROPERTY_COLOR_VALUE'] ?? '',
            "color_hex"   => $hex,
            "height"      => $ob['PROPERTY_HEIGHT_VALUE'] ?? '',
            "image"       => $ob['PREVIEW_PICTURE'] ? CFile::GetPath($ob['PREVIEW_PICTURE']) : "/bitrix/templates/dev_test/assets/images/no-image.png"
        ];
    }
}
?>

<!-- PRODUCT MODAL -->
  <div class="product-modal product-modal--hidden">
    <div class="product-modal__content">
      <button class="product-modal__close"><span>Закрыть</span></button>

      <!-- Header модального окна -->
      <div class="product-modal__header">
        <div class="product-modal__header-left">
          <h3 class="product-modal__article">Арт. <?= $arProduct['article'] ?></h3>
          <div class="product-modal__color-name">
            <span class="product-modal__color-label">ЦВЕТ:</span>
            <div class="product-modal__color-indicator" style="background-color: <?= $arProduct['color_hex'] ?>;"><span><?= $arProduct['color'] ?></span></div>
          </div>
        </div>
        <div class="product-modal__header-right">
          <div class="product-modal__favorite"></div>
          <div class="product-modal__dimensions">Высота: <span><?= $arProduct['height'] ?> см</span></div>
        </div>
      </div>

      <!-- Основное изображение -->
      <img src="<?= $arProduct['image'] ?>" alt="" class="product-modal__image" />

      <!-- Заголовок товара -->
      <h2 class="product-modal__title"></h2>

      <!-- Footer модального окна -->
      <div class="product-modal__footer">
        <p class="product-modal__description"></p>
        <div class="product-modal__info">
          <span class="product-modal__brand"><?= $arProduct['name'] ?></span>
          <p class="product-modal__price-wrapper">
            <span class="price product-modal__price"></span>
            <span class="currency product-modal__currency">₽</span>
          </p>
        </div>
        <button class="product-modal__buy-button">
          <div class="buy-button--wrapper">
            <div class="icon"></div>
            <span class="buy-button__text">Купить</span>
          </div>
        </button>
      </div>
    </div>
  </div>

  <!-- MOBILE PRODUCT MODAL -->
  <div class="product-mobile-modal" id="productMobileModal">
      <div class="product-mobile-modal__header">
          <button class="product-mobile-modal__close" id="productMobileCloseModal"></button>
      </div>

      <div class="mobile-filters">
          <button type="button" class="mobile-filters__button" id="mobile-filter-button">
              Фильтры
          </button>

          <div class="mobile-filters__panel" id="mobile-filters-panel">
              <div class="mobile-filters__price">
                  <h3>Цена</h3>
                  <input type="number" id="mobile-price-min" placeholder="Цена от">
                  <input type="number" id="mobile-price-max" placeholder="Цена до">
              </div>

              <div class="mobile-filters__colors">
                  <h3>Цвета</h3>
                  <div id="mobile-filter-colors"></div>
              </div>
          </div>
      </div>

      <div class="product-mobile-modal__list" id="productListMobile"></div>
  </div>