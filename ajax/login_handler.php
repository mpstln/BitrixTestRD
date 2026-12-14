<?
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

$errors = [];
$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // // Проверка Email
    // if (empty($email)) {
    //     $errors['email'] = 'Email не должен быть пустым';
    // } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    //     $errors['email'] = 'Некорректный формат email';
    // }

    // // Проверка Пароля
    // if (empty($password)) {
    //     $errors['password'] = 'Пароль не должен быть пустым';
    // } elseif (mb_strlen($password) < 6) {
    //     $errors['password'] = 'Пароль должен содержать не менее 6 символов';
    // }

    // Вход в битрикс
    if (empty($errors)) {
        global $USER;

         // 3-й параметр "Y" — запомнить пользователя в куках, 4-й "Y" — обновить глобальный объект
        $authResult = $USER->Login($email, $password, "Y", "Y");

        // успешный Login() возвращает строго boolean true; при ошибке — массив с текстом ошибки
         if ($authResult === true) {
            $response['success'] = true;
        } else {
            $errors['password'] = 'Неверный Email или пароль';
        }
    }
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['success' => $response['success'], 'errors' => $errors], JSON_UNESCAPED_UNICODE);
exit;