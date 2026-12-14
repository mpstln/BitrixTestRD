<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
	die();
}
/** @var array $arParams */
/** @var array $arResult */
/** @var CMain $APPLICATION */
/** @var CUser $USER */
/** @var CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);
$INPUT_ID = CUtil::JSEscape($arParams["~INPUT_ID"] ?: "title-search-input");
$CONTAINER_ID = CUtil::JSEscape($arParams["~CONTAINER_ID"] ?: "title-search");
?>

<div id="<?= $CONTAINER_ID ?>" class="search-bar-wrapper">
  <form action="<?= $arResult["FORM_ACTION"] ?>" class="search-bar">
    <button type="submit" name="s" class="search-bar__disabled-btn"></button>
    <input id="<?= $INPUT_ID ?>" type="text" name="q" value="<?= htmlspecialcharsbx($_REQUEST["q"] ?? "") ?>" class="search-bar__input" placeholder="Поиск" autocomplete="off" />
    <button type="button" class="search-bar__close"></button>
  </form>
</div>

<script>
  BX.ready(function() {
    new JCTitleSearch({
      'AJAX_PAGE': '<?= CUtil::JSEscape(POST_FORM_ACTION_URI) ?>', // скрипт отправляет фоновый POST на текущую страницу
      'CONTAINER_ID': '<?= $CONTAINER_ID ?>',
      'INPUT_ID': '<?= $INPUT_ID ?>',
      'MIN_QUERY_LEN': 2 // запрос уходит на сервер, как только введено 2 и более символа
    });
  });
</script>
