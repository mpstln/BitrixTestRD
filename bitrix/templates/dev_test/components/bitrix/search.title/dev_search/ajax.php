<?php
CModule::IncludeModule('iblock');
CModule::IncludeModule('catalog');

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}
/** @var array $arResult */

if (!empty($arResult["CATEGORIES"]) && $arResult["CATEGORIES_ITEMS_EXISTS"]): ?>
  <div class="search-overlay__results active">
    <?php foreach ($arResult["CATEGORIES"] as $arCategory): ?>
      <?php foreach ($arCategory["ITEMS"] as $arItem): ?>
        <?php if (isset($arItem["ITEM_ID"])): ?>
          <?php
          // догружаем свойства товара по найденному ITEM_ID
          $el = CIBlockElement::GetList([], ['IBLOCK_ID' => 7, 'ID' => $arItem["ITEM_ID"]], false, false, ['ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'PROPERTY_ART', 'PROPERTY_HEX'])->GetNext();
          global $USER;
          // получаем актуальную цену со скидками
          $arPrice = CCatalogProduct::GetOptimalPrice($el['ID'], 1, $USER->GetUserGroupArray());
          $priceStr = number_format($arPrice['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0, 0, '', ' ');
          $img = $el['PREVIEW_PICTURE'] ? CFile::GetPath($el['PREVIEW_PICTURE']) : '/bitrix/templates/dev_test/assets/images/no-image.png';
          ?>
          <!-- каждая строка результата имеет класс js-search-modal-item и data-атрибуты для открытия модалки -->
          <div class="search-result-item js-search-modal-item"
               data-id="<?= $el['ID'] ?>"
               data-name="<?= htmlspecialcharsbx($el['NAME']) ?>"
               data-image="<?= $img ?>"
               data-description="<?= htmlspecialcharsbx($el['PREVIEW_TEXT'] ?? '') ?>"
               data-price="<?= $priceStr ?>"
               data-color="<?= htmlspecialcharsbx($el['PROPERTY_HEX_VALUE'] ?? '#FFFFFF') ?>">
            <img src="<?= $img ?>" alt="" class="search-result-item__img">
            <div class="search-result-item__info">
              <div class="search-result-item__name"><?= $arItem["NAME"] ?></div>
              <div class="search-result-item__meta"><?= !empty($el['PROPERTY_ART_VALUE']) ? 'Арт. ' . $el['PROPERTY_ART_VALUE'] . ' • ' : '' ?><?= $priceStr ?> ₽</div>
            </div>
          </div>
        <?php elseif ($arItem["TYPE"] === "all"): ?>
          <!-- ссылка на страницу /search/?q=... со всеми результатами -->
          <a href="<?= $arItem["URL"] ?>" class="search-result-all">Все результаты →</a>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
<?php elseif (isset($_REQUEST["q"])): ?>
  <div class="search-overlay__results active">
    <div class="search-result-empty">Ничего не найдено</div>
  </div>
<?php endif; ?>
