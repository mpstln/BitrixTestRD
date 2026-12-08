<?
require($_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php');
$APPLICATION->SetTitle('Главная');

// Динамическая загрузка данных каталога из Битрикса:
//  1. $arCategoryData - данные разделов (названия, картинки, счетчики товаров в разделе).
//  2. $arProductsData - массив товаров, сгруппированных по ключам категорий.

$arCategoryData = [];
$arProductsData = [];

// id инфоблока Товары
$iBlockId = 7;

$dbSections = CIBlockSection::GetList(
    array("SORT" => "ASC"), 
    array("IBLOCK_ID" => $iBlockId, 'ACTIVE' => 'Y'), 
    true, 
    array("ID", "NAME", "CODE", "PICTURE", "ELEMENT_CNT")
);

while($arSection = $dbSections->GetNext()) {
    $catKey = !empty($arSection['CODE']) ? $arSection['CODE'] : $arSection['ID'];
    
    $arCategoryData[$catKey] = [
        "id"    => $arSection['ID'],
        "name"  => $arSection['NAME'],
        "image" => $arSection['PICTURE'] ? CFile::GetPath($arSection['PICTURE']) : (SITE_TEMPLATE_PATH . "/assets/images/no-image.png"),
        "count" => $arSection['ELEMENT_CNT'],
        "min_price" => null,
        "max_price" => null,
        "colors"    => []
    ];
}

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
        $priceData = CPrice::GetBasePrice($ob['ID']);
        $priceNum = $priceData['PRICE'] ?? 0;

        // min/max цена категории
        if ($arCategoryData[$catKey]['min_price'] === null || $priceNum < $arCategoryData[$catKey]['min_price']) {
          $arCategoryData[$catKey]['min_price'] = $priceNum;
        }
        if ($arCategoryData[$catKey]['max_price'] === null || $priceNum > $arCategoryData[$catKey]['max_price']) {
          $arCategoryData[$catKey]['max_price'] = $priceNum;
        }

        // цвета в категориях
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

        $arProductsData[$catKey][] = [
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
    }
    $arCategoryData[$catKey]['colors'] = array_values($arCategoryData[$catKey]['colors']);
}
?>

<script>
    window.BITRIX_PRODUCTS_DATA = <?=json_encode($arProductsData, JSON_UNESCAPED_UNICODE);?>;
    window.BITRIX_CATEGORY_DATA = <?=json_encode($arCategoryData, JSON_UNESCAPED_UNICODE);?>;
</script>

  <!-- SEARCH OVERLAY -->
  <div class="search-overlay">
    <div class="search-bar">
      <button class="search-bar__disabled-btn"></button>
      <input type="text" placeholder="Поиск..." class="search-bar__input">
      <button class="search-bar__close"></button>
    </div>
  </div>

  <!-- MAIN -->
  <main class="main-content">
    <!-- SLIDER -->
    <section class="slider section-container">
      <!-- SLIDER ITEM 1 -->
      <div class="slider__item slider__item--color-1 slider__item--expanded" data-slide="1">
        <div class="slider__content">
          <img class="slider__image slider__image--1" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/lamp.png" />
          <div class="slider__title--wrapper">
            <div class="slider__badge">Товар дня</div>
            <h2 class="slider__title">Benjamin Moore</h2>
          </div>
          <div class="slider__details">
            <div class="slider__subtitle--wrapper">
              <h3 class="slider__subtitle">Светильник</h3>
            </div>
            <div class="slider__description--wrapper">
              <p class="slider__description">
                Функциональная дизайнерская лампа для создания максимально
                комфортного освещения
              </p>
              <p class="slider__description--secondary">
                Функциональная дизайнерская лампа для создания максимально
                комфортного освещения
              </p>
            </div>
            <div class="slider__description--bottom-line"></div>
            <div class="slider__price--wrapper">
              <p class="price slider__price">
                150 000
                <span class="currency slider__currency">₽</span>
              </p>
            </div>
          </div>
          <div class="slider__label">
            <span>Слайд</span>
            <span class="number">01</span>
          </div>
          <button class="slider__button">
            <div class="ellipse ellipse-1"></div>
            <div class="ellipse ellipse-2"></div>
            <div class="text">Купить</div>
          </button>
        </div>
      </div>
      <!-- SLIDER ITEM 2 -->
      <div class="slider__item slider__item--color-2" data-slide="2">
        <div class="slider__content">
          <img class="slider__image slider__image--2" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/chair.png" />
          <div class="slider__title--wrapper">
            <div class="slider__badge">Товар дня</div>
            <h2 class="slider__title">Paint Here Glory</h2>
          </div>
          <div class="slider__details">
            <div class="slider__subtitle--wrapper">
              <h3 class="slider__subtitle">Кресло</h3>
            </div>
            <div class="slider__description--wrapper">
              <p class="slider__description">
                Функциональная дизайнерская лампа для создания максимально
                комфортного освещения
              </p>
              <p class="slider__description--secondary">
                Функциональная дизайнерская лампа для создания максимально
                комфортного освещения
              </p>
            </div>
            <div class="slider__description--bottom-line"></div>
            <div class="slider__price--wrapper">
              <p class="price slider__price">
                120 000
                <span class="currency slider__currency">₽</span>
                </span>
            </div>
          </div>
          <div class="slider__label">
            <span>Слайд</span>
            <span class="number">02</span>
          </div>
          <button class="slider__button">
            <div class="ellipse ellipse-1"></div>
            <div class="ellipse ellipse-2"></div>
            <div class="text">Купить</div>
          </button>
        </div>
      </div>
      <!-- SLIDER ITEM 3 -->
      <div class="slider__item slider__item--color-3" data-slide="3">
        <div class="slider__content">
          <img class="slider__image slider__image--3" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/table.png" />
          <div class="slider__title--wrapper">
            <div class="slider__badge">Товар дня</div>
            <h2 class="slider__title">Benjamin Moore</h2>
          </div>
          <div class="slider__details">
            <div class="slider__subtitle--wrapper">
              <h3 class="slider__subtitle">Стол</h3>
            </div>
            <div class="slider__description--wrapper">
              <p class="slider__description">
                Функциональная дизайнерская лампа для создания максимально
                комфортного освещения
              </p>
              <p class="slider__description--secondary">
                Функциональная дизайнерская лампа для создания максимально
                комфортного освещения
              </p>
            </div>
            <div class="slider__description--bottom-line"></div>
            <div class="slider__price--wrapper">
              <p class="price slider__price">
                235 000
                <span class="currency slider__currency">₽</span>
              </p>
            </div>
          </div>
          <div class="slider__label">
            <span>Слайд</span>
            <span class="number">03</span>
          </div>
          <button class="slider__button">
            <div class="ellipse ellipse-1"></div>
            <div class="ellipse ellipse-2"></div>
            <div class="text">Купить</div>
          </button>
        </div>
      </div>
      <div class="slide-number-display">
        <span class="slide-number">01</span>
        <span class="separator"></span>
        <span class="slide-number">03</span>
      </div>
    </section>

    <section class="categories section-container">
      <h2 class="categories__title">КАТЕГОРИИ</h2>
      <div class="categories__list">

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
                        <input type="checkbox" class="filters__checkbox" value="<?= htmlspecialcharsbx($color['name']) ?>">
                        <span class="filters__checkbox-label"> <?= htmlspecialcharsbx($color['name']) ?> </span>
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
        <!-- список продуктов -->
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

    <section class="blog-slider section-container" id="blog">
      <!-- Header with Pagination and Page Numbers -->
      <div class="blog-slider__header">
        <!-- Pagination Dots -->
        <div class="blog-slider__pagination">
          <div class="blog-slider__dots">
          </div>
        </div>

        <h2 class="blog-slider__section-title">БЛОГ</h2>

        <!-- Page Numbers -->
        <div class="blog-slider__page-numbers">
          <span>02</span>
          <div class="line"></div>
          <span>04</span>
        </div>
      </div>

      <!-- Slider -->
      <div class="blog-slider__wrapper">
        <!-- Blog Item 1 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">01</span>

              <span class="blog-slider__author">Laura Busche</span>
            </div>
            <h4 class="blog-slider__title">НОВАЯ КОЛЛЕКЦИЯ КРЕСЕЛ</h4>
            <span class="blog-slider__date">
              14 ЯНВАРЯ 2023
            </span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-1.jpg" alt="Новое кресло">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>3</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 2 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">02</span>
              <span class="blog-slider__author">Laura Busche</span>
            </div>
            <h4 class="blog-slider__title">СВЕТОВОЙ ДИЗАЙН В ИНТЕРЬЕРЕ</h4>
            <span class="blog-slider__date">
              14 ЯНВАРЯ 2023
            </span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-2.jpg" alt="Дизайнерская лампа">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>3</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 3 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">03</span>
              <span class="blog-slider__author">Laura Busche</span>
            </div>
            <h4 class="blog-slider__title">КАК ВЫБРАТЬ ШКАФ В СПАЛЬНЮ</h4>
            <span class="blog-slider__date">
              14 ЯНВАРЯ 2023
            </span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-3.jpg" alt="Шкаф">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>3</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 4 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">04</span>
              <span class="blog-slider__author">John Doe</span>
            </div>
            <h4 class="blog-slider__title">ИДЕИ ДЛЯ ДЕКОРА</h4>
            <span class="blog-slider__date">10 ФЕВРАЛЯ 2023</span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-1.jpg" alt="Декор">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>4</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 5 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">05</span>
              <span class="blog-slider__author">Jane Smith</span>
            </div>
            <h4 class="blog-slider__title">СТИЛЬНЫЕ ИДЕИ ДЛЯ ВАШЕГО ДОМА</h4>
            <span class="blog-slider__date">05 МАРТА 2023</span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-1.jpg" alt="Дом">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>5</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 6 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">02</span>
              <span class="blog-slider__author">Laura Busche</span>
            </div>
            <h4 class="blog-slider__title">СВЕТОВОЙ ДИЗАЙН В ИНТЕРЬЕРЕ</h4>
            <span class="blog-slider__date">
              14 ЯНВАРЯ 2023
            </span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-2.jpg" alt="Дизайнерская лампа">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>3</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 7 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">03</span>
              <span class="blog-slider__author">Laura Busche</span>
            </div>
            <h4 class="blog-slider__title">КАК ВЫБРАТЬ ШКАФ В СПАЛЬНЮ</h4>
            <span class="blog-slider__date">
              14 ЯНВАРЯ 2023
            </span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-3.jpg" alt="Шкаф">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>3</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 8 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">04</span>
              <span class="blog-slider__author">John Doe</span>
            </div>
            <h4 class="blog-slider__title">ИДЕИ ДЛЯ ДЕКОРА</h4>
            <span class="blog-slider__date">10 ФЕВРАЛЯ 2023</span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-1.jpg" alt="Декор">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>4</span>
            <span>мин</span>
          </div>
        </div>
        <!-- Blog Item 9 -->
        <div class="blog-slider__item">
          <div class="blog-slider__content">
            <div class="blog-slider__content-header">
              <span class="blog-slider__number">05</span>
              <span class="blog-slider__author">Jane Smith</span>
            </div>
            <h4 class="blog-slider__title">СТИЛЬНЫЕ ИДЕИ ДЛЯ ВАШЕГО ДОМА</h4>
            <span class="blog-slider__date">05 МАРТА 2023</span>
            <div class="blog-slider__image--wrapper">
              <img class="blog-slider__image" src="<?= SITE_TEMPLATE_PATH ?>/assets/images/blog/photo-blog-1.jpg" alt="Дом">
            </div>
          </div>
          <div class="blog-slider__time">
            <span>5</span>
            <span>мин</span>
          </div>
        </div>

      </div>
    </section>

  </main>
<?
require($_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php');
?>