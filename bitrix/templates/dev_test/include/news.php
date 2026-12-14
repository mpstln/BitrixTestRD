<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$iBlockId = 9; // ID ИБ Блог
$Ar_news = [];

// берем все статьи блога
$items = CIBlockElement::GetList(
    array('SORT' => 'ASC', 'ID' => 'DESC'),
    array('IBLOCK_ID' => $iBlockId, 'ACTIVE' => 'Y'),
    false, 
    false,
    ['ID', 'IBLOCK_ID', 'CODE', 'NAME', 'DATE_CREATE', 'PREVIEW_PICTURE', 'PROPERTY_AUTHOR', 'PROPERTY_TIME']
);

while($item = $items->GetNext()) {$Ar_news[] = $item;}
?>

<section class="blog-slider section-container" id="blog">
    <!-- Header with Pagination and Page Numbers -->
    <div class="blog-slider__header">
    <!-- Pagination Dots -->
    <div class="blog-slider__pagination">
        <div class="blog-slider__dots">
        </div>
    </div>

    <h2 class="blog-slider__section-title">БЛОГ</h2>

    <!-- Page Numbers -->
    <div class="blog-slider__page-numbers">
        <span>02</span>
        <div class="line"></div>
        <span>04</span>
    </div>
    </div>

    <!-- Slider -->
    <div class="blog-slider__wrapper">
    <?foreach ($Ar_news as $index => $news){?>
        <!-- Blog Items -->
        <a href="/blog/<?= $news['CODE'] ?>" class="blog-slider__item">
            <div class="blog-slider__content">
            <div class="blog-slider__content-header">
                <span class="blog-slider__number"><?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?></span>
                <span class="blog-slider__author"><?= $news['PROPERTY_AUTHOR_VALUE'] ?? '' ?></span>
            </div>
            <h4 class="blog-slider__title"><?= $news['NAME'] ?></h4>
            <span class="blog-slider__date">
                <?= FormatDate('j F Y', MakeTimeStamp($news['DATE_CREATE'])) ?>
            </span>
            <div class="blog-slider__image--wrapper">
                <img class="blog-slider__image" src="<?= $news['PREVIEW_PICTURE'] ? CFile::GetPath($news['PREVIEW_PICTURE']) : SITE_TEMPLATE_PATH . '/assets/images/no-image.png' ?>" alt="<?= $news['NAME'] ?>">
            </div>
            </div>
            <div class="blog-slider__time">
            <span><?= $news['PROPERTY_TIME_VALUE'] ?></span>
            <span>мин</span>
            </div>
        </a>
    <?}?>

    </div>
</section>