<?php
// легкое ядро Битрикс (без шапки)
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

// получаем нужную категорию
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

// получаем товары выбранной категории
$items = CIBlockElement::GetList(
    ['NAME' => 'ASC'],
    ['IBLOCK_ID' => $iBlockId, 'IBLOCK_SECTION_ID' => $section['ID'], 'ACTIVE' => 'Y'],
    false,
    false,
    ['ID', 'NAME', 'PREVIEW_PICTURE', 'PREVIEW_TEXT', 'PROPERTY_ART', 'PROPERTY_COLOR', 'PROPERTY_HEX', 'PROPERTY_HEIGHT']
);

$products = [];

while ($ob = $items->GetNext()) {
    global $USER;
    $arPrice = CCatalogProduct::GetOptimalPrice($ob['ID'], 1, $USER->GetUserGroupArray());
    $priceNum = $arPrice['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0;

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

// фильтр по цене
$products = array_filter($products, fn($product) => $product['price_value'] >= $minPrice && (!$maxPrice || $product['price_value'] <= $maxPrice));

// фильтр по цвету
if (!empty($colors)) {
    $products = array_filter($products, fn($product) => in_array($product['color'], $colors, true));
}

// сортировка
usort($products, function ($a, $b) use ($sort) {
    return match ($sort) {
        'name_desc' => strnatcasecmp($b['name'], $a['name']),
        'price_asc' => $a['price_value'] <=> $b['price_value'],
        'price_desc' => $b['price_value'] <=> $a['price_value'],
        default => strnatcasecmp($a['name'], $b['name'])
    };
});

// пагинация
$productsPerPage = 5; // сколько товаров показывать за один раз
$totalCount = count($products); // сколько всего товаров подошло под фильтры
$totalPages = (int)ceil($totalCount / $productsPerPage); // сколько всего страниц получится

// вырезаем нужный кусок массива для текущей страницы:
// для page=1: индекс с 0, длина 5 (товары 0..4)
// для page=2: индекс с 5, длина 5 (товары 5..9)
$products = array_slice(array_values($products), ($page - 1) * $productsPerPage, $productsPerPage);

header('Content-Type: text/html; charset=UTF-8');
// в служебном заголовке ответа сообщаем JS, есть ли еще страницы дальше
header('X-Has-More: ' . ($page < $totalPages ? 'true' : 'false'));
// формируем HTML карточек только для запрашиваемой страницы
foreach ($products as $product) {
    ?>
    <div class="product-card" style="cursor: pointer;"
         data-product-id="<?=$product['id']?>"
         data-name="<?=$product['name']?>"
         data-description="<?=$product['description']?>"
         data-price="<?=$product['price']?>"
         data-image="<?=$product['image']?>"
         data-color="<?=$product['color_indicator']?>">
        <div class="product-card__image">
            <div class="product-color-indicator" style="background-color: <?=$product['color_indicator']?>;"></div>
            <img src="<?=$product['image']?>" alt="<?=$product['name']?>">
        </div>
        <h3 class="product-card__name"><?=$product['name']?></h3>
        <p class="product-card__description"><?=$product['category']?></p>
        <div class="product-card__footer">
            <div class="product-card__price--wrapper">
                <span class="price product-card__price">
                    <?=$product['price']?>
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
