<?php
use Bitrix\Main\ObjectException;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arResult
 */

// --- 1. СТАРЫЙ КОД: Обработка даты мероприятия ---
$arResult['EVENT_DATE_TEXT'] = '';

$rawDate = (string)($arResult['PROPERTIES']['EVENT_DATE']['~VALUE'] ?? '');
if ($rawDate !== '')
{
    try
    {
        $date = DateTime::createFromUserTime($rawDate);
        $arResult['EVENT_DATE_TEXT'] = FormatDate('j F Y, H:i', $date->getTimestamp());
    }
    catch (ObjectException $e)
    {
        // дата в неожиданном формате — не выводим ее
    }
}

// --- 2. НОВЫЙ КОД: Получение данных ведущего (Юзера) ---
$hostId = (int)($arResult['PROPERTIES']['HOST']['VALUE'] ?? 0);
$arResult['HOST_DATA'] = [];

if ($hostId > 0)
{
    $user = UserTable::query()
        ->setSelect(['NAME', 'LAST_NAME'])
        ->where('ID', $hostId)
        ->where('ACTIVE', 'Y')
        ->fetch();

    if ($user)
    {
        $arResult['HOST_DATA'] = [
            'NAME' => trim($user['NAME'] . ' ' . $user['LAST_NAME']),
            'LINK' => '/events/hosts/#host-' . $hostId,
        ];
    }
}
