<?php

use Bitrix\Main\Text\HtmlFilter;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arResult
 * @var CMain $APPLICATION
 */
?>
<?php if (!$arResult['AUTHORIZED']): ?>
    <p>Войдите, чтобы увидеть заявки</p>
<?php else: ?>

    <?php // Пункт 3: Если заявок нет, выводим заглушку ?>
    <?php if (empty($arResult['STATS'])): ?>
        <p>Заявок пока нет</p>
    <?php else: ?>

        <?php // Пункт 2: Вывод сводки по статусам над списком заявок ?>
        <div class="academy-registration-summary">
            <p>Сводка по статусам:</p>
            <ul>
                <?php foreach ($arResult['STATS'] as $status => $count): ?>
                    <li>
                        <b><?= HtmlFilter::encode($status) ?></b> — <?= (int)$count ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php // ВАШ ОРИГИНАЛЬНЫЙ ЦИКЛ (КЛАССЫ СОХРАНЕНЫ) ?>
        <?php foreach ($arResult['REGISTRATIONS'] as $registration): ?>
            <div class="academy-registration">
                <p>
                    Заявка № <?= (int)$registration->getId() ?>
                    <span class="events-status events-status--<?= HtmlFilter::encode(strtolower($registration->getStatus())) ?>"><?= HtmlFilter::encode($registration->getStatus()) ?></span>
                </p>
                <ul>
                    <?php foreach ($registration->getParticipants() as $participant): ?>
                        <li><?= HtmlFilter::encode($participant->getName()) ?></li>
                    <?php endforeach; ?>
                </ul>
                <p>
                    <?php foreach ($registration->getMasterclasses() as $masterclass): ?>
                        <?= HtmlFilter::encode($masterclass->getTitle()) ?><br>
                    <?php endforeach; ?>
                </p>
            </div>
        <?php endforeach; ?>

        <?php
        $APPLICATION->IncludeComponent('bitrix:main.pagenavigation', '', [
            'NAV_OBJECT' => $arResult['NAVIGATION'],
            'SEF_MODE' => 'N',
        ]);
        ?>

    <?php endif; ?>
<?php endif; ?>
