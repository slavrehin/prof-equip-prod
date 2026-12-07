<?php
/**
 * «О компании» (инфоблок aboutpage, Б24 #9801): убрать из карточки элемента в админке
 * то, что осталось от прежней версии страницы и не используется лендингом.
 *
 * 1. Свойства, которых нет на странице, деактивируются (ACTIVE=N) — значения не удаляются,
 *    вернуть можно галочкой «Активность» в настройках свойства:
 *    TEXT_BLOCKS (текст прежней страницы) и пустые LAND_* других лендингов.
 * 2. Общая раскладка формы элемента: «Страница» (активность, название, код, сортировка),
 *    «Лендинг» (всё содержимое страницы), «SEO». Вкладки «Анонс», «Подробно», «Разделы» и т. п.
 *    скрыты — страница их не выводит.
 *
 * Идемпотентна: свойства ищутся по CODE, раскладка перезаписывается целиком.
 */

call_user_func(static function () {

CModule::IncludeModule('iblock');

$ib = (int)(\CIBlock::GetList([], ['CODE' => 'aboutpage', 'CHECK_PERMISSIONS' => 'N'])->Fetch()['ID'] ?? 0);
if (!$ib) {
    throw new \RuntimeException('Не найден инфоблок aboutpage');
}

$props = [];
$rs = \CIBlockProperty::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => $ib]);
while ($p = $rs->Fetch()) {
    $props[$p['CODE']] = $p;
}

// что выводит страница — в этом порядке и на вкладке «Лендинг»
$keep = ['LAND_BLOCKS', 'LAND_SLIDES', 'LAND_ADVANTAGES', 'PROJECTS', 'LAND_LIBRARY', 'LAND_GUARANTEE',
    'BRANDS', 'LAND_STEPS', 'LAND_MAT_NEWS'];
$hide = ['TEXT_BLOCKS', 'LAND_CLIENTS', 'LAND_SOLUTIONS', 'LAND_CATS', 'LAND_NOVELTIES', 'LAND_CERTS',
    'LAND_TECH', 'LAND_COMPARE', 'LAND_REVIEWS', 'LAND_FAQ', 'LAND_MAT_BLOG'];

foreach ($keep as $code) {
    if (empty($props[$code])) {
        throw new \RuntimeException("Нет свойства $code — сначала 2026-12-07-landing-about-structure.php");
    }
}

$obProp = new \CIBlockProperty();
foreach ($hide as $code) {
    if (empty($props[$code]) || $props[$code]['ACTIVE'] === 'N') {
        continue;
    }
    if (!$obProp->Update($props[$code]['ID'], ['IBLOCK_ID' => $ib, 'ACTIVE' => 'N'])) {
        throw new \RuntimeException("Не отключено свойство $code: " . $obProp->LAST_ERROR);
    }
    echo "  отключено: $code ({$props[$code]['NAME']})\n";
}

// раскладка формы элемента: поля — «код--#--подпись», через «--,--»; вкладки — через «--;--»
$tab = static fn(string $id, string $title, array $fields): string
    => implode('--,--', array_merge([$id . '--#--' . $title], array_map(
        static fn($k, $v) => $k . '--#--' . $v, array_keys($fields), $fields
    ))) . '--;--';

$land = [];
foreach ($keep as $code) {
    $land['PROPERTY_' . $props[$code]['ID']] = $props[$code]['NAME'];
}
$tabs = $tab('edit1', 'Страница', [
        'ID' => 'ID', 'DATE_CREATE' => 'Создан', 'TIMESTAMP_X' => 'Изменён',
        'ACTIVE' => 'Активность', 'NAME' => '*Название', 'CODE' => 'Символьный код', 'SORT' => 'Сортировка',
    ])
    . $tab('edit_landing', 'Лендинг', $land)
    . $tab('edit14', 'SEO', [
        'IPROPERTY_TEMPLATES_ELEMENT_META_TITLE' => 'Заголовок окна браузера (title)',
        'IPROPERTY_TEMPLATES_ELEMENT_META_DESCRIPTION' => 'Описание страницы (description)',
        'IPROPERTY_TEMPLATES_ELEMENT_META_KEYWORDS' => 'Ключевые слова (keywords)',
        'IPROPERTY_TEMPLATES_ELEMENT_PAGE_TITLE' => 'Заголовок страницы (H1)',
    ]);

\CUserOptions::SetOption('form', 'form_element_' . $ib, ['tabs' => $tabs], true);

// проверка запросом к базе
global $DB;
$row = $DB->Query("SELECT VALUE FROM b_user_option WHERE CATEGORY = 'form' AND NAME = 'form_element_$ib' AND COMMON = 'Y'")->Fetch();
$val = $row ? unserialize($row['VALUE'], ['allowed_classes' => false]) : null;
if (!is_array($val) || ($val['tabs'] ?? '') !== $tabs) {
    throw new \RuntimeException('Раскладка формы не сохранилась');
}
$left = (int)$DB->Query("SELECT COUNT(*) C FROM b_iblock_property WHERE IBLOCK_ID = $ib AND ACTIVE = 'Y' AND CODE IN ('" . implode("','", $hide) . "')")->Fetch()['C'];
if ($left) {
    throw new \RuntimeException("Остались активными $left лишних свойств");
}
echo "Карточка «О компании»: вкладки «Страница», «Лендинг», «SEO»; лишние свойства отключены.\n";

});
