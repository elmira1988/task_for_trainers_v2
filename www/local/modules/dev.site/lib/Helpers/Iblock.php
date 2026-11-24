<?php

namespace Dev\Site\Helpers;

use Bitrix\Main\Loader;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\SectionTable;

class Iblock
{

    public const LOG_IBLOCK_CODE = 'LOG';
    /**
     * 1. Возвращает ID инфоблока по его символьному коду
     */
    public static function getIblockLOGId(): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }

        $iblock = IblockTable::getList([
            'filter' => ['=CODE' => self::LOG_IBLOCK_CODE],
            'select' => ['ID'],
        ])->fetch();

        return $iblock ? (int)$iblock['ID'] : 0;
    }

    /**
     * 2. Возвращает данные элемента и его инфоблока из базы по ID элемента
     */
    public static function getElementInfo(int $elementId): ?array
    {
        if (!Loader::includeModule('iblock') || $elementId <= 0) {
            return null;
        }

        // Получаем элемент вместе с полями его инфоблока через связь 'IBLOCK'
        $element = ElementTable::getList([
            'filter' => ['=ID' => $elementId],
            'select' => [
                'NAME', //Название самого элемента, которое ставится в самый конец строки пути
                'IBLOCK_SECTION_ID',//Это номер родительского раздела

                'IBLOCK_ID', //Нужен для проверки, не принадлежит ли элемент самому инфоблоку LOG.
                'IBLOCK_NAME' => 'IBLOCK.NAME',//Нужны, чтобы создать раздел в инфоблоке LOG и
                'IBLOCK_CODE' => 'IBLOCK.CODE',//подставить название инфоблока в начало строки пути.
            ],
        ])->fetch();

        return $element ?: null;
    }

    /**
     * Ищет весь путь до элемента
     */
    public static function getSectionNamesRecursive(int $sectionId): array
    {
        if (!Loader::includeModule('iblock') || empty($sectionId)) {
            return [];
        }

        $section = SectionTable::getList([
            'filter' => ['=ID' => $sectionId],
            'select' => ['NAME', 'IBLOCK_SECTION_ID'],
        ])->fetch();

        if (!$section) {
            return [];
        }

        // 1. Сначала готовим пустой список для родителей
        $arrSection = [];

        // 2. Если есть родитель — забираем его цепочку разделов
        if (!empty($section['IBLOCK_SECTION_ID'])) {
            $arrSection = self::getSectionNamesRecursive((int)$section['IBLOCK_SECTION_ID']);
        }

        // 3. Дописываем имя текущего раздела в конец
        $arrSection[] = $section['NAME'];

        // 4. Возвращаем собранный массив
        return $arrSection;
    }

}
