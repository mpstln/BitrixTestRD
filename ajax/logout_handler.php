<?php
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_bitrix_sessid()) {
    \CHTTP::SetStatus('403 Forbidden');
    exit;
}

global $USER;

$USER->Logout();

// На главную
LocalRedirect('/');