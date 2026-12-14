<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

global $USER;
header('Content-Type: application/json; charset=UTF-8');

// если пользователь гость — сразу возвращаем auth: false, чтобы фронтенд открыл окно входа
if (!$USER->IsAuthorized()) {
    echo json_encode(['auth' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

CModule::IncludeModule('iblock');
CModule::IncludeModule('catalog');

// считываем текущий массив ID избранных товаров из профиля пользователя
$userId = (int)$USER->GetID();
$arUser = CUser::GetByID($userId)->Fetch();
$favIds = is_array($arUser['UF_FAVORITES']) ? array_map('intval', $arUser['UF_FAVORITES']) : [];

// 3 режима работы в зависимости от action
// list - просто возвращает текущий список избранного
// toggle - добавляет ID товара в массив UF_FAVORITES, если его там не было, или удаляет, если уже был (используется по клику на сердечко в модалке товара)
// remove - принудительно удаляет ID товара из массива (используется в модальном окне самого избранного)
$action = $_POST['action'] ?? 'list';
$productId = (int)($_POST['id'] ?? 0);

// обновляем массив ID в зависимости от действия
if ($action === 'toggle' && $productId > 0) {
    if (in_array($productId, $favIds, true)) {
        $favIds = array_values(array_diff($favIds, [$productId])); // удаляем ID
    } else {
        $favIds[] = $productId; // добавляем ID
    }
    $user = new CUser();
    $user->Update($userId, ['UF_FAVORITES' => $favIds]); // сохраняем в БД
} elseif ($action === 'remove' && $productId > 0) {
    $favIds = array_values(array_diff($favIds, [$productId]));
    $user = new CUser();
    $user->Update($userId, ['UF_FAVORITES' => $favIds]);
}

// загружаем актуальные данные (название, фото, цвет, цену со скидками) для всех ID из $favIds
$items = [];
if (!empty($favIds)) {
    $res = CIBlockElement::GetList(
        ['SORT' => 'ASC'],
        ['IBLOCK_ID' => 7, 'ID' => $favIds, 'ACTIVE' => 'Y'],
        false,
        false,
        ['ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'PROPERTY_HEX']
    );

    while ($ob = $res->GetNext()) {
        $arPrice = CCatalogProduct::GetOptimalPrice($ob['ID'], 1, $USER->GetUserGroupArray());
        $hex = trim($ob['PROPERTY_HEX_VALUE'] ?? '#FFFFFF');
        if ($hex !== '' && $hex[0] !== '#') {
            $hex = '#' . $hex;
        }

        $items[] = [
            'id'              => (string)$ob['ID'],
            'name'            => $ob['NAME'],
            'title'           => $ob['NAME'],
            'description'     => $ob['PREVIEW_TEXT'] ?? '',
            'price'           => number_format($arPrice['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0, 0, '', ' '),
            'color_indicator' => $hex,
            'image'           => $ob['PREVIEW_PICTURE'] ? CFile::GetPath($ob['PREVIEW_PICTURE']) : '/bitrix/templates/dev_test/assets/images/no-image.png',
        ];
    }
}

echo json_encode(['auth' => true, 'ids' => $favIds, 'items' => $items], JSON_UNESCAPED_UNICODE);
exit;