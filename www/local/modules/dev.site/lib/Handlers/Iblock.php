<?php

namespace Dev\Site\Handlers;

use Bitrix\Main\Diag\Debug;
use Dev\Site\Helpers\Iblock as IblockHelper;
use Dev\Site\Services\LogService;

class Iblock
{
    public static function addLog(&$arFields)
    {
        // Проверяем факт успешного сохранения изменения и наличие ID элемента
        if (empty($arFields['RESULT']) || empty($arFields['ID'])) {
            return;
        }

        // Отсекаем только дочерние черновики документооборота (у них WF_PARENT_ELEMENT_ID указывает на другой ID — оригинал)
        if (!empty($arFields['WF_PARENT_ELEMENT_ID']) && (int)$arFields['WF_PARENT_ELEMENT_ID'] !== (int)$arFields['ID']) {
            return;
        }

        $logIblockId = IblockHelper::getIblockLOGId();

        $elementId = (int)$arFields['ID'];
        $elementInfo = IblockHelper::getElementInfo($elementId);

        if (!$elementInfo || $logIblockId <= 0) {
            return;
        }

        // ОБЯЗАТЕЛЬНО: не логируем изменения внутри самого инфоблока LOG
        if ((int)$elementInfo['IBLOCK_ID'] === $logIblockId) {
            return;
        }

        // Защита на случай, если у логируемого инфоблока не задан символьный код
        $sectionCode = !empty($elementInfo['IBLOCK_CODE'])
            ? $elementInfo['IBLOCK_CODE']
            : 'iblock_' . $elementInfo['IBLOCK_ID'];

        // Вызываем наш  метод сервиса
        $logSectionId = LogService::getOrCreateSection(
            $elementInfo['IBLOCK_NAME'],
            $sectionCode
        );


        //Получаем массив с цепочкой разделов (от родителя к ребенку)
        $sectionsChain = [];
        if (!empty($elementInfo['IBLOCK_SECTION_ID'])) {
            $sectionsChain = IblockHelper::getSectionNamesRecursive((int)$elementInfo['IBLOCK_SECTION_ID']);
        }

        // Собираем полный путь: Название инфоблока -> Все разделы -> Название элемента
        $fullPathArray = array_merge(
            [$elementInfo['IBLOCK_NAME']],
            $sectionsChain,
            [$elementInfo['NAME']]
        );

        $previewText = implode(' -> ', $fullPathArray);
        $isSaved = LogService::saveElementLog($logSectionId, $elementId, $previewText);
/*
        Debug::writeToFile(
            [
                'ELEMENT_ID'     => $elementId,
                'SECTIONS_ARRAY' => $sectionsChain,
                'PREVIEW_TEXT'   => $previewText,

                'LOG_IBLOCK_ID'  => $logIblockId,
                'LOG_SECTION_ID' => $logSectionId,
                'SECTION_NAME'   => $elementInfo['IBLOCK_NAME'],
                'SECTION_CODE'   => $sectionCode,

                'ELEMENT_LOG_SAVED'=>$isSaved
            ],
            'Результат работы рекурсии',
            '/local/debug.log'
        );*/

    }

}
