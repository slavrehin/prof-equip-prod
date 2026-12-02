<?php
/**
 * Fresco Maggiore: 9 халатов в раздел «Халаты» (halaty) каталога (IBLOCK_ID=11).
 * Задача Bitrix24 №9769. Данные — products.json рядом с файлом (источник: «Описания халатов.docx»).
 *
 * Карточка повторяет уже существующие халаты Fresco Maggiore (ID 2421–2430):
 *   NAME (= H1), CODE, PREVIEW_TEXT (производитель/состав/фасон/дизайн/цвет), DETAIL_TEXT (описание),
 *   свойства по отдельности (не SPECS), BRAND + PROIZVODITEL, товар каталога без цены («Запросить стоимость»).
 * Фото — отдельной партией local/deploy/product_photos/batches/halaty_fresco_20261202 (после этого импорта).
 *
 * Запуск (из корня сайта; локально — в контейнере web, на проде — sudo -u www-data):
 *   php local/deploy/halaty_fresco_20261202/import.php --dry [--show-props] [--only=<slug>]
 *   php local/deploy/halaty_fresco_20261202/import.php --log=/path/rollback.json
 *   откат: php local/deploy/halaty_fresco_20261202/import.php --rollback=/path/rollback.json
 * Идемпотентен: товар ищется по CODE, повторный запуск обновляет поля теми же значениями.
 * Откат удаляет только созданные этим запуском товары (созданные значения списков остаются).
 */
if (PHP_SAPI !== 'cli') { exit(1); }
$_SERVER['DOCUMENT_ROOT'] = ($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 3);
$_SERVER['SERVER_NAME'] = ($_SERVER['SERVER_NAME'] ?? '') ?: 'prof-equip.ru';
$_SERVER['REQUEST_METHOD'] = ($_SERVER['REQUEST_METHOD'] ?? '') ?: 'GET';
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

\CModule::IncludeModule('iblock');
\CModule::IncludeModule('catalog');
global $DB;

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) { $opts[$m[1]] = $m[2] ?? true; }
}
$dry = isset($opts['dry']);
$only = $opts['only'] ?? null;
$logFile = $opts['log'] ?? '';

const IBLOCK_ID = 11;
const BRANDS_IBLOCK_ID = 14;
const SECTION_CODE = 'halaty';
const BRAND_CODE = 'fresco-maggiore';
const BRAND_ENUM = 'Fresco Maggiore';

function clearCache(): void
{
    foreach (['cache', 'managed_cache', 'stack_cache'] as $d) {
        foreach (glob($_SERVER['DOCUMENT_ROOT'] . "/bitrix/$d/*") ?: [] as $f) { \Bitrix\Main\IO\Directory::deleteDirectory($f); }
    }
}

function sectionsOf(int $id): array
{
    global $DB;
    $r = [];
    $rs = $DB->Query("SELECT IBLOCK_SECTION_ID FROM b_iblock_section_element WHERE IBLOCK_ELEMENT_ID=$id AND ADDITIONAL_PROPERTY_ID IS NULL ORDER BY IBLOCK_SECTION_ID");
    while ($x = $rs->Fetch()) { $r[] = (int) $x['IBLOCK_SECTION_ID']; }
    return $r;
}

$props = [];
$rs = \CIBlockProperty::GetList([], ['IBLOCK_ID' => IBLOCK_ID]);
while ($p = $rs->Fetch()) { $props[$p['CODE']] = $p; }
foreach (['BRAND', 'PROIZVODITEL', 'TIP_TOVARA'] as $code) {
    if (empty($props[$code])) { throw new RuntimeException("Нет свойства $code."); }
}

// ---------- откат ----------
if (!empty($opts['rollback'])) {
    $log = json_decode(file_get_contents($opts['rollback']), true, 512, JSON_THROW_ON_ERROR);
    foreach ($log['created'] ?? [] as $code => $id) {
        $id = (int) $id;
        $row = $DB->Query("SELECT CODE FROM b_iblock_element WHERE ID=$id")->Fetch();
        if (!$row) { echo "нет ID=$id ($code), пропуск\n"; continue; }
        if ($row['CODE'] !== $code) { throw new RuntimeException("ID=$id: CODE {$row['CODE']} ≠ $code — откат остановлен"); }
        if (!$dry) {
            if (!\CIBlockElement::Delete($id)) { throw new RuntimeException("ID=$id не удалён"); }
        }
        echo ($dry ? '[dry] ' : '') . "удалён $code ID=$id\n";
    }
    if (!$dry) { clearCache(); echo "Кэш очищен\n"; }
    exit(0);
}

if (!$dry && $logFile === '') { throw new RuntimeException('Укажите --log=/path/rollback.json (или --dry)'); }
if (!$dry && is_file($logFile)) { throw new RuntimeException("Лог $logFile уже существует — укажите новый файл"); }

$data = json_decode(file_get_contents(__DIR__ . '/products.json'), true, 512, JSON_THROW_ON_ERROR);

$enumBrand = \CIBlockPropertyEnum::GetList([], ['PROPERTY_ID' => $props['PROIZVODITEL']['ID'], 'VALUE' => BRAND_ENUM])->Fetch();
if (!$enumBrand) { throw new RuntimeException('Нет значения ' . BRAND_ENUM . ' у PROIZVODITEL'); }

$brand = \CIBlockElement::GetList([], ['IBLOCK_ID' => BRANDS_IBLOCK_ID, '=CODE' => BRAND_CODE], false, false, ['ID'])->Fetch();
if (!$brand) { throw new RuntimeException('Нет бренда ' . BRAND_CODE . ' в инфоблоке брендов.'); }
$brandId = (int) $brand['ID'];

$section = \CIBlockSection::GetList([], ['IBLOCK_ID' => IBLOCK_ID, '=CODE' => SECTION_CODE], false, ['ID'])->Fetch();
if (!$section) { throw new RuntimeException('Нет раздела ' . SECTION_CODE); }
$sectionId = (int) $section['ID'];

$enumCache = [];
/** Значение списочного свойства: существующее или новое (как в админке). */
$resolveEnum = static function (array $prop, string $value) use (&$enumCache, $dry): ?int {
    $key = $prop['ID'] . ':' . mb_strtolower($value);
    if (isset($enumCache[$key])) { return $enumCache[$key]; }
    $rs = \CIBlockPropertyEnum::GetList([], ['PROPERTY_ID' => $prop['ID'], 'VALUE' => $value]);
    while ($e = $rs->Fetch()) {
        if (mb_strtolower($e['VALUE']) === mb_strtolower($value)) { return $enumCache[$key] = (int) $e['ID']; }
    }
    if ($dry) { echo "      [dry] новое значение «{$value}» для {$prop['CODE']}\n"; return null; }
    $id = \CIBlockPropertyEnum::Add(['PROPERTY_ID' => $prop['ID'], 'VALUE' => $value, 'DEF' => 'N']);
    if (!$id) { throw new RuntimeException("{$prop['CODE']}: не создано значение «{$value}»"); }
    return $enumCache[$key] = (int) $id;
};

// предварительная проверка всего файла до любых записей
$slugs = [];
foreach ($data['products'] as $p) {
    if (isset($slugs[$p['slug']])) { throw new RuntimeException("дубль slug {$p['slug']}"); }
    $slugs[$p['slug']] = true;
    foreach ($p['props'] as $code => $v) {
        if (empty($props[$code])) { throw new RuntimeException("{$p['slug']}: нет свойства $code"); }
        if ($props[$code]['ACTIVE'] !== 'Y') { throw new RuntimeException("{$p['slug']}: свойство $code отключено (ACTIVE=N) — значение не запишется"); }
        if (trim((string) $v) === '') { throw new RuntimeException("{$p['slug']}: пустое значение $code"); }
    }
    if (trim($p['title']) === '' || trim($p['detail_html']) === '') { throw new RuntimeException("{$p['slug']}: пустые тексты"); }
    if (trim($p['seo']['title'] ?? '') === '' || trim($p['seo']['description'] ?? '') === '') { throw new RuntimeException("{$p['slug']}: нет SEO title/description"); }
    if (mb_strlen($p['seo']['description']) > 300) { throw new RuntimeException("{$p['slug']}: meta_description длиннее 300"); }
}

$log = ['site' => $_SERVER['SERVER_NAME'], 'started' => date('c'), 'created' => [], 'updated' => []];
$saveLog = static function () use (&$log, $logFile, $dry) {
    if (!$dry) { file_put_contents($logFile, json_encode($log, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)); }
};
$saveLog();

foreach ($data['products'] as $p) {
    if ($only && $only !== $p['slug']) { continue; }
    $existing = \CIBlockElement::GetList([], ['IBLOCK_ID' => IBLOCK_ID, '=CODE' => $p['slug'], 'CHECK_PERMISSIONS' => 'N'], false, false, ['ID', 'ACTIVE'])->Fetch();
    $dupName = $DB->Query("SELECT ID, CODE FROM b_iblock_element WHERE IBLOCK_ID=" . IBLOCK_ID . " AND NAME='" . $DB->ForSql($p['title']) . "'"
        . ($existing ? " AND ID<>{$existing['ID']}" : ''))->Fetch();
    if ($dupName) { throw new RuntimeException("{$p['slug']}: такое же название у ID={$dupName['ID']} ({$dupName['CODE']})"); }

    if ($dry) {
        echo "[dry] {$p['slug']} → " . ($existing ? "update ID={$existing['ID']}" : 'create') . ', ' . count($p['props']) . " свойств\n";
        if (isset($opts['show-props'])) {
            foreach ($p['props'] as $code => $v) {
                echo "      $code: $v\n";
                if ($props[$code]['PROPERTY_TYPE'] === 'L') { $resolveEnum($props[$code], (string) $v); }
            }
            echo $p['preview_html'], "\n";
        }
        continue;
    }

    $fields = [
        'IBLOCK_ID' => IBLOCK_ID,
        'IBLOCK_SECTION_ID' => $sectionId,
        'IBLOCK_SECTION' => [$sectionId],
        'NAME' => $p['title'],
        'CODE' => $p['slug'],
        'PREVIEW_TEXT' => $p['preview_html'],
        'PREVIEW_TEXT_TYPE' => 'html',
        'DETAIL_TEXT' => $p['detail_html'],
        'DETAIL_TEXT_TYPE' => 'html',
    ];
    $el = new \CIBlockElement();
    if ($existing) {
        $id = (int) $existing['ID'];
        if (!$el->Update($id, $fields)) { throw new RuntimeException("{$p['slug']}: update: " . $el->LAST_ERROR); }
        $log['updated'][$p['slug']] = $id;
        $status = 'updated';
    } else {
        $fields['ACTIVE'] = 'Y';
        $fields['SORT'] = 500;
        $fields['PROPERTY_VALUES'] = [];
        $id = (int) $el->Add($fields);
        if (!$id) { throw new RuntimeException("{$p['slug']}: add: " . $el->LAST_ERROR); }
        $log['created'][$p['slug']] = $id;
        $status = 'created';
    }
    $saveLog();

    if (!\CCatalogProduct::GetByID($id)) {
        \CCatalogProduct::Add(['ID' => $id, 'QUANTITY' => 0, 'MEASURE' => 796]);
    }

    $values = [
        'BRAND' => [$brandId],
        'PROIZVODITEL' => (int) $enumBrand['ID'],
        'TIP_TOVARA' => $resolveEnum($props['TIP_TOVARA'], 'Халаты'),
    ];
    foreach ($p['props'] as $code => $v) {
        $prop = $props[$code];
        if ($prop['PROPERTY_TYPE'] === 'L') {
            $enumId = $resolveEnum($prop, (string) $v);
            $values[$code] = $prop['MULTIPLE'] === 'Y' ? [$enumId] : $enumId;
        } else {
            $values[$code] = (string) $v;
        }
    }
    \CIBlockElement::SetPropertyValuesEx($id, IBLOCK_ID, $values);
    \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(IBLOCK_ID, $id);

    // SEO: та же формула, что у остальных товаров каталога (local/deploy/product_meta_2026_11_16/fill.php)
    $tpl = new \Bitrix\Iblock\InheritedProperty\ElementTemplates(IBLOCK_ID, $id);
    $tpl->set(['ELEMENT_META_TITLE' => $p['seo']['title'], 'ELEMENT_META_DESCRIPTION' => $p['seo']['description']]);
    (new \Bitrix\Iblock\InheritedProperty\ElementValues(IBLOCK_ID, $id))->clearValues();

    // проверка по базе, а не по коду возврата
    $chk = $DB->Query("SELECT NAME, IBLOCK_SECTION_ID, ACTIVE FROM b_iblock_element WHERE ID=$id")->Fetch();
    $secs = sectionsOf($id);
    $propCnt = (int) $DB->Query("SELECT COUNT(DISTINCT IBLOCK_PROPERTY_ID) c FROM b_iblock_element_property WHERE IBLOCK_ELEMENT_ID=$id")->Fetch()['c'];
    $prodOk = (bool) $DB->Query("SELECT ID FROM b_catalog_product WHERE ID=$id")->Fetch();
    $seoValues = (new \Bitrix\Iblock\InheritedProperty\ElementValues(IBLOCK_ID, $id))->getValues();
    $seoOk = trim((string) ($seoValues['ELEMENT_META_TITLE'] ?? '')) === $p['seo']['title']
        && trim((string) ($seoValues['ELEMENT_META_DESCRIPTION'] ?? '')) === $p['seo']['description'];
    $expected = count($values);
    if ($chk['NAME'] !== $p['title'] || (int) $chk['IBLOCK_SECTION_ID'] !== $sectionId || $secs !== [$sectionId]
        || $propCnt < $expected || !$prodOk || !$seoOk) {
        throw new RuntimeException("{$p['slug']}: запись не сошлась (раздел {$chk['IBLOCK_SECTION_ID']}, привязки " . implode(',', $secs) . ", свойств $propCnt из $expected, товар " . (int) $prodOk . ", SEO " . (int) $seoOk . ')');
    }
    echo "$status {$p['slug']} → ID=$id, ACTIVE={$chk['ACTIVE']}, свойств $propCnt\n";
}

if (!$dry) {
    $log['finished'] = date('c');
    $saveLog();
    clearCache();
    echo "Кэш очищен. Лог отката: $logFile\n";
}
