
<?php

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock') || !Loader::includeModule('catalog')) {
    http_response_code(500);
    exit('Не удалось подключить модули Битрикс');
}

// Параметры запроса
$category = trim((string)($_POST['category'] ?? ''));
$minPrice = (float)($_POST['min_price'] ?? 0);
$maxPrice = (float)($_POST['max_price'] ?? 0);
$colors = $_POST['colors'] ?? [];
$page = max(1, (int)($_POST['page'] ?? 1));
$sort = $_POST['sort'] ?? 'name_asc';

if ($category === '') {
    http_response_code(400);
    exit('Не выбрана категория');
}

if (!is_array($colors)) {
    $colors = [];
}

$iBlockId = 7;
$productsPerPage = 5;

// Получаем категорию
$sectionFilter = ctype_digit($category) ? ['ID' => (int)$category] : ['CODE' => $category];

$section = CIBlockSection::GetList(
    [],
    ['IBLOCK_ID' => $iBlockId, 'ACTIVE' => 'Y'] + $sectionFilter,
    false,
    ['ID', 'NAME']
)->GetNext();

if (!$section) {
    http_response_code(404);
    exit('Категория не найдена');
}

// Получаем товары выбранной категории
$items = CIBlockElement::GetList(
    ['NAME' => 'ASC'],
    ['IBLOCK_ID' => $iBlockId, 'IBLOCK_SECTION_ID' => $section['ID'], 'ACTIVE' => 'Y'],
    false,
    false,
    ['ID', 'NAME', 'PREVIEW_PICTURE', 'PREVIEW_TEXT', 'PROPERTY_ART', 'PROPERTY_COLOR', 'PROPERTY_HEX', 'PROPERTY_HEIGHT']
);

$products = [];

while ($ob = $items->GetNext()) {
    $priceData = CPrice::GetBasePrice($ob['ID']);
    $priceNum = $priceData['PRICE'] ?? 0;

    $products[] = [
        'id' => $ob['ID'],
        'name' => $ob['NAME'],
        'category' => $section['NAME'],
        'description' => $ob['PREVIEW_TEXT'],
        'price' => number_format($priceNum, 0, '', ' '),
        'price_value' => $priceNum,
        'color_indicator' => $ob['PROPERTY_HEX_VALUE'] ?? '#FFFFFF',
        'color' => $ob['PROPERTY_COLOR_VALUE'] ?? 'Белый',
        'image' => $ob['PREVIEW_PICTURE'] ? CFile::GetPath($ob['PREVIEW_PICTURE']) : SITE_TEMPLATE_PATH . '/assets/images/no-image.png'
    ];
}

// Фильтр по цене
$products = array_filter($products, fn($product) => $product['price_value'] >= $minPrice && (!$maxPrice || $product['price_value'] <= $maxPrice));

// Фильтр по цвету
if (!empty($colors)) {
    $products = array_filter($products, fn($product) => in_array($product['color'], $colors, true));
}

// Сортировка
usort($products, function ($a, $b) use ($sort) {
    return match ($sort) {
        'name_desc' => strnatcasecmp($b['name'], $a['name']),
        'price_asc' => $a['price_value'] <=> $b['price_value'],
        'price_desc' => $b['price_value'] <=> $a['price_value'],
        default => strnatcasecmp($a['name'], $b['name'])
    };
});

// Пагинация
$totalCount = count($products);
$totalPages = (int)ceil($totalCount / $productsPerPage);
$products = array_slice(array_values($products), ($page - 1) * $productsPerPage, $productsPerPage);

header('Content-Type: text/html; charset=UTF-8');
header('X-Has-More: ' . ($page < $totalPages ? 'true' : 'false'));

// Формируем HTML карточек
foreach ($products as $product) {
    ?>
    <div class="product-card" style="cursor: pointer;"
         data-product-id="<?=htmlspecialcharsbx($product['id'])?>"
         data-name="<?=htmlspecialcharsbx($product['name'])?>"
         data-description="<?=htmlspecialcharsbx($product['description'])?>"
         data-price="<?=htmlspecialcharsbx($product['price'])?>"
         data-image="<?=htmlspecialcharsbx($product['image'])?>"
         data-color="<?=htmlspecialcharsbx($product['color_indicator'])?>">
        <div class="product-card__image">
            <div class="product-color-indicator" style="background-color: <?=htmlspecialcharsbx($product['color_indicator'])?>;"></div>
            <img src="<?=htmlspecialcharsbx($product['image'])?>" alt="<?=htmlspecialcharsbx($product['name'])?>">
        </div>
        <h3 class="product-card__name"><?=htmlspecialcharsbx($product['name'])?></h3>
        <p class="product-card__description"><?=htmlspecialcharsbx($product['category'])?></p>
        <div class="product-card__footer">
            <div class="product-card__price--wrapper">
                <span class="price product-card__price">
                    <?=htmlspecialcharsbx($product['price'])?>
                    <span class="currency product-card__currency">₽</span>
                </span>
            </div>
            <button class="buy-button">
                <div class="icons"></div>
                <span class="buy-button__text">Купить</span>
            </button>
        </div>
    </div>
    <?php
}
