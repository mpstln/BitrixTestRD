<?
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

$errors = [];
$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['reg-email'] ?? '');
    $password = $_POST['reg-password'] ?? '';
    $confirmPassword = $_POST['confirm-password'] ?? '';

    // валидация полей
    // проверка Email
    if (empty($email)) {
        $errors['reg-email'] = 'Email не должен быть пустым';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['reg-email'] = 'Некорректный формат email';
    }

    // проверка Пароля
    if (empty($password)) {
        $errors['reg-password'] = 'Пароль не должен быть пустым';
    } elseif (mb_strlen($password) < 6) {
        $errors['reg-password'] = 'Пароль должен содержать не менее 6 символов';
    }

    // проверка совпадения паролей
    if ($password !== $confirmPassword) {
        $errors['confirm-password'] = 'Пароли не совпадают';
    }

    // проверка, не существует ли уже пользователь с таким email в Битриксе
    if (empty($errors)) {
        $filter = ['=EMAIL' => $email];
        $rsUsers = CUser::GetList(($by = "id"), ($order = "asc"), $filter);
        if ($rsUsers->SelectedRowsCount() > 0) {
            $errors['reg-email'] = 'Пользователь с таким email уже зарегистрирован';
        }
    }

    // создание пользователя через CUser::Add
    if (empty($errors)) {
        global $USER;
        
        $userFields = [
            "LOGIN"             => $email,
            "EMAIL"             => $email,
            "PASSWORD"          => $password,
            "CONFIRM_PASSWORD"  => $confirmPassword,
            "LID"               => SITE_ID,
            "ACTIVE"            => "Y",
            "GROUP_ID"          => array(2, 5),
        ];

        $userId = $USER->Add($userFields);

        if (intval($userId) > 0) {
            $USER->Authorize($userId); // автоматически входим под новым аккаунтом
            $response['success'] = true;
        } else {
            // если сработали системные политики безопасности паролей Битрикса — выводим текст ошибки ядра
            $errors['reg-email'] = $USER->LAST_ERROR;
        }
    }
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['success' => $response['success'], 'errors' => $errors], JSON_UNESCAPED_UNICODE);
exit;