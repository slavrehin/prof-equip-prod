<?php
/**
 * Откат фото каталога (IBLOCK_ID=11) к состоянию бэкапа старого сервера от 31.10.2026.
 *
 * Источник: файловая копия Beget (backup.tar, Яндекс.Диск prof-equip.ru/Бэкапы),
 * каталог var/www/wordpress/upload — в нём нашлись все 3763 файла, на которые ссылается
 * база 31.10 (site/backups/oct31_old_server_bitrix_db.sql.gz), с точным совпадением размеров.
 *
 * plan.json (рядом): [{code, name, backup_id, active, sort, present_now,
 *                      detail, detail_desc, stub, gallery:[{file,desc}]}]
 *   detail/gallery[].file — пути вида iblock/xxx/<имя> внутри --src.
 *   stub=true — в бэкапе главным фото стояла WP-заглушка «Фото скоро появится».
 *
 * Карточке ставится PREVIEW_PICTURE и DETAIL_PICTURE = detail, свойство GALLERY = ровно
 * gallery (без главного кадра — так было в бэкапе; текущий импортёр product_photos
 * кладёт главное фото и в галерею, из-за чего в карточке дублируется первый слайд).
 *
 * Заглушки (--stubs):
 *   auto (по умолчанию) — заглушка ставится только карточкам, у которых сейчас нет фото
 *                         совсем: это убирает битые плитки в листинге. Там, где сейчас есть
 *                         настоящее фото, оно сохраняется.
 *   all  — точное воспроизведение бэкапа: заглушка ставится всем stub-карточкам.
 *   none — stub-карточки не трогаются вовсе.
 *
 * Идемпотентность: если у карточки уже стоят ровно эти файлы (сверка по md5), она пропускается.
 *
 * Запуск из корня сайта:
 *   php local/deploy/catalog_oct31_20261202/import.php --src=/mnt/photos/catalog_oct31_20261202 --dry
 *   php local/deploy/catalog_oct31_20261202/import.php --src=... --log=/path/rollback.json
 *   откат: php local/deploy/catalog_oct31_20261202/import.php --rollback=/path/rollback.json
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
const GALLERY_CODE = 'GALLERY';

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) { $opts[$m[1]] = $m[2] ?? true; }
}
$dry = !empty($opts['dry']);
$stubMode = (string) ($opts['stubs'] ?? 'auto');
if (!in_array($stubMode, ['auto', 'all', 'none'], true)) { fwrite(STDERR, "--stubs: auto|all|none\n"); exit(1); }

$gp = CIBlockProperty::GetList([], ['IBLOCK_ID' => CATALOG_IBLOCK_ID, 'CODE' => GALLERY_CODE])->Fetch();
$galleryPropId = (int) $gp['ID'];
if (!$galleryPropId) { fwrite(STDERR, "Нет свойства GALLERY\n"); exit(1); }

$setPictures = function (int $id, int $preview, int $detail) use ($DB) {
    $DB->Query(sprintf(
        'UPDATE b_iblock_element SET PREVIEW_PICTURE=%s, DETAIL_PICTURE=%s, TIMESTAMP_X=NOW() WHERE ID=%d',
        $preview ?: 'NULL', $detail ?: 'NULL', $id
    ));
};
$setGallery = function (int $id, array $fileIds, array $descs) use ($DB, $galleryPropId) {
    $DB->Query("DELETE FROM b_iblock_element_property WHERE IBLOCK_ELEMENT_ID=$id AND IBLOCK_PROPERTY_ID=$galleryPropId");
    foreach ($fileIds as $i => $fid) {
        $fid = (int) $fid;
        $DB->Query(sprintf(
            "INSERT INTO b_iblock_element_property (IBLOCK_ELEMENT_ID, IBLOCK_PROPERTY_ID, VALUE, VALUE_TYPE, VALUE_NUM, DESCRIPTION) VALUES (%d, %d, '%d', 'text', %d, '%s')",
            $id, $galleryPropId, $fid, $fid, $DB->ForSql((string) ($descs[$i] ?? ''))
        ));
    }
};

// ---------- откат ----------
if (!empty($opts['rollback'])) {
    $log = json_decode((string) file_get_contents($opts['rollback']), true);
    if (!is_array($log) || empty($log['changed'])) { fwrite(STDERR, "Пустой лог отката\n"); exit(1); }
    foreach ($log['changed'] as $id => $old) {
        $id = (int) $id;
        $setPictures($id, (int) $old['preview'], (int) $old['detail']);
        $setGallery($id, $old['gallery'] ?? [], $old['gallery_desc'] ?? []);
        \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(CATALOG_IBLOCK_ID, $id);
        echo "откат $id {$old['code']}\n";
    }
    CIBlock::clearIblockTagCache(CATALOG_IBLOCK_ID);
    echo 'ОТКАЧЕНО: ' . count($log['changed']) . "\n";
    exit(0);
}

// Контроль дублей файлов (main.control_file_duplicates) при сохранении подставляет уже лежащий
// файл с совпадающим хэшем из b_file_hash. Реестр хэшей на этом сайте местами неверен: строка
// b_file 201 (iblock/653/65sqvr…jpg) зарегистрирована с хэшем фото из бэкапа, а на диске по этому
// пути лежит другое изображение. Из-за этого откат «применялся», но байты не менялись. На время
// прогона контроль дублей отключается, каждое фото пишется отдельным файлом, результат сверяется
// по md5. Значение опции восстанавливается при любом выходе.
$dupControl = \COption::GetOptionString('main', 'control_file_duplicates', 'N');
$restoreDup = function () use ($dupControl) {
    \COption::SetOptionString('main', 'control_file_duplicates', $dupControl);
};
register_shutdown_function($restoreDup);
\COption::SetOptionString('main', 'control_file_duplicates', 'N');

$src = rtrim((string) ($opts['src'] ?? ''), '/');
if ($src === '' || !is_dir($src)) { fwrite(STDERR, "Укажите --src=<каталог с фото бэкапа>\n"); exit(1); }
if (!$dry && empty($opts['log'])) { fwrite(STDERR, "Укажите --log=путь.json для отката\n"); exit(1); }
$plan = json_decode((string) file_get_contents(__DIR__ . '/plan.json'), true);
if (!is_array($plan)) { fwrite(STDERR, "Не читается plan.json\n"); exit(1); }
$only = !empty($opts['only']) ? array_flip(array_map('trim', explode(',', (string) $opts['only']))) : null;
$limit = isset($opts['limit']) ? (int) $opts['limit'] : 0;

// md5 текущего файла элемента
$md5of = function ($fid) {
    $fid = (int) $fid;
    if (!$fid) return null;
    $f = CFile::GetFileArray($fid);
    if (!$f) return null;
    $p = $_SERVER['DOCUMENT_ROOT'] . $f['SRC'];
    return is_file($p) ? md5_file($p) : null;
};

$log = ['date' => date('c'), 'env' => $_SERVER['SERVER_NAME'], 'plan' => 'catalog_oct31_20261202',
        'stubs' => $stubMode, 'changed' => []];
$stats = ['set' => 0, 'stub_set' => 0, 'same' => 0, 'skip_stub' => 0, 'absent' => 0, 'no_detail' => 0, 'no_file' => 0];
$examples = [];

foreach ($plan as $it) {
    if ($only !== null && !isset($only[$it['code']])) { continue; }
    if (empty($it['present_now'])) { $stats['absent']++; continue; }
    if (empty($it['detail'])) { $stats['no_detail']++; continue; }

    $el = CIBlockElement::GetList([], ['IBLOCK_ID' => CATALOG_IBLOCK_ID, '=CODE' => $it['code'], 'CHECK_PERMISSIONS' => 'N'],
        false, false, ['ID', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE'])->Fetch();
    if (!$el) { $stats['absent']++; continue; }
    $id = (int) $el['ID'];

    $isStub = !empty($it['stub']);
    if ($isStub) {
        if ($stubMode === 'none') { $stats['skip_stub']++; continue; }
        if ($stubMode === 'auto' && $md5of((int) $el['DETAIL_PICTURE']) !== null) { $stats['skip_stub']++; continue; }
    }

    $detailPath = "$src/{$it['detail']}";
    $galPaths = [];
    $galDescs = [];
    foreach ($it['gallery'] as $g) { $galPaths[] = "$src/{$g['file']}"; $galDescs[] = (string) ($g['desc'] ?? ''); }
    $missing = array_values(array_filter(array_merge([$detailPath], $galPaths), fn($p) => !is_file($p)));
    if ($missing) { $stats['no_file']++; fwrite(STDERR, "нет файла для {$it['code']}: {$missing[0]}\n"); continue; }

    // уже в целевом состоянии?
    $curGal = [];
    $q = $DB->Query("SELECT VALUE, DESCRIPTION FROM b_iblock_element_property WHERE IBLOCK_ELEMENT_ID=$id AND IBLOCK_PROPERTY_ID=$galleryPropId AND VALUE<>'' ORDER BY ID");
    while ($v = $q->Fetch()) { $curGal[] = (int) $v['VALUE']; }
    $want = array_merge([md5_file($detailPath)], array_map('md5_file', $galPaths));
    $have = array_merge([$md5of((int) $el['DETAIL_PICTURE'])], array_map($md5of, $curGal));
    if ($want === $have) { $stats['same']++; continue; }

    $isStub ? $stats['stub_set']++ : $stats['set']++;
    if (count($examples) < 8) { $examples[] = "$id {$it['code']}" . ($isStub ? ' (заглушка)' : ''); }
    if ($dry) { continue; }

    $curGalDesc = [];
    $q = $DB->Query("SELECT DESCRIPTION FROM b_iblock_element_property WHERE IBLOCK_ELEMENT_ID=$id AND IBLOCK_PROPERTY_ID=$galleryPropId AND VALUE<>'' ORDER BY ID");
    while ($v = $q->Fetch()) { $curGalDesc[] = (string) $v['DESCRIPTION']; }
    $log['changed'][$id] = ['code' => $it['code'], 'preview' => (int) $el['PREVIEW_PICTURE'],
        'detail' => (int) $el['DETAIL_PICTURE'], 'gallery' => $curGal, 'gallery_desc' => $curGalDesc];

    $save = function (string $path, string $desc) {
        $a = CFile::MakeFileArray($path);
        if (!$a || empty($a['size'])) { return 0; }
        $a['MODULE_ID'] = 'iblock';
        $a['description'] = $desc;
        $fid = (int) CFile::SaveFile($a, 'iblock');
        if (!$fid) { return 0; }
        // байты обязаны совпасть с источником: иначе сработала подстановка дубля
        $f = CFile::GetFileArray($fid);
        $stored = $_SERVER['DOCUMENT_ROOT'] . ($f['SRC'] ?? '');
        if (!is_file($stored) || md5_file($stored) !== md5_file($path)) {
            fwrite(STDERR, 'Сохранённый файл не совпал с источником: ' . $path . ' -> ' . ($f['SRC'] ?? '?') . PHP_EOL);
            return 0;
        }
        return $fid;
    };
    $descDetail = (string) ($it['detail_desc'] ?? '') ?: $el['NAME'];
    $prev = $save($detailPath, $descDetail);
    $det = $save($detailPath, $descDetail);
    if (!$prev || !$det) { fwrite(STDERR, "Файл не сохранён: $detailPath\n"); exit(1); }
    $galIds = [];
    foreach ($galPaths as $i => $p) {
        $fid = $save($p, $galDescs[$i] !== '' ? $galDescs[$i] : $el['NAME']);
        if (!$fid) { fwrite(STDERR, "Файл галереи не сохранён: $p\n"); exit(1); }
        $galIds[] = $fid;
    }
    $setPictures($id, $prev, $det);
    $setGallery($id, $galIds, $galDescs);
    \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(CATALOG_IBLOCK_ID, $id);

    if ($limit && ($stats['set'] + $stats['stub_set']) >= $limit) { break; }
}

if (!$dry) {
    CIBlock::clearIblockTagCache(CATALOG_IBLOCK_ID);
    file_put_contents($opts['log'], json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
echo ($dry ? "DRY-RUN (без изменений)\n" : "ПРИМЕНЕНО, лог отката: {$opts['log']}\n");
echo "режим заглушек: $stubMode\n";
foreach ([
    'set' => 'фото возвращено из бэкапа',
    'stub_set' => 'поставлена заглушка бэкапа',
    'same' => 'уже совпадает, пропущено',
    'skip_stub' => 'stub-карточки не тронуты',
    'absent' => 'карточки сейчас нет',
    'no_detail' => 'в бэкапе не было главного фото',
    'no_file' => 'нет файла в --src',
] as $k => $title) { printf("%-34s %5d\n", $title, $stats[$k]); }
if ($examples) { echo "примеры: " . implode('; ', $examples) . "\n"; }
