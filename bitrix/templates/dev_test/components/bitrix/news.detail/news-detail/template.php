<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);
?>
<?php if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
$this->setFrameMode(true);
?>

<div class="container_detail">
	<a href="/#blog" class="detail__back">← Назад к блогу</a>

	<h1 class="detail__title"><?= $arResult['NAME'] ?></h1>

	<div class="detail__meta">
		<?php if (!empty($arResult['PROPERTIES']['TIME']['VALUE'])): ?>
			<span class="detail__time"><?= $arResult['PROPERTIES']['TIME']['VALUE'] ?> мин</span>
		<?php endif; ?>

		<?php if (!empty($arResult['PROPERTIES']['AUTHOR']['VALUE'])): ?>
			<span class="detail__author">Автор: <?= $arResult['PROPERTIES']['AUTHOR']['VALUE'] ?></span>
		<?php endif; ?>
	</div>

	<?php if (!empty($arResult['PREVIEW_PICTURE']['SRC'])): ?>
		<img class="detail__image" src="<?= $arResult['PREVIEW_PICTURE']['SRC'] ?>" alt="<?= htmlspecialcharsbx($arResult['NAME']) ?>">
	<?php endif; ?>

	<div class="detail__text">
		<?= !empty($arResult['DETAIL_TEXT']) ? $arResult['DETAIL_TEXT'] : $arResult['PREVIEW_TEXT'] ?>
	</div>
</div>
