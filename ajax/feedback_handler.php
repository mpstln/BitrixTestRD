<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

$errors = [];
$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    // валидация обязательных полей и минимальной длины комментария
    if ($name === '') {
        $errors['name'] = 'Введите ваше имя';
    }
    if ($phone === '') {
        $errors['phone'] = 'Введите телефон';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный Email';
    }
    if ($comment === '') {
        $errors['comment'] = 'Введите сообщение';
    } elseif (mb_strlen($comment) < 10) {
        $errors['comment'] = 'Минимальная длина сообщения — 10 символов';
    }

    if (empty($errors) && CModule::IncludeModule('iblock')) {
        // получаем актуальный Email получателя из ИБ Контакты
        $contactEmail = '';
        $resContact = CIBlockElement::GetList(
            ['SORT' => 'ASC'],
            ['IBLOCK_ID' => 10, 'ACTIVE' => 'Y'],
            false,
            ['nTopCount' => 1],
            ['ID', 'IBLOCK_ID', 'PROPERTY_EMAIL']
        );
        if ($arContact = $resContact->GetNext()) {
            $contactEmail = trim($arContact['PROPERTY_EMAIL_VALUE'] ?? '');
        }

        // сохраняем обращение как элемент в ИБ Обратная связь
        $el = new CIBlockElement();
        $arFields = [
            'IBLOCK_ID'       => 11,
            'ACTIVE'          => 'Y',
            'NAME'            => $name . ' (' . $phone . ')',
            'PREVIEW_TEXT'    => $comment,
            'PROPERTY_VALUES' => [
                'PHONE' => $phone,
                'EMAIL' => $email,
            ],
        ];

        if ($el->Add($arFields)) {
            $response['success'] = true;

            // ставим почтовое событие FEEDBACK_FORM в очередь отправки Битрикса
            $arEventFields = [
                'AUTHOR'       => $name,
                'AUTHOR_EMAIL' => $email,
                'TEXT'         => "Телефон: $phone\nEmail: $email\nСообщение: $comment",
            ];
            if ($contactEmail !== '') {
                $arEventFields['EMAIL_TO'] = $contactEmail;
            }

            CEvent::Send('FEEDBACK_FORM', SITE_ID, $arEventFields);
        } else {
            $errors['name'] = $el->LAST_ERROR ?: 'Ошибка сохранения';
        }
    }
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['success' => $response['success'], 'errors' => $errors], JSON_UNESCAPED_UNICODE);
exit;
