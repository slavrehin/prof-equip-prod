<?php
/**
 * Посадка бренда: свойство «Посадка: категории каталога» (BLAND_CATS) и надзаголовок
 * первого экрана — правки по итогам просмотра SAYL на dev (задача Б24 №9773).
 *
 * На посадке вместо подробного списка товаров с фильтром выводятся карточки-ссылки на
 * разделы каталога. Поле надзаголовка добавляется в уже существующее свойство
 * BLAND_BLOCKS (это JSON, структура в коде), поэтому миграции тут не требуется —
 * создаётся только новое свойство BLAND_CATS.
 *
 * Идемпотентна: profequip_BrandLandingEnsureProps ищет свойства по CODE и дозаводит
 * недостающие, существующие не трогает.
 */

call_user_func(static function () {

global $DB;

CModule::IncludeModule('iblock');

$ibBrands = (int)(\CIBlock::GetList([], ['CODE' => 'brands', 'CHECK_PERMISSIONS' => 'N'])->Fetch()['ID'] ?? 0);
if (!$ibBrands) {
    throw new \RuntimeException('Не найден инфоблок brands');
}

foreach (profequip_BrandLandingEnsureProps($ibBrands) as $code => $propId) {
    echo "  $code (ID=$propId)\n";
}

if (!$DB->Query("SELECT 1 FROM b_iblock_property WHERE IBLOCK_ID = $ibBrands AND CODE = 'BLAND_CATS'")->Fetch()) {
    throw new \RuntimeException('Свойство BLAND_CATS не создано');
}

BXClearCache(true, '/profequip/brand_landing/');
\CIBlock::clearIblockTagCache($ibBrands);

echo "Свойство категорий каталога у посадок брендов готово.\n";

});
