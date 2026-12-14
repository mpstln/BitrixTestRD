<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

// защита от CSRF-атак: разрешаем выход только POST-запросом и проверяем токен сессии Битрикса
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_bitrix_sessid()) {
    \CHTTP::SetStatus('403 Forbidden');
    exit;
}

global $USER;

// завершаем сессию пользователя
$USER->Logout();

// на главную
LocalRedirect('/');