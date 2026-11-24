<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

// Здесь будут обработчики событий проекта
use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;

if (Loader::includeModule('dev.site')) {
    $eventManager = EventManager::getInstance();

    $eventManager->addEventHandler(
        'iblock',
        'OnAfterIBlockElementAdd',
        ['\\Dev\\Site\\Handlers\\Iblock', 'addLog']
    );

    $eventManager->addEventHandler(
        'iblock',
        'OnAfterIBlockElementUpdate',
        ['\\Dev\\Site\\Handlers\\Iblock', 'addLog']
    );
}