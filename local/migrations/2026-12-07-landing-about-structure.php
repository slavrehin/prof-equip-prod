<?php
/**
 * Страница «О компании» (/o-kompanii/) на компоненте лендинга направлений custom:direction.landing
 * (Б24 #9801): та же стилистика, что у «Прачечной», «Текстиля» и «Кухни».
 *
 * Инфоблок aboutpage (элемент CODE=about) уже есть. Его прежнее свойство TEXT_BLOCKS не трогаем.
 * Добавляются свойства лендинга LAND_* и вкладка «Лендинг», плюс привязки «Портфолио» (PROJECTS)
 * и «Производители» (BRANDS) — у направлений они были свои, у aboutpage их не было.
 *
 * Содержимое вкладки «Лендинг» заливается отдельно: local/deploy/landing_about/import.php.
 * Идемпотентна: свойства ищутся по CODE.
 */

call_user_func(static function () {

global $DB;

CModule::IncludeModule('iblock');

$ibAbout = (int)(\CIBlock::GetList([], ['CODE' => 'aboutpage', 'CHECK_PERMISSIONS' => 'N'])->Fetch()['ID'] ?? 0);
$ibProjects = (int)(\CIBlock::GetList([], ['CODE' => 'projects', 'CHECK_PERMISSIONS' => 'N'])->Fetch()['ID'] ?? 0);
$ibBrands = (int)(\CIBlock::GetList([], ['CODE' => 'brands', 'CHECK_PERMISSIONS' => 'N'])->Fetch()['ID'] ?? 0);
if (!$ibAbout || !$ibProjects || !$ibBrands) {
    throw new \RuntimeException('Не найден инфоблок aboutpage, projects или brands');
}

echo "Свойства лендинга в инфоблоке «О компании» (ID=$ibAbout):\n";
$ids = profequip_LandingEnsureDirectionProps($ibAbout);

$prop = new \CIBlockProperty();
foreach ([
    'PROJECTS' => ['Портфолио', $ibProjects, 'Блок «Реализованные проекты»: карточки в порядке выбора.'],
    'BRANDS' => ['Производители', $ibBrands, 'Лента логотипов в блоке «Наши бренды», в порядке выбора.'],
] as $code => [$name, $linkIb, $hint]) {
    $row = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $ibAbout, 'CODE' => $code])->Fetch();
    if ($row) {
        $ids[$code] = (int)$row['ID'];
        continue;
    }
    $id = $prop->Add([
        'IBLOCK_ID' => $ibAbout, 'CODE' => $code, 'NAME' => $name, 'HINT' => $hint, 'ACTIVE' => 'Y', 'SORT' => 790,
        'PROPERTY_TYPE' => 'E', 'MULTIPLE' => 'Y', 'LINK_IBLOCK_ID' => $linkIb, 'FILTRABLE' => 'N',
    ]);
    if (!$id) {
        throw new \RuntimeException("Не создано свойство $code: " . $prop->LAST_ERROR);
    }
    $ids[$code] = (int)$id;
}
// вкладка «Лендинг» — вместе с привязками проектов и брендов
profequip_LandingEnsureFormTab($ibAbout, $ids);

foreach ($ids as $code => $propId) {
    echo "  $code (ID=$propId)\n";
}

$n = (int)$DB->Query("SELECT COUNT(*) C FROM b_iblock_property WHERE IBLOCK_ID = $ibAbout AND CODE LIKE 'LAND\\_%'")->Fetch()['C'];
if ($n < 12) {
    throw new \RuntimeException("В инфоблоке «О компании» $n свойств лендинга, ожидалось не меньше 12");
}
echo "Структура лендинга «О компании» готова ($n свойств LAND_*).\n";

});
