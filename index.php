<?
require($_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php');
$APPLICATION->SetTitle('Главная');

// Динамическая загрузка данных каталога из Битрикса:
//  1. $arCategoryData - данные разделов (названия, картинки, счетчики товаров в разделе).
//  2. $arProductsData - массив товаров, сгруппированных по ключам категорий.
//  3. $arrProductsById - массив [ID товара => данные] для быстрого поиска (используется в слайдере)

$arCategoryData = [];
$arProductsData = [];
$arProductsById = [];

// id инфоблока Товары
$iBlockId = 7;

$dbSections = CIBlockSection::GetList(
    array("SORT" => "ASC"), 
    array("IBLOCK_ID" => $iBlockId, 'ACTIVE' => 'Y'), 
    true, // количество элементов
    array("ID", "NAME", "CODE", "PICTURE", "ELEMENT_CNT")
);

while($arSection = $dbSections->GetNext()) {
    // если символьный код раздела не задан, берем ID
    $catKey = !empty($arSection['CODE']) ? $arSection['CODE'] : $arSection['ID'];
    
    $arCategoryData[$catKey] = [
        "id"    => $arSection['ID'],
        "name"  => $arSection['NAME'],
        "image" => $arSection['PICTURE'] ? CFile::GetPath($arSection['PICTURE']) : (SITE_TEMPLATE_PATH . "/assets/images/no-image.png"),
        "count" => $arSection['ELEMENT_CNT'],
        "min_price" => null, // вычисляется в цикле товаров
        "max_price" => null, // вычисляется в цикле товаров
        "colors"    => [] // пример ['Золотой' => ['name' => 'Золотой', 'hex' => '#9381D8', 'count' => 2]]
    ];
}

// цикл по каждой категории для загрузки отдельных товаров
foreach($arCategoryData as $catKey => $catInfo) {
    $sectionId = $catInfo['id'];

    $items = CIBlockElement::GetList(
        array('NAME' => 'ASC'),
        array('IBLOCK_ID' => $iBlockId, 'IBLOCK_SECTION_ID' => $sectionId, 'ACTIVE' => 'Y'),
        false, 
        false,
        array('ID', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'PROPERTY_HEX', 'PREVIEW_TEXT', 'PROPERTY_ART', 'PROPERTY_COLOR', 'PROPERTY_HEIGHT')
    );

    while($ob = $items->GetNext()) {
        global $USER;
        // текущая цена с учетом скидок для данного пользователя
        $arPrice = CCatalogProduct::GetOptimalPrice($ob['ID'], 1, $USER->GetUserGroupArray());
        $priceNum = $arPrice['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0;

        // min/max цена категории для ползунка в filters.js
        if ($arCategoryData[$catKey]['min_price'] === null || $priceNum < $arCategoryData[$catKey]['min_price']) {
          $arCategoryData[$catKey]['min_price'] = $priceNum;
        }
        if ($arCategoryData[$catKey]['max_price'] === null || $priceNum > $arCategoryData[$catKey]['max_price']) {
          $arCategoryData[$catKey]['max_price'] = $priceNum;
        }

        // цвета в категориях для чекбоксов фильтра ['Золотой' => ['name' => 'Золотой', 'hex' => '#9381D8', 'count' => 2]]
        $colorName = trim((string)($ob['PROPERTY_COLOR_VALUE'] ?? 'Белый'));
        $colorHex = trim((string)($ob['PROPERTY_HEX_VALUE'] ?? '#FFFFFF'));
        if (!isset($arCategoryData[$catKey]['colors'][$colorName])) {
          $arCategoryData[$catKey]['colors'][$colorName] = [
              "name"  => $colorName,
              "hex"   => $colorHex,
              "count" => 0
          ];
        }
        $arCategoryData[$catKey]['colors'][$colorName]['count']++;

        // все данные товара
        $productItem = [
            "id"              => (int)$ob['ID'],
            "name"            => $ob['NAME'],
            "category"        => $arCategoryData[$catKey]['name'],
            "article"         => $ob['PROPERTY_ART_VALUE'] ?? '',
            "description"     => $ob['PREVIEW_TEXT'],
            "price"           => number_format($priceNum, 0, '', ' '),
            "color_indicator" => $ob['PROPERTY_HEX_VALUE'] ?? '#FFFFFF',
            "color"           => $ob['PROPERTY_COLOR_VALUE'] ?? 'Белый',
            "height"          => $ob['PROPERTY_HEIGHT_VALUE'] ?? '',
            "image"           => $ob['PREVIEW_PICTURE'] ? CFile::GetPath($ob['PREVIEW_PICTURE']) : (SITE_TEMPLATE_PATH . "/assets/images/no-image.png")
        ];

        $arProductsData[$catKey][] = $productItem;
        $arProductsById[(int)$ob['ID']] = $productItem;

    }
    // преобразуем массив цветов в индексный массив для удобного перебора в JS
    $arCategoryData[$catKey]['colors'] = array_values($arCategoryData[$catKey]['colors']);
}
?>

<!-- записываем собранные PHP-массивы в глобальную область видимости браузера -->
<script>
    window.BITRIX_PRODUCTS_DATA = <?=json_encode($arProductsData, JSON_UNESCAPED_UNICODE);?>;
    window.BITRIX_CATEGORY_DATA = <?=json_encode($arCategoryData, JSON_UNESCAPED_UNICODE);?>;
</script>

  <!-- MAIN -->
  <main class="main-content">
    <!-- SLIDER -->
    <section class="slider section-container">
      <!-- SLIDER ITEMS -->
      <?
      // запрашиваем элементы ИБ банер на главной
      $bannerIBlockId = 8;
      $Ar_banner = [];
      $items = CIBlockElement::GetList(
        array('NAME' => 'ASC'),
        ['IBLOCK_ID' => $bannerIBlockId, 'ACTIVE' => 'Y'],
        false, 
        false,
        array('PROPERTY_PRODUCT')
      );
      while($item = $items->GetNext()) {$Ar_banner[] = $item;}
      $totalSlides = count($Ar_banner);

      foreach ($Ar_banner as $index => $banner){
        // берем id товара который хотим видеть на слайдере из ИБ банер на главной и получаем товар из массива $arProductsById
        $product = $arProductsById[(int)$banner['PROPERTY_PRODUCT_VALUE']] ?? null;
        if (!$product) continue;
        $num = $index + 1;?>

        <div class="slider__item slider__item--color-<?= $num ?><?= $num === 1 ? ' slider__item--expanded' : '' ?>" data-slide="<?= $num ?>">
          <div class="slider__content">
            <img class="slider__image slider__image--<?= $num ?>" src="<?= $product['image'] ?>" alt="<?= $product['name'] ?>" />
            <div class="slider__title--wrapper">
              <div class="slider__badge">Товар дня</div>
              <h2 class="slider__title"><?= $product['name'] ?></h2>
            </div>
            <div class="slider__details">
              <div class="slider__subtitle--wrapper">
                <h3 class="slider__subtitle"><?= $product['category'] ?></h3>
              </div>
              <div class="slider__description--wrapper">
                <p class="slider__description">
                  <?= $product['description'] ?>
                </p>
                <p class="slider__description--secondary">
                  <?= $product['description'] ?>
                </p>
              </div>
              <div class="slider__description--bottom-line"></div>
              <div class="slider__price--wrapper">
                <p class="price slider__price">
                  <?= $product['price'] ?>
                  <span class="currency slider__currency">₽</span>
                </p>
              </div>
            </div>
            <div class="slider__label">
              <span><?= $product['name'] ?></span>
              <span class="number"><?= str_pad((string)$num, 2, '0', STR_PAD_LEFT) ?></span>
            </div>
            <button class="slider__button" data-product-id="<?= $product['id'] ?>">
              <div class="ellipse ellipse-1"></div>
              <div class="ellipse ellipse-2"></div>
              <div class="text">Купить</div>
            </button>
          </div>
        </div>
      <?}?>
      <div class="slide-number-display">
        <span class="slide-number">01</span>
        <span class="separator"></span>
        <span class="slide-number"><?= str_pad((string)$totalSlides, 2, '0', STR_PAD_LEFT) ?></span>
      </div>
    </section>

    <section class="categories section-container" id="catalog">
      <h2 class="categories__title">КАТЕГОРИИ</h2>
      <div class="categories__list">

        <!--  карточки разделов из $arCategoryData -->
        <? foreach ($arCategoryData as $key => $arCategory) { ?>
            <div class="categories__item" data-category="<?= $key ?>">
            <div class="categories__badge">
                <div class="categories__badge-wrapper">
                <span class="categories__badge-number"><?= $arCategory['count'] ?? 0 ?></span>
                <span class="categories__badge-text">шт</span>
                </div>
            </div>
            <div class="categories__content">
                <p class="categories__name"><?= $arCategory['name'] ?? '' ?></p>
                <img class="categories__image" src="<?= $arCategory['image'] ?? '' ?>" alt="">
                <div class="categories__inscription"></div>
                <button class="categories__button"></button>
            </div>
            </div>
        <? } ?>

      </div>

      <!-- изначально скрыта через CSS -->
      <div class="products-section" id="products-section">
        <!-- шапка с фильтрами -->
        <div class="products-section__header">
          <!-- кнопка фильтра -->
          <button id="filter-button" class="filter-button">
            <div class="icon"></div>
            <span>Фильтры</span>
          </button>
          <!-- фильтр -->
          <div class="filters">
            <div class="filters__section filters__section--price">
              <h3 class="filters__title">Цена</h3>
              <div class="filters__input-range">
                <input type="text" id="price-min" class="filters__input" value="от 67 000">
                <input type="text" id="price-max" class="filters__input" value="до 521 000">
              </div>
              <div class="filters__slider-container">
                <canvas class="filters__slider" id="price-slider" width="280" height="50"></canvas>
                <span id="filter-slider-min-value">67 000</span>
                <span id="filter-slider-max-value">521 000</span>
              </div>
            </div>

            <div class="filters__section filters__section--color">
              <h3 class="filters__title">Цвета</h3>
              <div class="filters__color-options">
                <?php
                  $firstCategory = reset($arCategoryData);

                  if (!empty($firstCategory['colors'])):
                    foreach ($firstCategory['colors'] as $color):
                ?>
                    <label class="filters__color-option">
                        <input type="checkbox" class="filters__checkbox" value="<?= $color['name'] ?>">
                        <span class="filters__checkbox-label"> <?= $color['name'] ?> </span>
                        <span class="filters__color-count"> (<?= (int)$color['count'] ?>) </span>
                    </label>
                <?php
                  endforeach;
                  endif;
                ?>
              </div>
            </div>
          </div>
          <!-- количество продуктов -->
          <div class="products-section__items-count">НЕТ ПОЗИЦИЙ В КАТЕГОРИИ</div>
        </div>
        <!-- список продуктов здесь пустой -->
        <!-- заполняется через AJAX при клике на любую категорию -->
        <div class="products-list" id="products-list">
        </div>
        <!-- кнопка "Загрузить ещё" -->
        <div class="products-section__footer">
          <button class="load-more-button" id="load-more">
            <span>Загрузить ещё</span>
            <div class="icon"></div>
          </button>
        </div>
      </div>
    </section>

    <section class="banner">
      <div class="banner__strip banner__strip--top">
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
      </div>
      <div class="banner__strip banner__strip--bottom">
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
        <span>CREATING A GREAT ART</span>
      </div>
    </section>

    <!-- блог через включаемые области -->
    <?$APPLICATION->IncludeComponent("bitrix:main.include", "", Array(
      "AREA_FILE_SHOW" => "file",
      "AREA_FILE_SUFFIX" => "test",
      "AREA_FILE_RECURSIVE" => "Y",
      "PATH" => SITE_TEMPLATE_PATH."/include/news.php"
    ));?>
  </main>
<?
require($_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php');
?>