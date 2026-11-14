<?php
require_once($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/main/include/prolog_before.php");
use Bitrix\Main\Loader;
use Bitrix\Iblock\IblockTable;

/**
 * @global CMain $USER
 */

if (!$USER->IsAdmin()) {
    LocalRedirect('/');
}
//Подключаем классы CIBlockElement, CIBlockPropertyEnum для работы с инфоблоками
Loader::includeModule('iblock');

//динамическое получение ID иб VACANCIES перед началом
$iblock = IblockTable::getList([
    'filter' => ['=CODE' => 'VACANCIES'],
    'select' => ['ID'],
])->fetch();

if (!$iblock) {
    die('Инфоблок VACANCIES не найден');
}
$IBLOCK_ID = (int)$iblock['ID'];


$el = new CIBlockElement;//Экземпляр класса для работы с элементами инфоблока

//Сюда скрипт соберёт все варианты значений для свойств типа «Список»
// (чтобы по тексту вроде "Москва" быстро находить её числовой ID в базе)
$arProps = [];

//Получаем все свойства инфоблока
$rsProperties = CIBlockProperty::GetList([], ['IBLOCK_ID' => $IBLOCK_ID]);
while ($prop = $rsProperties->Fetch()) {
    $arProps[$prop['CODE']] = [
        'ID'       => (int)$prop['ID'],
        'TYPE'     => $prop['PROPERTY_TYPE'], // 'L' (список) или 'S' (строка)
        'MULTIPLE' => $prop['MULTIPLE'],      // 'Y' (множественное) или 'N' (одиночное)
        'VALUES'   => [], //Список всевозможных значений, который автоматически будет дополняться новыми значениями
    ];
}

//Получаем все варианты всех списков и раскладываем по нужным свойствам
$rsEnum = CIBlockPropertyEnum::GetList(
    ['SORT' => 'ASC', 'VALUE' => 'ASC'],
    ['IBLOCK_ID' => $IBLOCK_ID]
);
while ($enum = $rsEnum->Fetch()) {
    $code = $enum['PROPERTY_CODE'];
    if (isset($arProps[$code])) {
        $key = trim(str_replace('&nbsp;', ' ', $enum['VALUE']));
        $arProps[$code]['VALUES'][$key] = (int)$enum['ID'];

        // Сюда же кладем занятый XML_ID
        $arProps[$code]['CODES'][$enum['XML_ID']] = true;
    }
}

// Карта соответствия: Номер колонки в CSV => Номер столбца и символьный код свойства в Битрикс
$columnMap = [
    1  => 'OFFICE',       // Комбинат / Офис (Список)
    2  => 'LOCATION',     // Местоположение (Список)
    3  => 'NAME',         // Название должности (стандартное поле элемента)
    4  => 'REQUIRE',      // Требования к соискателю (Множественная строка)
    5  => 'DUTY',         // Основные обязанности (Множественная строка)
    6  => 'CONDITIONS',   // Условия работы (Множественная строка)
    7  => 'SALARY_VALUE', // Заработная плата (Строка + тип зарплаты)
    8  => 'TYPE',         // Тип вакансии (Список)
    9  => 'ACTIVITY',     // Тип занятости (Список)
    10 => 'SCHEDULE',     // График работы (Список)
    11 => 'FIELD',        // Сфера деятельности (Список)
    12 => 'EMAIL',        // Электронная почта (Строка)
    14 => 'ACTIVE',       // Активность (стандартное поле элемента)
];


//Зачистка старых вакансий перед запуском
$rsElements = CIBlockElement::GetList([], ['IBLOCK_ID' => $IBLOCK_ID], false, false, ['ID']);
while ($element = $rsElements->GetNext()) {
    CIBlockElement::Delete($element['ID']);
}


if (($handle = fopen(__DIR__ . "/vacancy.csv", "r")) !== false) {
    // Счётчики и логи для итоговой статистики
    $stats = [
        'TOTAL_ROWS' => 0,  // Всего строк с данными в файле (без учёта шапки)
        'ADDED'      => 0,  // Успешно добавлено в инфоблок
        'ERRORS'     => [], // Ошибки и пропущенные строки
        'NEW_ENUMS'  => [], // Новые пункты, добавленные в списки
    ];

    echo "<style>
           .vac-table { border-collapse: separate; border-spacing: 0; font-family: sans-serif; font-size: 13px; }
            .vac-table th, .vac-table td { border: 1px solid #999; padding: 5px; }
            .row-num {
                writing-mode: vertical-rl;
                transform: rotate(180deg);
                text-align: center;
                white-space: nowrap;
            }
            .stats-box {
                margin-top: 20px;
                padding: 15px 20px;
                background: #f8f9fa;
                border: 1px solid #cfd8dc;
                border-radius: 6px;
                font-family: sans-serif;
                font-size: 14px;
                line-height: 1.6;
            }
          </style>";
    echo "<table class='vac-table'>";

    $rowNum = 0;
    while (($data = fgetcsv($handle, 0, ",")) !== false) {
        $rowNum++; // Лучше ставить в самом начале цикла, чтобы нумерация строк не сбивалась при пропуске пустых

        // Считаем все строки файла, кроме шапки (первой строки)
        if ($rowNum > 1) {
            $stats['TOTAL_ROWS']++;
        }

        $tag = ($rowNum === 1) ? 'th' : 'td';
        echo "<tr style='" . ($rowNum === 1 ? 'position: sticky; top: 0; z-index: 10;' : 'background: #fff;') . "'>";
        $rowspan = ($rowNum > 1) ? " rowspan='2'" : "";
        echo "<{$tag}{$rowspan} class='row-num' style='border-bottom:3px solid black;'>стр {$rowNum}</{$tag}>";

        //СВойства ИБ
        $PROP = [
            'DATE' => date('d.m.Y H:i:s'),
        ];

        //Проход по столбцам
        foreach ($data as $colIndex => $cellValue) {
                if (!isset($columnMap[$colIndex])) {
                    continue; // Пропускаем любые неиспользуемые столбцы
                }

                //CODE свойства
                $code = $columnMap[$colIndex];
                $type = $arProps[$code]['TYPE'] ?? '';

                //Первая срока - наименования столбцов
                if ($rowNum === 1) {
                    echo "<th style='background: #1d85b3;color:white;font-size:14px;'>{$cellValue}</th>";

                    // Сразу после колонки зарплаты рисуем заголовок для SALARY_TYPE
                    if ($code === 'SALARY_VALUE') {
                        $stType = $arProps['SALARY_TYPE']['TYPE'] ?? 'L';
                        echo "<th style='background: #1d85b3;color:white;font-size:14px;'>Тип зарплаты</th>";
                    }
                }else {
                    echo "<td>" . htmlspecialchars((string)$cellValue) . "</td>";

                    switch ($type) {
                        case 'L'://Работаем со списками
                            $cellValue = trim(preg_replace('/\s+/u', ' ', (string)$cellValue));

                            $lowerVal = mb_strtolower($cellValue);
                            $foundId = null;

                            // 1. Сначала ищем 100% точное совпадение без учета регистра
                            foreach ($arProps[$code]['VALUES'] as $existingLabel => $enumId) {
                                if (mb_strtolower((string)$existingLabel) === $lowerVal) {
                                    $foundId = $enumId;
                                    break;
                                }
                            }

                            // 2. Если точного нет — проверяем, входит ли значение из CSV целиком в название из базы
                            if ($foundId === null) {
                                foreach ($arProps[$code]['VALUES'] as $existingLabel => $enumId) {
                                    if (mb_stripos((string)$existingLabel, $cellValue) !== false) {
                                        $foundId = $enumId;
                                        break;
                                    }
                                }
                            }

                            // 3. Если ни точного, ни вхождения нет — создаем новое значение в списке и добавляем в $arProps
                            if ($foundId === null) {
                                $baseXmlId = CUtil::translit($cellValue, 'ru', [
                                    'max_len'               => 12,
                                    'change_case'           => 'U',
                                    'replace_space'         => '_',
                                    'replace_other'         => '_',
                                    'delete_repeat_replace' => true,
                                ]);

                                $xmlId = $baseXmlId;
                                $counter = 1;
                                //Добиваемся уникального XMLId
                                while (isset($arProps[$code]['CODES'][$xmlId])) {
                                    $xmlId = $baseXmlId . '_' . $counter;
                                    $counter++;
                                }

                                $ibpenum = new CIBlockPropertyEnum;
                                $newId = (int)$ibpenum->Add([
                                    'PROPERTY_ID' => $arProps[$code]['ID'],
                                    'VALUE'       => $cellValue,
                                    'XML_ID'      => $xmlId,
                                ]);

                                if ($newId > 0) {
                                    $arProps[$code]['VALUES'][$cellValue] = $newId;
                                    $arProps[$code]['CODES'][$xmlId] = true;
                                    $foundId = $newId;
                                    $stats['NEW_ENUMS'][] = "[Список {$code}] Добавлено новое значение: «{$cellValue}» (ID: {$newId}, XML_ID: {$xmlId})";
                                }

                            }
                            $PROP[$code] = $foundId;
                            break;

                        case 'S'://Работаем со строкой (множественное значение или нет)
                            $cellValue = trim((string)$cellValue);

                            // 1. Особая обработка для зарплаты (разделяем на SALARY_TYPE и SALARY_VALUE)
                            if ($code === 'SALARY_VALUE') {
                                $salaryStr = trim(preg_replace('/\s+/u', ' ', (string)$cellValue));
                                $salaryTypeId = false;

                                // Если пусто, прочерк '-' или написано "по договоренности" — ставим тип "Договорная"
                                if ($salaryStr === '' || $salaryStr === '-' || mb_stripos($salaryStr, 'договор') !== false) {
                                    $salaryAmount = '';
                                    $salaryTypeId = $arProps['SALARY_TYPE']['VALUES']['Договорная'] ?? false;
                                } else {
                                    // Проверяем, указана ли сумма до вычета НДФЛ
                                    $isBeforeTax = (mb_stripos($salaryStr, 'до вычета') !== false);

                                    // Определяем тип по началу строки ("от", "до") или ставим "="
                                    if (preg_match('/^от\s+(.+)$/ui', $salaryStr, $matches)) {
                                        $salaryTypeId = $arProps['SALARY_TYPE']['VALUES']['ОТ'] ?? false;
                                        $rawNumber = $matches[1];
                                    } elseif (preg_match('/^до\s+(.+)$/ui', $salaryStr, $matches)) {
                                        $salaryTypeId = $arProps['SALARY_TYPE']['VALUES']['ДО'] ?? false;
                                        $rawNumber = $matches[1];
                                    } else {
                                        $salaryTypeId = $arProps['SALARY_TYPE']['VALUES']['='] ?? false;
                                        $rawNumber = $salaryStr;
                                    }

                                    // Оставляем только цифры
                                    $cleanDigits = preg_replace('/\D+/u', '', $rawNumber);

                                    // Если было указано "до вычета" — вычитаем 13% НДФЛ и округляем до целого рубля
                                    if ($cleanDigits !== '' && $isBeforeTax) {
                                        $salaryAmount = (string)round((int)$cleanDigits * 0.87);
                                    } else {
                                        $salaryAmount = $cleanDigits;
                                    }
                                }

                                $PROP['SALARY_TYPE'] = $salaryTypeId;
                                $PROP['SALARY_VALUE'] = $salaryAmount;
                                break;
                            }

                            // 2. Если свойство множественное (MULTIPLE === 'Y') — режем по буллиту "•", нумерации "1." или переносам строк
                            if (($arProps[$code]['MULTIPLE'] ?? 'N') === 'Y') {
                                if (mb_stripos($cellValue, '•') !== false) {
                                    $items = explode('•', $cellValue);
                                } elseif (preg_match('/(?:^|\s)1\.\s*/u', $cellValue)) {
                                    $items = preg_split('/(?:^|\s+)\d+\.\s*/u', $cellValue);
                                } else {
                                    $items = preg_split('/\R+/u', $cellValue);
                                }

                                // Убираем пустые элементы и лишние пробелы по краям каждого пункта
                                $items = array_filter(array_map('trim', $items), fn($item) => $item !== '');

                                // Обязательно оборачиваем каждый элемент в ['VALUE' => ...]
                                $cellValueNew = array_map(fn($item) => ['VALUE' => $item], array_values($items));
                                $PROP[$code] = $cellValueNew;
                                break;
                            }

                            // 3. Обычная одиночная строка (например, EMAIL)
                            $cellValue = trim(preg_replace('/\s+/u', ' ', $cellValue));
                            $PROP[$code] = $cellValue;
                            break;

                        default:

                        break;
                    }

                        // Если это была колонка зарплаты — выводим рядом ячейку с её типом (ОТ, ДО, =, Договорная) и ID
                        if ($code === 'SALARY_VALUE') {
                            $stId = $PROP['SALARY_TYPE'] ?? '';
                            echo "<td><b>SALARY_TYPE</b><br>ID: " . htmlspecialchars((string)$stId) . "</td>";
                        }

                }
        }

        echo "</tr>";

        //ГОТОВИМ ЗАПИСЬ
        $arLoadProductArray = [
            "MODIFIED_BY"       => $USER->GetID(),
            "IBLOCK_SECTION_ID" => false,
            "IBLOCK_ID"         => $IBLOCK_ID,
            "PROPERTY_VALUES"   => $PROP,
            "NAME"              => trim((string)($data[3] ?? '')),
            "ACTIVE"            => !empty(trim((string)end($data))) ? 'Y' : 'N',
        ];

        // Записываем в базу и рисуем проверочную строку только для строк с данными (пропуская шапку $rowNum === 1)
        if ($rowNum !== 1) {
            if ($PRODUCT_ID = $el->Add($arLoadProductArray)) {
                $stats['ADDED']++;
                // 1. Читаем системные поля (NAME, ACTIVE) напрямую из базы
                $savedFields = CIBlockElement::GetList(
                    [],
                    ['IBLOCK_ID' => $IBLOCK_ID, 'ID' => $PRODUCT_ID],
                    false,
                    false,
                    ['ID', 'NAME', 'ACTIVE']
                )->Fetch() ?: [];

                // 2. Читаем все свойства элемента напрямую из базы без кэша
                $savedProps = [];
                $rsDbProps = CIBlockElement::GetProperty($IBLOCK_ID, $PRODUCT_ID, ['sort' => 'asc'], []);
                while ($arProp = $rsDbProps->Fetch()) {
                    $pCode = $arProp['CODE'];
                    // Сразу берём текст списка (VALUE_ENUM), а если его нет — обычное значение (VALUE)
                    $val = !empty($arProp['VALUE_ENUM']) ? $arProp['VALUE_ENUM'] : $arProp['VALUE'];

                    if ($arProp['MULTIPLE'] === 'Y') {
                        if (!empty($val)) {
                            $savedProps[$pCode][] = $val;
                        }
                    } else {
                        $savedProps[$pCode] = $val;
                    }
                }


                // Рисуем вторую строку таблицы с реальными данными из базы (под тем же номером строки)
                echo "<tr style='font-size: 11px;'>";

                foreach ($data as $colIndex => $cellValue) {
                    if (!isset($columnMap[$colIndex])) {
                        continue;
                    }

                    $code = $columnMap[$colIndex];

                    // Достаём значение либо из системных полей (NAME, ACTIVE), либо напрямую из плоского массива $savedProps
                    if ($code === 'NAME' || $code === 'ACTIVE') {
                        $dbVal = $savedFields[$code] ?? '';
                    } else {
                        $dbVal = $savedProps[$code] ?? '';
                    }

                    // Проверяем, заполнено ли свойство в базе
                    $isFilled = is_array($dbVal) ? !empty($dbVal) : (trim((string)$dbVal) !== '');

                    // Если сумма зарплаты (SALARY_VALUE) пустая — считаем поле заполненным, если указан тип зарплаты (SALARY_TYPE)
                    if ($code === 'SALARY_VALUE' && !$isFilled) {
                        $stVal = $savedProps['SALARY_TYPE'] ?? '';
                        if (trim((string)$stVal) !== '') {
                            $isFilled = true;
                        }
                    }

                    $cellBg = $isFilled ? '#e8f5e9' : '#ffebee';

                    $formattedVal = is_array($dbVal)
                        ? "• " . implode("<br>• ", array_map('htmlspecialchars', $dbVal))
                        : htmlspecialchars((string)$dbVal);

                    echo "<td style='background: {$cellBg};border-bottom:3px solid black;'>{$formattedVal}</td>";

                    // Если это колонка зарплаты — сразу выводим рядом ячейку для SALARY_TYPE из БД
                    if ($code === 'SALARY_VALUE') {
                        $stVal    = $savedProps['SALARY_TYPE'] ?? '';
                        $stFilled = trim((string)$stVal) !== '';
                        $stBg     = $stFilled ? '#e8f5e9' : '#ffebee';

                        echo "<td style='background: {$stBg};border-bottom:3px solid black;'>" . htmlspecialchars((string)$stVal) . "</td>";
                    }
                }

                echo "</tr>";
            } else {
                $cleanError = strip_tags($el->LAST_ERROR);
                $errorMsg = "Строка №{$rowNum}: {$cleanError}";
                $stats['ERRORS'][] = $errorMsg;
                echo "<tr><td colspan='15' style='color: red;'>Ошибка добавления (строка {$rowNum}): {$el->LAST_ERROR}</td></tr>";
            }
        }



    }
    echo "</table>";
    fclose($handle);

    // Выводим итоговую статистику в виде таблицы
    $errorsCount = count($stats['ERRORS']);
    $newEnumsCount = count($stats['NEW_ENUMS']);
    $errorsColor = ($errorsCount === 0) ? 'green' : 'red';

    echo "<h3 style='font-family: sans-serif; margin-top: 25px;'>Итоги импорта вакансий</h3>";
    echo "<table class='vac-table' style='min-width: 450px; margin-bottom: 20px;'>";
    echo "<tr>
            <th style='background: #1d85b3; color: white; text-align: left;'>Показатель</th>
            <th style='background: #1d85b3; color: white; text-align: center;'>Значение</th>
          </tr>";
    echo "<tr>
            <td>Всего строк с данными в файле</td>
            <td style='text-align: center; font-weight: bold;'>{$stats['TOTAL_ROWS']}</td>
          </tr>";
    echo "<tr>
            <td>Успешно добавлено в инфоблок</td>
            <td style='text-align: center; font-weight: bold; color: green;'>{$stats['ADDED']}</td>
          </tr>";
    echo "<tr>
            <td>Добавлено новых значений в списки</td>
            <td style='text-align: center; font-weight: bold; color: #1565c0;'>{$newEnumsCount}</td>
          </tr>";
    echo "<tr>
            <td>Ошибок при импорте</td>
            <td style='text-align: center; font-weight: bold; color: {$errorsColor};'>{$errorsCount}</td>
          </tr>";

    if (!empty($stats['NEW_ENUMS'])) {
        $enumsHtml = implode('<br>', array_map('htmlspecialchars', $stats['NEW_ENUMS']));
        echo "<tr>
                <td style='vertical-align: top;'><b>Новые значения в списках</b></td>
                <td style='color: #1565c0;'>{$enumsHtml}</td>
              </tr>";
    }

    if (!empty($stats['ERRORS'])) {
        $errorsHtml = implode('<br>', array_map('htmlspecialchars', $stats['ERRORS']));
        echo "<tr>
                <td style='vertical-align: top;'><b>Журнал ошибок</b></td>
                <td style='background: #ffebee; color: #c62828;'>{$errorsHtml}</td>
              </tr>";
    }

    echo "</table>";

}


