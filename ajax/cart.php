<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

use Bitrix\Main\Loader;
use Bitrix\Main\Context;
use Bitrix\Currency\CurrencyManager;
use Bitrix\Sale\Basket;
use Bitrix\Sale\Fuser;
use Bitrix\Sale\Order;
use Bitrix\Sale\Delivery\Services\Manager as DeliveryManager;
use Bitrix\Sale\PaySystem\Manager as PaySystemManager;

// подключаем модули инфоблоков, торгового каталога и интернет-магазина
Loader::includeModule('iblock');
Loader::includeModule('catalog');
Loader::includeModule('sale');

global $USER;
header('Content-Type: application/json; charset=UTF-8');

// инициализируем корзину для текущего посетителя
$siteId = Context::getCurrent()->getSite();
$fuserId = Fuser::getId();
$basket = Basket::loadItemsForFUser($fuserId, $siteId);
// 5 режимов работы в зависимости от action
// list (по умолчанию) - возвращает актуальное содержимое корзины и итоговую сумму
// add - добавляет товар в корзину (или увеличивает количество на 1, если товар уже там)
// update - меняет количество конкретного товара (+/-)
// remove - удаляет товар из корзины
// checkout - валидирует форму, создает реальный заказ в базе Битрикс с отгрузкой, оплатой и свойствами покупателя, а затем отправляет письмо администратору
$action = $_POST['action'] ?? 'list';

// добавление товара в корзину
if ($action === 'add') {
    $productId = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');

    // если id не передали ищем по имени
    if ($productId <= 0 && $name !== '') {
        $el = CIBlockElement::GetList([], ['IBLOCK_ID' => 7, 'NAME' => $name], false, false, ['ID'])->GetNext();
        $productId = (int)($el['ID'] ?? 0);
    }

    if ($productId > 0) {
        // проверяем есть ли уже этот товар в корзине
        $item = $basket->getExistsItem('catalog', $productId);
        if ($item) {
            // если да, увеличиваем количество на 1
            $item->setField('QUANTITY', $item->getQuantity() + 1);
        } else {
            // если нет, создаем новую позицию
            $item = $basket->createItem('catalog', $productId);
            $item->setFields([
                'QUANTITY'               => 1,
                'CURRENCY'               => CurrencyManager::getBaseCurrency(),
                'LID'                    => $siteId,
                'PRODUCT_PROVIDER_CLASS' => '\Bitrix\Catalog\Product\CatalogProvider',
            ]);
        }
        $basket->save();
    }
// изменение количества (+/-)
} elseif ($action === 'update') {
    $productId = (int)($_POST['id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 1);
    $item = $basket->getExistsItem('catalog', $productId);
    if ($item) {
        if ($qty > 0) {
            $item->setField('QUANTITY', $qty);
        } else {
            $item->delete();
        }
        $basket->save();
    }
// удаление позиции
} elseif ($action === 'remove') {
    $productId = (int)($_POST['id'] ?? 0);
    $item = $basket->getExistsItem('catalog', $productId);
    if ($item) {
        $item->delete();
        $basket->save();
    }
// оформление заказа
} elseif ($action === 'checkout') {
    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? ($USER->IsAuthorized() ? $USER->GetEmail() : ''));

    // валидация данных пользователя из формы
    $errors = [];
    if ($name === '') {
        $errors['name'] = 'Введите ваше имя';
    }
    if ($address === '') {
        $errors['address'] = 'Введите адрес доставки';
    }
    if ($phone === '') {
        $errors['phone'] = 'Введите телефон';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный Email';
    }
    if ($basket->isEmpty()) {
        $errors['name'] = 'Корзина пуста';
    }

    if (!empty($errors)) {
        echo json_encode(['success' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // определяем ID пользователя: если не авторизован, Битрикс привяжет заказ к системному анонимному юзеру
    $userId = $USER->IsAuthorized() ? (int)$USER->GetID() : (int)\CSaleUser::GetAnonymousUserID();
    // создаем объект заказа на D7 (тип плательщика 1 — Физическое лицо)
    $order = Order::create($siteId, $userId);
    $order->setPersonTypeId(1);
    $order->setField('CURRENCY', CurrencyManager::getBaseCurrency());
    $order->setBasket($basket); // привязываем текущую корзину к заказу

    // настраиваем отгрузку (берем первую активную службу доставки или "Без доставки")
    $shipmentCollection = $order->getShipmentCollection();
    $shipment = $shipmentCollection->createItem();
    $deliveryList = DeliveryManager::getActiveList();
    $firstDelivery = reset($deliveryList);
    $deliveryId = $firstDelivery ? $firstDelivery['ID'] : DeliveryManager::getEmptyDeliveryServiceId();
    $deliveryName = $firstDelivery ? $firstDelivery['NAME'] : 'Без доставки';
    $shipment->setFields([
        'DELIVERY_ID'   => $deliveryId,
        'DELIVERY_NAME' => $deliveryName,
    ]);
    // переносим все товары из корзины в отгрузку
    $shipmentItemCollection = $shipment->getShipmentItemCollection();
    foreach ($basket as $basketItem) {
        $shipmentItem = $shipmentItemCollection->createItem($basketItem);
        $shipmentItem->setQuantity($basketItem->getQuantity());
    }
    // настраиваем оплату (берем первую активную платежную систему на полную сумму заказа)
    $paymentCollection = $order->getPaymentCollection();
    $payment = $paymentCollection->createItem();
    $paySystems = PaySystemManager::getList(['filter' => ['ACTIVE' => 'Y']])->fetch();
    if ($paySystems) {
        $payment->setFields([
            'PAY_SYSTEM_ID'   => $paySystems['ID'],
            'PAY_SYSTEM_NAME' => $paySystems['NAME'],
            'SUM'             => $order->getPrice(),
        ]);
    }
    // заполняем свойства заказа (Имя, Email, Телефон, Адрес)
    $propertyCollection = $order->getPropertyCollection();
    if ($prop = $propertyCollection->getPayerName()) $prop->setValue($name);
    if ($prop = $propertyCollection->getUserEmail()) $prop->setValue($email);
    if ($prop = $propertyCollection->getPhone()) $prop->setValue($phone);
    if ($prop = $propertyCollection->getAddress()) $prop->setValue($address);

    // финальный пересчет скидок/налогов и сохранение заказа в БД (при этом корзина автоматически очищается)
    $order->doFinalAction(true);
    $result = $order->save();

    if ($result->isSuccess()) {
        $orderId = $order->getId();
        $orderListText = '';
        foreach ($basket as $bItem) {
            $orderListText .= $bItem->getField('NAME') . ' — ' . $bItem->getQuantity() . ' шт. (' . number_format($bItem->getFinalPrice(), 0, '', ' ') . " руб.)\n";
        }
        // Берем Email администратора из ИБ Контакты
        $contactEmail = '';
        $resContact = CIBlockElement::GetList([], ['IBLOCK_ID' => 10, 'ACTIVE' => 'Y'], false, ['nTopCount' => 1], ['ID', 'IBLOCK_ID', 'PROPERTY_EMAIL']);
        if ($arContact = $resContact->GetNext()) {
            $contactEmail = trim($arContact['PROPERTY_EMAIL_VALUE'] ?? '');
        }

        $eventFields = [
            'ORDER_ID'   => $orderId,
            'ORDER_DATE' => date('d.m.Y H:i'),
            'ORDER_USER' => $name,
            'PRICE'      => number_format($order->getPrice(), 0, '', ' ') . ' руб.',
            'EMAIL'      => $email,
            'BCC'        => '',
            'ORDER_LIST' => $orderListText . "\nАдрес: $address\nТелефон: $phone",
            'SALE_EMAIL' => $contactEmail ?: \COption::GetOptionString('sale', 'order_email', 'admin@localhost'),
        ];

        // отправляем уведомление о новом заказе на почту магазина
        if ($contactEmail !== '') {
            $adminFields = $eventFields;
            $adminFields['EMAIL'] = $contactEmail;
            \CEvent::Send('SALE_NEW_ORDER', $siteId, $adminFields);
        }
        
        // возвращаем URL для редиректа на страницу успешного заказа
        echo json_encode(['success' => true, 'redirect' => '/order/?ORDER_ID=' . $orderId], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['success' => false, 'errors' => ['name' => implode(', ', $result->getErrorMessages())]], JSON_UNESCAPED_UNICODE);
    exit;
}

// формирование ответа для отоброжения корзины (выполняется после list/add/update/remove)
// правила работы с корзиной (скидки Битрикса)
$discounts = \Bitrix\Sale\Discount::buildFromBasket($basket, new \Bitrix\Sale\Discount\Context\Fuser($fuserId));
$discounts->calculate();
$discountResult = $discounts->getApplyResult(true);
$discountPrices = $discountResult['PRICES']['BASKET'] ?? [];

$items = [];
$total = 0;
foreach ($basket as $basketItem) {
    $prodId = (int)$basketItem->getProductId();
    // берем из ИБ картинку, раздел (категорию) и HEX-цвет товара
    $el = CIBlockElement::GetList([], ['IBLOCK_ID' => 7, 'ID' => $prodId], false, false, ['ID', 'IBLOCK_SECTION_ID', 'NAME', 'PREVIEW_PICTURE', 'PROPERTY_HEX'])->GetNext();
    $sec = $el['IBLOCK_SECTION_ID'] ? CIBlockSection::GetByID($el['IBLOCK_SECTION_ID'])->GetNext() : null;
    $hex = trim($el['PROPERTY_HEX_VALUE'] ?? '#FFFFFF');
    if ($hex !== '' && $hex[0] !== '#') $hex = '#' . $hex;

    $basketCode = $basketItem->getBasketCode();
    $price = isset($discountPrices[$basketCode]['PRICE']) ? (float)$discountPrices[$basketCode]['PRICE'] : (float)$basketItem->getPrice();
    $qty = (int)$basketItem->getQuantity();
    $total += $price * $qty;

    $items[] = [
        'id'              => $prodId,
        'name'            => $basketItem->getField('NAME'),
        'description'     => $sec['NAME'] ?? '',
        'price'           => number_format($price, 0, '', ' '),
        'color_indicator' => $hex,
        'image'           => !empty($el['PREVIEW_PICTURE']) ? CFile::GetPath($el['PREVIEW_PICTURE']) : '/bitrix/templates/dev_test/assets/images/no-image.png',
        'quantity'        => $qty,
    ];
}

// отдаем фронтенду актуальный список товаров и итоговую сумму
echo json_encode(['items' => $items, 'total' => number_format($total, 0, '', ' ')], JSON_UNESCAPED_UNICODE);
exit;
