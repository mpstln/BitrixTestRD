<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

global $USER;
header('Content-Type: application/json; charset=UTF-8');

if (!$USER->IsAuthorized()) {
    echo json_encode(['auth' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

CModule::IncludeModule('iblock');
CModule::IncludeModule('catalog');

$userId = (int)$USER->GetID();
$arUser = CUser::GetByID($userId)->Fetch();
$favIds = is_array($arUser['UF_FAVORITES']) ? array_map('intval', $arUser['UF_FAVORITES']) : [];

$action = $_POST['action'] ?? 'list';
$productId = (int)($_POST['id'] ?? 0);

if ($action === 'toggle' && $productId > 0) {
    if (in_array($productId, $favIds, true)) {
        $favIds = array_values(array_diff($favIds, [$productId]));
    } else {
        $favIds[] = $productId;
    }
    $user = new CUser();
    $user->Update($userId, ['UF_FAVORITES' => $favIds]);
} elseif ($action === 'remove' && $productId > 0) {
    $favIds = array_values(array_diff($favIds, [$productId]));
    $user = new CUser();
    $user->Update($userId, ['UF_FAVORITES' => $favIds]);
}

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