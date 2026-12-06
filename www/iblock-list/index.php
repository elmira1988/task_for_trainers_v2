<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
/** @var CMain $APPLICATION */
$APPLICATION->SetTitle("Список элементов инфоблоков");

$arrFilter = [
    //'%NAME' => 'Слесарь',
];

$APPLICATION->IncludeComponent(
	"custom:iblock.list", 
	".default", 
	[
		"IBLOCK_TYPE" => "",
		"IBLOCK_ID" => "2",
		"ELEMENTS_COUNT" => "0",
		"FILTER_NAME" => "arrFilter",
		"CACHE_TYPE" => "A",
		"CACHE_TIME" => "36000000",
		"CACHE_FILTER" => "N",
		"COMPONENT_TEMPLATE" => ".default"
	],
	false
);

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php");
