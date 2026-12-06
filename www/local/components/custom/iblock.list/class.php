<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;
use Bitrix\Main\SystemException;

class CustomIblockListComponent extends CBitrixComponent
{
    /**
     * Подготовка и приведение типов параметров
     */
    public function onPrepareComponentParams($arParams)
    {
        $arParams['IBLOCK_TYPE'] = trim((string)($arParams['IBLOCK_TYPE'] ?? ''));
        $arParams['IBLOCK_ID'] = (int)($arParams['IBLOCK_ID'] ?? 0);
        $arParams['ELEMENTS_COUNT'] = max(0, (int)($arParams['ELEMENTS_COUNT'] ?? 20));

        $arParams['FILTER_NAME'] = trim((string)($arParams['FILTER_NAME'] ?? ''));
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $arParams['FILTER_NAME'])) {
            $arParams['FILTER_NAME'] = '';
        }

        if (!isset($arParams['CACHE_TIME'])) {
            $arParams['CACHE_TIME'] = 36000000;
        }
        $arParams['CACHE_FILTER'] = ($arParams['CACHE_FILTER'] ?? 'N') === 'Y';

        return $arParams;
    }


    /**
     * Проверка обязательных условий перед запуском
     */
    protected function checkRequirements(): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new SystemException('Модуль информационных блоков не установлен.');
        }

        if (empty($this->arParams['IBLOCK_TYPE']) && $this->arParams['IBLOCK_ID'] <= 0) {
            throw new SystemException('Не указан тип инфоблока или его ID.');
        }
    }

    /**
     * Получаем массив внешнего фильтра из глобальной переменной
     */
    protected function getExternalFilter(): array
    {
        $filterName = $this->arParams['FILTER_NAME'];
        if ($filterName !== '' && isset($GLOBALS[$filterName]) && is_array($GLOBALS[$filterName])) {
            return $GLOBALS[$filterName];
        }

        return [];
    }

    /**
     * Точка входа компонента
     */
    public function executeComponent()
    {
        try {
            $this->checkRequirements();

            $extFilter = $this->getExternalFilter();

            // Если задан внешний фильтр, но кеширование фильтра выключено — отключаем кеш на этот хит
            if (!empty($extFilter) && !$this->arParams['CACHE_FILTER']) {
                $this->arParams['CACHE_TYPE'] = 'N';
            }

            // Передаем $extFilter в кеш, чтобы под каждый набор фильтров создавался свой файл кеша
            if ($this->startResultCache(false, $extFilter)) {
                $iblocks = $this->getTargetIblocks();

                if (empty($iblocks)) {
                    throw new SystemException('Активные инфоблоки не найдены.');
                }

                $this->arResult['IBLOCKS'] = $iblocks;
                $this->arResult['ITEMS'] = $this->getElements(array_keys($iblocks), $extFilter);

                $this->includeComponentTemplate();
            }
        } catch (SystemException $e) {
            $this->abortResultCache();
            ShowError($e->getMessage());
        }
    }

    /**
     * Получаем элементы и группируем их по IBLOCK_ID
     */
    protected function getElements(array $iblockIds, array $extFilter = []): array
    {
        $groupedItems = [];
        $navParams = $this->arParams['ELEMENTS_COUNT'] > 0
            ? ['nTopCount' => $this->arParams['ELEMENTS_COUNT']]
            : false;

        foreach ($iblockIds as $iblockId) {
            $filter = array_merge($extFilter, [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
            ]);

            $res = CIBlockElement::GetList(
                ['SORT' => 'ASC', 'ID' => 'DESC'],
                $filter,
                false,
                $navParams,
                ['ID', 'IBLOCK_ID', 'NAME', 'PREVIEW_TEXT', 'DETAIL_PAGE_URL']
            );

            while ($element = $res->GetNext()) {
                $groupedItems[(int)$iblockId][] = $element;
            }
        }

        return $groupedItems;
    }


    /**
     * Получаем целевые инфоблоки (ключ массива — ID инфоблока)
     */
    protected function getTargetIblocks(): array
    {
        $filter = [
            'ACTIVE' => 'Y',
            'SITE_ID' => SITE_ID,
        ];

        if ($this->arParams['IBLOCK_ID'] > 0) {
            $filter['ID'] = $this->arParams['IBLOCK_ID'];
            if (!empty($this->arParams['IBLOCK_TYPE'])) {
                $filter['TYPE'] = $this->arParams['IBLOCK_TYPE'];
            }
        } else {
            $filter['TYPE'] = $this->arParams['IBLOCK_TYPE'];
        }

        $iblocks = [];
        $res = CIBlock::GetList(['SORT' => 'ASC'], $filter, false);
        while ($iblock = $res->Fetch()) {
            $iblocks[(int)$iblock['ID']] = $iblock;
        }

        return $iblocks;
    }


}
