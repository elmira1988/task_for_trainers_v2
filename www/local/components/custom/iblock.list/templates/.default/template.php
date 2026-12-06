<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var array $arParams
 * @var array $arResult
 * @var CMain $APPLICATION
 *
 *
 * $arParams = [
 * 'IBLOCK_TYPE'    => 'CONTENT_RU',
 * 'IBLOCK_ID'      => 0,
 * 'ELEMENTS_COUNT' => 10,
 * 'FILTER_NAME'    => 'arrFilter',
 * 'CACHE_TYPE'     => 'A',
 * 'CACHE_TIME'     => 36000000,
 * 'CACHE_FILTER'   => false,
 * // + системные ключи Битрикса (например, '~IBLOCK_TYPE', 'COMPONENT_TEMPLATE' и т.д.)
 * ];
 *
 */
?>
<div style="margin-bottom: 20px; padding: 12px 16px; background: #f8f9fa; border-left: 4px solid #2fc6f6; font-size: 14px;">
    <strong>Режим выборки:</strong>
    <?php if ($arParams['IBLOCK_ID'] > 0): ?>
        Элементы конкретного инфоблока (ID: <code><?= (int)$arParams['IBLOCK_ID'] ?></code>)
    <?php else: ?>
        Все активные инфоблоки типа <code><?= htmlspecialcharsbx($arParams['IBLOCK_TYPE']) ?></code>
    <?php endif; ?>
</div>

<?php if (empty($arResult['ITEMS'])): ?>
    <p>Активные элементы в выбранных инфоблоках не найдены.</p>
    <?php return; ?>
<?php endif; ?>

<?php foreach ($arResult['ITEMS'] as $iblockId => $items): ?>
    <?php $iblockName = $arResult['IBLOCKS'][$iblockId]['NAME'] ?? ('Инфоблок #' . $iblockId); ?>

    <div style="margin-bottom: 20px; padding: 16px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff;">
        <h3 style="margin: 0 0 12px; padding-bottom: 8px; border-bottom: 1px solid #edf2f7;">
            <?= htmlspecialcharsbx($iblockName) ?>
            <span style="font-size: 13px; font-weight: normal; color: #718096;">(IBLOCK_ID: <?= (int)$iblockId ?>)</span>
        </h3>

        <ul style="margin: 0; padding-left: 20px;">
            <?php foreach ($items as $item): ?>
                <li style="margin-bottom: 6px;">
                    <strong><?= htmlspecialcharsbx($item['NAME']) ?></strong>
                    <span style="font-size: 12px; color: #a0aec0;">[ID: <?= (int)$item['ID'] ?>]</span>
                    <?php if (!empty($item['PREVIEW_TEXT'])): ?>
                        <div style="font-size: 13px; color: #4a5568; margin-top: 2px;">
                            <?= $item['PREVIEW_TEXT'] ?>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endforeach; ?>
