<?php

namespace Dev\Site\Services;

use Bitrix\Main\Type\DateTime;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\SectionTable;
use Dev\Site\Helpers\Iblock as IblockHelper;
use Bitrix\Main\Diag\Debug;

/**
 * Записывает или обновляет информацию об элементе в инфоблоке LOG
 */
class LogService
{

    /**
     * Ищет раздел в инфоблоке LOG по символьному коду.
     * Если раздела еще нет — создает его и возвращает ID.
     */
    public static function getOrCreateSection(string $name, string $code): int
    {
        $logIblockId = IblockHelper::getIblockLOGId();
        if ($logIblockId <= 0 || empty($code)) {
            return 0;
        }

        // 1. Проверяем, существует ли уже раздел с таким кодом в инфоблоке LOG
        $section = SectionTable::getList([
            'filter' => [
                '=IBLOCK_ID' => $logIblockId,
                '=CODE'      => $code,
            ],
            'select' => ['ID'],
        ])->fetch();

        if ($section) {
            return (int)$section['ID'];
        }

        // 2. Если раздела нет — создаем новый через CIBlockSection
        $bs = new \CIBlockSection();
        $newSectionId = $bs->Add([
            'ACTIVE'    => 'Y',
            'IBLOCK_ID' => $logIblockId,
            'NAME'      => $name,
            'CODE'      => $code,
        ]);

        return (int)$newSectionId;
    }


    /**
     * Добавляет новую запись в инфоблок LOG или обновляет существующую
     */
    public static function saveElementLog(int $sectionId, int $elementId, string $previewText): bool
    {
        $logIblockId = IblockHelper::getIblockLOGId();
        if ($logIblockId <= 0 || $elementId <= 0) {
            return false;
        }

        $logFields = [
            'IBLOCK_ID'         => $logIblockId,
            'IBLOCK_SECTION_ID' => $sectionId,
            'NAME'              => (string)$elementId,
            'ACTIVE'            => 'Y',
            'ACTIVE_FROM'       => new DateTime(),
            'PREVIEW_TEXT'      => $previewText,
            'PREVIEW_TEXT_TYPE' => 'text',
        ];

        $el = new \CIBlockElement();

        // Ищем, есть ли уже запись для этого элемента в логе
        $existingLog = ElementTable::getList([
            'filter' => [
                '=IBLOCK_ID' => $logIblockId,
                '=NAME'      => (string)$elementId,
            ],
            'select' => ['ID'],
            'limit'  => 1,
        ])->fetch();

        if ($existingLog) {
            return (bool)$el->Update((int)$existingLog['ID'], $logFields);
        }

        return (bool)$el->Add($logFields);
    }

    /**
     * Удаляет старые записи лога, оставляя указанное количество самых свежих
     */
    public static function clearOldLogs(int $keepCount = 10): int
    {
        $logIblockId = IblockHelper::getIblockLOGId();
        if ($logIblockId <= 0) {
            return 0;
        }

        $rsLogs = ElementTable::getList([
            'filter' => ['=IBLOCK_ID' => $logIblockId],
            'select' => ['ID'],
            'order'  => ['ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
        ]);

        $count = 0;
        $deletedCount = 0;

        while ($arLog = $rsLogs->fetch()) {
            $count++;
            if ($count > $keepCount) {
                if (\CIBlockElement::Delete((int)$arLog['ID'])) {
                    $deletedCount++;
                }
            }
        }
/*
        Debug::writeToFile(
            [
                'TIME'          => (new DateTime())->toString(),
                'TOTAL_FOUND'   => $count,
                'KEEP_COUNT'    => $keepCount,
                'DELETED_COUNT' => $deletedCount,
            ],
            'Очистка старых логов (агент)',
            '/local/debug.log'
        );
*/
        return $deletedCount;
    }

}
