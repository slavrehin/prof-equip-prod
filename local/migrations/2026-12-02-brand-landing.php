<?php
/**
 * Посадочные страницы брендов (/brends/<код>/) — задача Б24 №9773 «Оформление бренда на сайте».
 *
 * Создаёт на инфоблоке «Бренды» свойства BLAND_* (вкладка «Лендинг» в карточке бренда):
 * заголовки и тексты блоков, серии, карточки, преимущества, где используют. Схема полей —
 * profequip_BrandLandingSchema() в local/php_interface/include/brand_landing_editor.php,
 * вывод — компонент custom:brand.landing.
 *
 * Свойства общие для всех брендов, но посадка показывается только там, где она заполнена:
 * у остальных брендов страница остаётся прежней (каталог и текст под ним).
 *
 * Содержимое по SAYL заливается отдельно: local/deploy/landing_brand_sayl/import.php.
 * Идемпотентна: profequip_BrandLandingEnsureProps ищет свойства по CODE.
 */

call_user_func(static function () {

global $DB;

CModule::IncludeModule('iblock');

if (!function_exists('profequip_BrandLandingEnsureProps')) {
    throw new \RuntimeException('Нет profequip_BrandLandingEnsureProps — не подключён include/brand_landing_editor.php');
}

$ibBrands = (int)(\CIBlock::GetList([], ['CODE' => 'brands', 'CHECK_PERMISSIONS' => 'N'])->Fetch()['ID'] ?? 0);
if (!$ibBrands) {
    throw new \RuntimeException('Не найден инфоблок brands');
}

echo "Свойства посадки в инфоблоке «Бренды» (ID=$ibBrands):\n";
foreach (profequip_BrandLandingEnsureProps($ibBrands) as $code => $propId) {
    echo "  $code (ID=$propId)\n";
}

$expected = count(profequip_BrandLandingSchema());
$n = (int)$DB->Query("SELECT COUNT(*) C FROM b_iblock_property WHERE IBLOCK_ID = $ibBrands AND CODE LIKE 'BLAND\\_%'")->Fetch()['C'];
if ($n < $expected) {
    throw new \RuntimeException("В инфоблоке «Бренды» $n свойств посадки, ожидалось $expected");
}

BXClearCache(true, '/profequip/brand_landing/');
\CIBlock::clearIblockTagCache($ibBrands);

echo "Структура посадки брендов готова ($n свойств BLAND_*).\n";

});
