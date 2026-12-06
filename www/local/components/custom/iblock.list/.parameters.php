<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)
{
	die();
}
/** @var array $arCurrentValues */

use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock'))
{
	return;
}

//Пустой вариант + Получаем список всех типов инфоблоков (Новости, Каталог, Контент и т.д.)
$arTypesEx = ['' => GetMessage("T_IBLOCK_DESC_SELECT_TYPE")] + CIBlockParameters::GetIBlockTypes();

//Пустое поле, чтобы сработала выборка по всем ИБ этого типа
$arIBlocks = ['' => GetMessage("T_IBLOCK_DESC_ALL_IBLOCKS")];

//Берем только Активные записи
$iblockFilter = [
	'ACTIVE' => 'Y',
];

//Добавляем фильтры
if (!empty($arCurrentValues['IBLOCK_TYPE']))
{
	$iblockFilter['TYPE'] = $arCurrentValues['IBLOCK_TYPE'];
}

if (isset($_REQUEST['site']))
{
	$iblockFilter['SITE_ID'] = $_REQUEST['site'];
}

$db_iblock = CIBlock::GetList(["SORT"=>"ASC"], $iblockFilter);

//обираем массив подходящих инфоблоков
while($arRes = $db_iblock->Fetch())
{
	$arIBlocks[$arRes["ID"]] = "[" . $arRes["ID"] . "] " . $arRes["NAME"];
}

//Описание полей формы
$arComponentParameters = [
	"GROUPS" => [],
	"PARAMETERS" => [
        //ОСНОВНЫЕ ПАРАМЕТРЫ
		"IBLOCK_TYPE" => [
			"PARENT" => "BASE",//Основные параметры
			"NAME" => GetMessage("T_IBLOCK_DESC_LIST_TYPE"),//Тип информационного блока
			"TYPE" => "LIST",
			"VALUES" => $arTypesEx,
			"DEFAULT" => "",
			"REFRESH" => "Y",
		],
		"IBLOCK_ID" => [
			"PARENT" => "BASE",
			"NAME" => GetMessage("T_IBLOCK_DESC_LIST_ID"),//Код конкретного информационного блока
			"TYPE" => "LIST",
			"VALUES" => $arIBlocks,
			"DEFAULT" => '',
			"REFRESH" => "Y",
		],
        "ELEMENTS_COUNT" => [
            "PARENT" => "BASE",
            "NAME" => GetMessage("T_IBLOCK_DESC_ELEMENTS_COUNT"),
            "TYPE" => "STRING",
            "DEFAULT" => "20",
        ],
        //ИСТОЧНИК ИНФОРМАЦИИ
		"FILTER_NAME" => [
			"PARENT" => "DATA_SOURCE",
			"NAME" => GetMessage("T_IBLOCK_FILTER"),
			"TYPE" => "STRING",
			"DEFAULT" => "",
		],
        //НАСТРОЙКИ КЕШИРОВАНИЯ
		"CACHE_TIME"  =>  ["DEFAULT"=>36000000],
        "CACHE_FILTER" => [
            "PARENT" => "CACHE_SETTINGS",
            "NAME" => GetMessage("IBLOCK_CACHE_FILTER"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "N",
        ],

    ],
];

