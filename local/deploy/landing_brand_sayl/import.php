<?php
/**
 * Импорт содержимого посадки бренда из data.json (SAYL — по задаче Б24 №9773).
 * Запускать ПОСЛЕ деплоя с миграцией 2026-12-02-brand-landing.php: свойства BLAND_*
 * у инфоблока brands должны уже существовать.
 *
 *   php local/deploy/landing_brand_sayl/import.php [--dry]
 *
 * Перезаписывает свойства BLAND_* элемента бренда целиком. Картинки из img/ заводятся
 * в upload/ через CFile (EXTERNAL_ID = bland-<бренд>-<имя файла>) — при повторном запуске
 * файл переиспользуется, дублей не возникает. Ключи pic_file в JSON заменяются на ID файла.
 *
 * Тот же скрипт подходит другому бренду: своя папка с data.json и img/.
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

$dry = in_array('--dry', $argv, true);
$warn = [];

$data = json_decode((string)file_get_contents(__DIR__ . '/data.json'), true);
if (!is_array($data) || empty($data['brand']) || empty($data['props'])) {
    fwrite(STDERR, "data.json не прочитан\n");
    exit(1);
}
$brandCode = (string)$data['brand'];

$ibId = (int)(\CIBlock::GetList([], ['CODE' => 'brands', 'CHECK_PERMISSIONS' => 'N'])->Fetch()['ID'] ?? 0);
if (!$ibId) {
    fwrite(STDERR, "Не найден инфоблок brands\n");
    exit(1);
}
$elId = (int)(\CIBlockElement::GetList([], ['IBLOCK_ID' => $ibId, 'CODE' => $brandCode], false, ['nTopCount' => 1], ['ID'])->Fetch()['ID'] ?? 0);
if (!$elId) {
    fwrite(STDERR, "Не найден бренд $brandCode в инфоблоке brands\n");
    exit(1);
}
foreach (array_keys($data['props']) as $code) {
    if (!$DB->Query("SELECT 1 FROM b_iblock_property WHERE IBLOCK_ID = $ibId AND CODE = '" . $DB->ForSql($code) . "'")->Fetch()) {
        fwrite(STDERR, "Нет свойства $code — сначала миграция 2026-12-02-brand-landing.php\n");
        exit(1);
    }
}
echo ($dry ? "[DRY] " : "") . "Бренд $brandCode: инфоблок $ibId, элемент $elId\n";

// --- картинки: имя файла в img/ → ID в b_file
$fileId = static function (string $name) use ($brandCode, $dry, &$warn, $DB): int {
    static $cache = [];
    if (isset($cache[$name])) {
        return $cache[$name];
    }
    $ext = 'bland-' . $brandCode . '-' . $name;
    $row = $DB->Query("SELECT ID FROM b_file WHERE EXTERNAL_ID = '" . $DB->ForSql($ext) . "' ORDER BY ID LIMIT 1")->Fetch();
    if ($row) {
        echo "  файл $name: уже заведён (ID={$row['ID']})\n";
        return $cache[$name] = (int)$row['ID'];
    }
    $src = __DIR__ . '/img/' . $name;
    if (!is_file($src)) {
        $warn[] = "нет файла в бандле: img/$name (картинка останется пустой)";
        return $cache[$name] = 0;
    }
    if ($dry) {
        echo "  файл $name: будет загружен\n";
        return $cache[$name] = 0;
    }
    $arr = \CFile::MakeFileArray($src);
    $arr['MODULE_ID'] = 'iblock';
    $id = (int)\CFile::SaveFile($arr, 'iblock/bland', true, true);
    if (!$id) {
        $warn[] = "не загрузился файл img/$name";
        return $cache[$name] = 0;
    }
    $DB->Query("UPDATE b_file SET EXTERNAL_ID = '" . $DB->ForSql($ext) . "' WHERE ID = $id");
    echo "  файл $name: ID=$id\n";
    return $cache[$name] = $id;
};

// --- pic_file → pic (ID файла)
$remap = static function (array $node) use (&$remap, $fileId): array {
    foreach ($node as $key => $value) {
        if (is_array($value)) {
            $node[$key] = $remap($value);
        }
    }
    if (isset($node['pic_file']) && is_string($node['pic_file']) && $node['pic_file'] !== '') {
        $node['pic'] = $fileId($node['pic_file']);
        unset($node['pic_file']);
    }
    return $node;
};

foreach ($data['props'] as $code => $value) {
    $json = json_encode($remap($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!$dry) {
        \CIBlockElement::SetPropertyValuesEx($elId, $ibId, [$code => $json]);
        $saved = (string)(\CIBlockElement::GetProperty($ibId, $elId, [], ['CODE' => $code])->Fetch()['VALUE'] ?? '');
        if ($saved === '' && $value) {
            $warn[] = "$code: после записи пусто";
        }
    }
    echo "$code: " . count($value) . " записей\n";
}

if (!$dry) {
    BXClearCache(true, '/profequip/brand_landing/');
    \CIBlock::clearIblockTagCache($ibId);
}

if ($warn) {
    echo "\nПредупреждения:\n  - " . implode("\n  - ", $warn) . "\n";
}
echo $dry ? "DRY: ничего не записано\n" : "Готово\n";
