<?php

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

/**
 * @global CMain $APPLICATION
 */

$APPLICATION->SetTitle("Заказ оформлен");
?><?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Заказ успешно оформлен");
$orderId = (int)($_GET['ORDER_ID'] ?? 0);
?>
<section style="max-width:800px;margin:0 auto;padding:180px 20px 100px;min-height:85vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:28px;">
  <h1 style="font-family:var(--font-secondary);font-size:clamp(2.5rem,5vw,4.5rem);color:var(--color-lime);text-transform:uppercase;">Заказ №<?= $orderId ?> оформлен!</h1>
  <p style="font-size:1.25rem;line-height:1.6;">Спасибо за покупку! Подробная информация отправлена на ваш Email.</p>
  <a href="/" style="padding:16px 36px;border:2px solid var(--color-lime);border-radius:50px;background:rgba(235,227,255,0.19);text-transform:uppercase;">На главную</a>
</section>
<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php"); ?><?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");
?>