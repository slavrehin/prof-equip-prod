<?php
/**
 * Возврат состава каталога (IBLOCK_ID=11) к бэкапу старого сервера от 31.10.2026:
 *  1) создаёт 9 разделов, удалённых после падения Beget (родители уже есть);
 *  2) создаёт заново 102 карточки, которые были в бэкапе и исчезли с сайта;
 *  3) деактивирует карточки, заведённые после 31.10, кроме перечисленных в keep.json.
 *
 * Данные: restore.json (выгружен из oct31_old_server_bitrix_db.sql.gz), фото карточек ставит
 * import.php этой же партии — после создания элементов он их увидит (present_now в plan.json
 * не используется для существующих элементов, они ищутся по CODE).
 *
 * Значения свойств переносятся логически, а не по ID: списки (L) ищутся по XML_ID, затем по
 * тексту значения; отсутствующие значения списков создаются (--add-enums, по умолчанию да).
 * Привязки BRAND (E) ищутся по CODE бренда в инфоблоке 14. Свойств, которых нет в текущем
 * инфоблоке, в выгрузке 8 — их значения пропускаются и выводятся в отчёте.
 *
 * Запуск из корня сайта:
 *   php local/deploy/catalog_oct31_20261202/restore.php --dry
 *   php local/deploy/catalog_oct31_20261202/restore.php --log=/path/restore_rollback.json
 *   откат:  php local/deploy/catalog_oct31_20261202/restore.php --rollback=/path/restore_rollback.json
 *     (деактивирует созданные карточки и возвращает активность изменённым; разделы и значения
 *      списков не удаляются — они безвредны и могут уже использоваться)
 */
if (PHP_SAPI !== 'cli') { exit(1); }
$_SERVER['DOCUMENT_ROOT'] = ($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 3);
$_SERVER['SERVER_NAME'] = ($_SERVER['SERVER_NAME'] ?? '') ?: 'prof-equip.ru';
$_SERVER['REQUEST_METHOD'] = ($_SERVER['REQUEST_METHOD'] ?? '') ?: 'GET';
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
\CModule::IncludeModule('iblock');
global $DB;

const CATALOG_IBLOCK_ID = 11;
const BRANDS_IBLOCK_ID = 14;

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) { $opts[$m[1]] = $m[2] ?? true; }
}
$dry = !empty($opts['dry']);
$addEnums = !isset($opts['add-enums']) || $opts['add-enums'] !== 'no';

// ---------- откат ----------
if (!empty($opts['rollback'])) {
    $log = json_decode((string) file_get_contents($opts['rollback']), true);
    $n = 0;
    foreach ($log['created_elements'] ?? [] as $id => $code) {
        $DB->Query('UPDATE b_iblock_element SET ACTIVE=\'N\', TIMESTAMP_X=NOW() WHERE ID=' . (int) $id);
        echo "скрыт созданный $id $code\n"; $n++;
    }
    foreach ($log['activity'] ?? [] as $id => $row) {
        $DB->Query(sprintf('UPDATE b_iblock_element SET ACTIVE=\'%s\', TIMESTAMP_X=NOW() WHERE ID=%d',
            $row['was'] === 'Y' ? 'Y' : 'N', (int) $id));
        echo "активность возвращена {$row['code']}: {$row['was']}\n"; $n++;
    }
    CIBlock::clearIblockTagCache(CATALOG_IBLOCK_ID);
    echo "ОТКАЧЕНО записей: $n\n";
    exit(0);
}
if (!$dry && empty($opts['log'])) { fwrite(STDERR, "Укажите --log=путь.json для отката\n"); exit(1); }

$data = json_decode((string) file_get_contents(__DIR__ . '/restore.json'), true);
$keep = json_decode((string) file_get_contents(__DIR__ . '/keep.json'), true);
if (!is_array($data) || !is_array($keep)) { fwrite(STDERR, "Не читается restore.json или keep.json\n"); exit(1); }

$sectionId = function (string $code) {
    if ($code === '') { return 0; }
    $r = CIBlockSection::GetList([], ['IBLOCK_ID' => CATALOG_IBLOCK_ID, '=CODE' => $code, 'CHECK_PERMISSIONS' => 'N'], false, ['ID'])->Fetch();
    return (int) ($r['ID'] ?? 0);
};
$elementId = function (string $code, int $iblock = CATALOG_IBLOCK_ID) {
    $r = CIBlockElement::GetList([], ['IBLOCK_ID' => $iblock, '=CODE' => $code, 'CHECK_PERMISSIONS' => 'N'], false, false, ['ID'])->Fetch();
    return (int) ($r['ID'] ?? 0);
};

// свойства текущего инфоблока: код → [ID, тип, список значений]
$propsNow = [];
$r = CIBlockProperty::GetList([], ['IBLOCK_ID' => CATALOG_IBLOCK_ID]);
while ($p = $r->Fetch()) { $propsNow[$p['CODE']] = ['ID' => (int) $p['ID'], 'TYPE' => $p['PROPERTY_TYPE']]; }
$enumCache = [];
$enumsOf = function (string $code) use (&$enumCache, $propsNow) {
    if (isset($enumCache[$code])) { return $enumCache[$code]; }
    $byXml = []; $byVal = [];
    $r = CIBlockPropertyEnum::GetList([], ['IBLOCK_ID' => CATALOG_IBLOCK_ID, 'CODE' => $code]);
    while ($e = $r->Fetch()) {
        if ($e['XML_ID'] !== '') { $byXml[$e['XML_ID']] = (int) $e['ID']; }
        $byVal[mb_strtolower(trim($e['VALUE']))] = (int) $e['ID'];
    }
    return $enumCache[$code] = ['xml' => $byXml, 'val' => $byVal];
};

$stats = ['sec_created' => 0, 'sec_exists' => 0, 'el_created' => 0, 'el_exists' => 0,
          'deact' => 0, 'deact_already' => 0, 'kept' => 0, 'enum_added' => 0,
          'prop_values' => 0, 'prop_skipped_noprop' => 0, 'prop_skipped_noenum' => 0, 'prop_skipped_nolink' => 0];
$missingProps = []; $missingEnums = []; $notFound = [];
$log = ['date' => date('c'), 'env' => $_SERVER['SERVER_NAME'], 'created_elements' => [], 'activity' => [], 'created_sections' => []];

// ---------- 1. разделы ----------
foreach ($data['sections'] as $s) {
    if ($sectionId($s['code'])) { $stats['sec_exists']++; continue; }
    $parent = $sectionId($s['parent_code']);
    if ($s['parent_code'] !== '' && !$parent) { $notFound[] = "раздел-родитель {$s['parent_code']} для {$s['code']}"; continue; }
    $stats['sec_created']++;
    if ($dry) { continue; }
    $cs = new CIBlockSection();
    $id = $cs->Add(['IBLOCK_ID' => CATALOG_IBLOCK_ID, 'IBLOCK_SECTION_ID' => $parent ?: false,
        'CODE' => $s['code'], 'NAME' => $s['name'], 'ACTIVE' => $s['active'], 'SORT' => (int) $s['sort'],
        'DESCRIPTION' => $s['description'], 'DESCRIPTION_TYPE' => $s['description_type']]);
    if (!$id) { fwrite(STDERR, "Раздел не создан {$s['code']}: {$cs->LAST_ERROR}\n"); exit(1); }
    $log['created_sections'][$id] = $s['code'];
    $enumCache = [];
}

// ---------- 2. карточки ----------
$el = new CIBlockElement();
foreach ($data['elements'] as $e) {
    if ($elementId($e['code'])) { $stats['el_exists']++; continue; }
    $secIds = [];
    foreach ($e['sections'] as $sc) {
        $sid = $sectionId($sc);
        if ($sid) { $secIds[] = $sid; } else { $notFound[] = "раздел $sc для {$e['code']}"; }
    }
    // значения свойств
    $propValues = [];
    foreach ($e['props'] as $pcode => $items) {
        if (!isset($propsNow[$pcode])) { $stats['prop_skipped_noprop'] += count($items); $missingProps[$pcode] = ($missingProps[$pcode] ?? 0) + count($items); continue; }
        $type = $propsNow[$pcode]['TYPE'];
        $vals = [];
        foreach ($items as $it) {
            if ($type === 'L') {
                $en = $enumsOf($pcode);
                $id = $en['xml'][$it['enum_xml'] ?? ''] ?? $en['val'][mb_strtolower(trim((string) ($it['enum_value'] ?? '')))] ?? 0;
                if (!$id && $addEnums && ($it['enum_value'] ?? '') !== '') {
                    if (!$dry) {
                        $ne = new CIBlockPropertyEnum();
                        $id = (int) $ne->Add(['PROPERTY_ID' => $propsNow[$pcode]['ID'], 'VALUE' => $it['enum_value'],
                            'XML_ID' => $it['enum_xml'] ?: $it['enum_value'], 'SORT' => 500]);
                        unset($enumCache[$pcode]);
                    } else { $id = -1; }
                    if ($id) { $stats['enum_added']++; $missingEnums["$pcode={$it['enum_value']}"] = true; }
                }
                if ($id > 0) { $vals[] = ['VALUE' => $id, 'DESCRIPTION' => $it['desc']]; }
                elseif ($id !== -1) { $stats['prop_skipped_noenum']++; $missingEnums["$pcode={$it['enum_value']}"] = true; }
            } elseif ($type === 'E') {
                $lid = ($it['link_code'] ?? '') !== '' ? $elementId($it['link_code'], BRANDS_IBLOCK_ID) : 0;
                if ($lid) { $vals[] = ['VALUE' => $lid, 'DESCRIPTION' => $it['desc']]; }
                else { $stats['prop_skipped_nolink']++; $notFound[] = "бренд {$it['link_code']} для {$e['code']}"; }
            } else {
                $vals[] = ['VALUE' => $it['value'], 'DESCRIPTION' => $it['desc']];
            }
        }
        if ($vals) { $propValues[$pcode] = $vals; $stats['prop_values'] += count($vals); }
    }
    $stats['el_created']++;
    if ($dry) { continue; }
    $fields = ['IBLOCK_ID' => CATALOG_IBLOCK_ID, 'CODE' => $e['code'], 'NAME' => $e['name'],
        'ACTIVE' => $e['active'], 'SORT' => (int) $e['sort'], 'XML_ID' => $e['xml_id'],
        'PREVIEW_TEXT' => $e['preview_text'], 'PREVIEW_TEXT_TYPE' => $e['preview_text_type'],
        'DETAIL_TEXT' => $e['detail_text'], 'DETAIL_TEXT_TYPE' => $e['detail_text_type'],
        'TAGS' => $e['tags'], 'IBLOCK_SECTION' => $secIds, 'PROPERTY_VALUES' => $propValues];
    if ($e['active_from'] !== '') { $fields['ACTIVE_FROM'] = $e['active_from']; }
    $id = (int) $el->Add($fields, false, false, true);
    if (!$id) { fwrite(STDERR, "Карточка не создана {$e['code']}: {$el->LAST_ERROR}\n"); exit(1); }
    $log['created_elements'][$id] = $e['code'];
    \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(CATALOG_IBLOCK_ID, $id);
}

// ---------- 3. деактивация карточек, заведённых после 31.10 ----------
$keepSet = array_flip($keep['keep'] ?? []);
foreach ($keep['deactivate'] ?? [] as $code) {
    if (isset($keepSet[$code])) { $stats['kept']++; continue; }
    $r = CIBlockElement::GetList([], ['IBLOCK_ID' => CATALOG_IBLOCK_ID, '=CODE' => $code, 'CHECK_PERMISSIONS' => 'N'],
        false, false, ['ID', 'ACTIVE'])->Fetch();
    if (!$r) { $notFound[] = "карточка на деактивацию $code"; continue; }
    if ($r['ACTIVE'] === 'N') { $stats['deact_already']++; continue; }
    $stats['deact']++;
    if ($dry) { continue; }
    $log['activity'][(int) $r['ID']] = ['code' => $code, 'was' => 'Y'];
    $DB->Query('UPDATE b_iblock_element SET ACTIVE=\'N\', TIMESTAMP_X=NOW() WHERE ID=' . (int) $r['ID']);
    \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(CATALOG_IBLOCK_ID, (int) $r['ID']);
}
$stats['kept'] = count($keep['keep'] ?? []);

if (!$dry) {
    CIBlock::clearIblockTagCache(CATALOG_IBLOCK_ID);
    file_put_contents($opts['log'], json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
echo ($dry ? "DRY-RUN (без изменений)\n" : "ПРИМЕНЕНО, лог отката: {$opts['log']}\n");
foreach ([
    'sec_created' => 'разделов создано',
    'sec_exists' => 'разделов уже было',
    'el_created' => 'карточек создано',
    'el_exists' => 'карточек уже есть',
    'prop_values' => 'значений свойств записано',
    'enum_added' => 'значений списков добавлено',
    'prop_skipped_noprop' => 'пропущено: свойства нет сейчас',
    'prop_skipped_noenum' => 'пропущено: значения списка нет',
    'prop_skipped_nolink' => 'пропущено: бренд не найден',
    'deact' => 'карточек деактивировано',
    'deact_already' => 'уже были неактивны',
    'kept' => 'оставлено активными (keep)',
] as $k => $t) { printf("%-36s %5d\n", $t, $stats[$k]); }
if ($missingProps) { echo 'свойств нет в инфоблоке: ' . implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($missingProps), $missingProps)) . "\n"; }
if ($missingEnums) { echo 'значения списков (добавлены/пропущены): ' . count($missingEnums) . ' — ' . implode('; ', array_slice(array_keys($missingEnums), 0, 8)) . "\n"; }
if ($notFound) { echo "не найдено:\n  " . implode("\n  ", array_slice(array_unique($notFound), 0, 10)) . "\n"; }
