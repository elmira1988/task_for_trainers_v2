<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

$arComponentDescription = array(
	"NAME" => 'Список элементов по типу Инфоблока',
	"DESCRIPTION" =>  'Выводит элементы всех инфоблоков указанного типа с группировкой по ID инфоблока',
	"SORT" => 20,
	"CACHE_PATH" => "Y",
    "PATH" => array(
        "ID" => "custom",
        "NAME" => "Мои компоненты",
    ),
);