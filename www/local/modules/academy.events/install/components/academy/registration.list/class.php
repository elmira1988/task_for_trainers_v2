<?php

use Academy\Events\RegistrationTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\UI\PageNavigation;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

class AcademyRegistrationListComponent extends CBitrixComponent
{
    public function executeComponent()
    {
        if (!Loader::includeModule('academy.events'))
        {
            return;
        }

        $userId = (int)CurrentUser::get()->getId();
        $this->arResult['AUTHORIZED'] = $userId > 0;

        if ($userId > 0)
        {
            // 1. Считаем сводку по статусам для текущего пользователя (исправленный вариант)
            $statsResult = RegistrationTable::query()
                ->setSelect(['STATUS'])
                ->registerRuntimeField(
                    new \Bitrix\Main\ORM\Fields\ExpressionField('CNT', 'COUNT(*)')
                )
                ->addSelect('CNT') // Используем addSelect, чтобы добавить виртуальное поле к выбору
                ->where('USER_ID', $userId)
                ->setGroup('STATUS')
                ->fetchAll();

            // Записываем результат в $arResult['STATS']
            $this->arResult['STATS'] = [];
            foreach ($statsResult as $row)
            {
                $this->arResult['STATS'][$row['STATUS']] = (int)$row['CNT'];
            }


            $filter = ['=USER_ID' => $userId];

            $navigation = new PageNavigation('registrations');
            $navigation
                ->setPageSize(5)
                ->setRecordCount(RegistrationTable::getCount($filter))
                ->initFromUri();

            $registrations = RegistrationTable::getList([
                'select' => ['ID', 'EVENT_ID', 'STATUS', 'CREATED_AT'],
                'filter' => $filter,
                'order' => ['CREATED_AT' => 'DESC', 'ID' => 'DESC'],
                'offset' => $navigation->getOffset(),
                'limit' => $navigation->getLimit(),
            ])->fetchCollection();
            $registrations->fill(['PARTICIPANTS', 'MASTERCLASSES']);

            $this->arResult['REGISTRATIONS'] = $registrations;
            $this->arResult['NAVIGATION'] = $navigation;
        }

        $this->includeComponentTemplate();
    }
}