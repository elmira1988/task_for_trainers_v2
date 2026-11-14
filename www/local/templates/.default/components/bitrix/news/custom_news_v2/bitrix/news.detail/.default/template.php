<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @var array $arParams
 * @var array $arResult
 * @global CMain $APPLICATION
 * @var CBitrixComponentTemplate $this
 */

$this->setFrameMode(true);

// --- БЛОК ЛОГИКИ: ПОДГОТОВКА ДАННЫХ ИЗОБРАЖЕНИЯ ---
$pictureUrl = '';
$pictureAlt = '';
$pictureTitle = '';

if (
    (!isset($arParams['DISPLAY_PICTURE']) || $arParams['DISPLAY_PICTURE'] !== 'N')
    && is_array($arResult['DETAIL_PICTURE'])
) {
    $pictureUrl = $arResult['DETAIL_PICTURE']['SRC'];
    $pictureAlt = $arResult['DETAIL_PICTURE']['ALT'];
    $pictureTitle = $arResult['DETAIL_PICTURE']['TITLE'];
} elseif (
    (!isset($arParams['DISPLAY_PICTURE']) || $arParams['DISPLAY_PICTURE'] !== 'N')
    && is_array($arResult['PREVIEW_PICTURE'])
) {
    $pictureUrl = $arResult['PREVIEW_PICTURE']['SRC'];
    $pictureAlt = $arResult['PREVIEW_PICTURE']['ALT'];
    $pictureTitle = $arResult['PREVIEW_PICTURE']['TITLE'];
}
?>
<div class="article-card">
    <?php //Название и дата публикации ?>
    <?php if ((!isset($arParams['DISPLAY_NAME']) || $arParams['DISPLAY_NAME'] !== 'N') && $arResult['NAME']) : ?>
        <div class="article-card__title"><?= $arResult['NAME']?></div>
    <?php endif; ?>

    <?php if ((!isset($arParams['DISPLAY_DATE']) || $arParams['DISPLAY_DATE'] !== 'N') && $arResult['DISPLAY_ACTIVE_FROM']) : ?>
        <div class="article-card__date"><?= $arResult['DISPLAY_ACTIVE_FROM']?></div>
    <?php endif; ?>
    <div class="article-card__content">
        <?php //Вывод изображения ?>
        <?php if (!empty($pictureUrl)) : ?>
            <div class="article-card__image sticky">
                <img
                        src="<?= $pictureUrl ?>"
                        alt="<?= $pictureAlt ?>"
                        title="<?= $pictureTitle ?>"
                        data-object-fit="cover"
                />
            </div>
        <?php endif; ?>

        <?php //Вывод текста ?>
        <div class="article-card__text">
            <div class="block-content" data-anim="anim-3">
                <?php if ($arResult['DETAIL_TEXT'] !== '') : ?>
                    <?= $arResult['DETAIL_TEXT']?>
                <?php else : ?>
                    <?= $arResult['PREVIEW_TEXT']?>
                <?php endif; ?>
            </div>

            <?php //Кнопка Назад ?>
            <?php if (!empty($arResult['LIST_PAGE_URL'])) : ?>
                <a class="article-card__button" href="<?= $arResult['LIST_PAGE_URL']?>">Назад к новостям</a>
            <?php endif; ?>
        </div>
    </div>
</div>