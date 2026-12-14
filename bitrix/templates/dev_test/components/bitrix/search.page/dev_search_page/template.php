<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}
/** @var array $arParams */
/** @var array $arResult */
/** @var CMain $APPLICATION */
/** @var CUser $USER */
/** @var CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);

// заранее собираем справочник разделов [ID => Название], чтобы не делать запрос к БД в цикле для каждого товара
$arSections = [];
$secRes = CIBlockSection::GetList([], ['IBLOCK_ID' => 7], false, ['ID', 'NAME']);
while ($sec = $secRes->GetNext()) {
    $arSections[$sec['ID']] = $sec['NAME'];
}
?>

<section class="search-page">
  <div class="search-page__header">
    <h1 class="search-page__title">
      <?= !empty($arResult["REQUEST"]["QUERY"]) ? 'Результаты поиска: «' . $arResult["REQUEST"]["QUERY"] . '»' : 'Поиск по каталогу' ?>
    </h1>
    <form action="" method="get" class="search-page__form">
      <input type="text" name="q" value="<?= $arResult["REQUEST"]["QUERY"] ?? '' ?>" class="search-page__input" placeholder="Введите название товара..." />
      <button type="submit" class="search-page__btn">Найти</button>
    </form>
  </div>

  <?php if (!empty($arResult["SEARCH"])): ?>
    <div class="products-list">
      <?php foreach ($arResult["SEARCH"] as $arItem):
        // для каждого найденного ITEM_ID получаем данные товара из инфоблока 7
        $el = CIBlockElement::GetList([], ['IBLOCK_ID' => 7, 'ID' => $arItem['ITEM_ID'], 'ACTIVE' => 'Y'], false, false, ['ID', 'IBLOCK_SECTION_ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'PROPERTY_HEX'])->GetNext();
        if (!$el) continue;
        $priceData = CPrice::GetBasePrice($el['ID']);
        global $USER;
        $arPrice = CCatalogProduct::GetOptimalPrice($el['ID'], 1, $USER->GetUserGroupArray());
        $price = number_format($arPrice['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0, 0, '', ' ');
        $img = $el['PREVIEW_PICTURE'] ? CFile::GetPath($el['PREVIEW_PICTURE']) : (SITE_TEMPLATE_PATH . '/assets/images/no-image.png');
        $hex = trim($el['PROPERTY_HEX_VALUE'] ?? '#FFFFFF');
        if ($hex !== '' && $hex[0] !== '#') $hex = '#' . $hex;
      ?>
        <div class="product-card visible search-page__card"
             data-product-id="<?= $el['ID'] ?>"
             data-name="<?= $el['NAME'] ?>"
             data-description="<?= $el['PREVIEW_TEXT'] ?? '' ?>"
             data-price="<?= $price ?>"
             data-image="<?= $img ?>"
             data-color="<?= $hex ?>">
          <div class="product-card__image">
            <svg class="search-page__color-svg" width="23" height="23" viewBox="0 0 23 23">
				<circle cx="11.5" cy="11.5" r="10" fill="<?= $hex ?>" stroke="#FFFFFF" stroke-width="3" />
			</svg>
            <img src="<?= $img ?>" alt="<?= $el['NAME'] ?>">
          </div>
          <h3 class="product-card__name"><?= $el['NAME'] ?></h3>
          <p class="product-card__description"><?= $arSections[$el['IBLOCK_SECTION_ID']] ?? '' ?></p>
          <div class="product-card__footer">
            <div class="product-card__price--wrapper">
              <span class="price product-card__price">
                <?= $price ?>
                <span class="currency product-card__currency">₽</span>
              </span>
            </div>
            <button class="buy-button">
              <div class="icons"></div>
              <span class="buy-button__text">Купить</span>
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <!-- заглушка если ничего не найдено -->
    <div class="search-page__empty">
      <img src="<?= SITE_TEMPLATE_PATH ?>/assets/images/no-image.png" alt="Ничего не найдено" class="search-page__empty-img" />
      <p class="search-page__empty-text">По вашему запросу ничего не найдено</p>
    </div>
  <?php endif; ?>
</section>