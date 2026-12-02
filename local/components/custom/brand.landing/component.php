<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Посадочная страница бренда (/brends/<код>/). Всё содержимое — свойства BLAND_* элемента
 * инфоблока «Бренды», вкладка «Лендинг»; схема полей — profequip_BrandLandingSchema()
 * в local/php_interface/include/brand_landing_editor.php.
 *
 * Компонент только собирает данные; каталог бренда остаётся за шаблоном страницы
 * (custom:news.with.filter / brands), сюда приходит лишь положение каталога.
 *
 * $arResult['active'] = false — посадка не заполнена или выключена: страница должна
 * показываться по-старому.
 *
 * @var CMain $APPLICATION
 * @var array $arParams
 * @var CBitrixComponent $this
 */

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Loader;

global $APPLICATION;

Loader::includeModule('iblock');

$code = trim((string)($arParams['BRAND_CODE'] ?? ''));
$iblockId = (int)($arParams['IBLOCK_ID'] ?? 0) ?: (int)GetIBlockIDByCode('brands');
$ttl = (int)($arParams['CACHE_TIME'] ?? 3600);
$ttl = $ttl > 0 ? $ttl : 0;
$setTitle = ($arParams['SET_TITLE'] ?? 'Y') !== 'N';
// DATA_ONLY: только узнать, включена ли посадка и где показывать каталог — разметка и её
// стили со скриптом не подключаются. Страница бренда сначала спрашивает данные, потом
// выводит посадку в нужном месте: буферизовать разметку нельзя, внутри неё есть
// хлебные крошки, а bitrix:breadcrumb отдаёт отложенный буфер страницы.
$dataOnly = ($arParams['DATA_ONLY'] ?? 'N') === 'Y';

$empty = ['active' => false, 'catalogPos' => 'top', 'blocks' => [], 'brand' => null,
    'series' => [], 'cards' => [], 'cats' => [], 'advantages' => [], 'use' => [], 'foot' => ''];

if ($code === '' || $iblockId <= 0 || !function_exists('profequip_BrandLandingSchema')) {
    $arResult = $empty;
    $this->IncludeComponentTemplate();
    return ['active' => false, 'catalogPos' => 'top', 'catalogTitle' => '', 'catalogLead' => ''];
}

$build = static function () use ($code, $iblockId): array {
    $el = \CIBlockElement::GetList(
        [],
        ['IBLOCK_ID' => $iblockId, 'CODE' => $code, 'ACTIVE' => 'Y'],
        false,
        ['nTopCount' => 1],
        ['ID', 'IBLOCK_ID', 'NAME']
    )->GetNextElement();
    if (!$el) {
        return ['active' => false];
    }
    $fields = $el->GetFields();
    $props = $el->GetProperties();

    $decode = static fn(string $prop): array => profequip_LandingDecode($props[$prop]['~VALUE'] ?? '', $prop);
    $str = static fn(array $row, string $key): string => trim((string)($row[$key] ?? ''));
    $pic = static fn(array $row, string $key = 'pic'): int => (int)($row[$key] ?? 0);

    // --- блоки страницы: показываются только с отметкой «Показывать блок» ---
    $raw = $decode('BLAND_BLOCKS');
    $blocks = [];
    foreach ($raw as $key => $row) {
        if (!empty($row['active'])) {
            $blocks[$key] = $row;
        }
    }
    // «Страница целиком» читается независимо от отметки: это настройка, а не блок
    $page = $raw['page'] ?? [];

    // --- серии: группируются по категории, порядок — как в списке редактора ---
    $groups = [];
    foreach ($decode('BLAND_SERIES') as $row) {
        $name = $str($row, 'name');
        if ($name === '') {
            continue;
        }
        $cat = $str($row, 'cat');
        $groups[$cat][] = [
            'name' => $name,
            'text' => $str($row, 'text'),
            'place' => $str($row, 'place'),
            'pic' => $pic($row),
            'alt' => $str($row, 'pic_alt') !== '' ? $str($row, 'pic_alt') : $name . ' в интерьере',
        ];
    }
    $series = [];
    foreach ($groups as $cat => $items) {
        $series[] = ['name' => $cat !== '' ? $cat : (string)$fields['~NAME'], 'items' => $items];
    }

    $cards = [];
    foreach ($decode('BLAND_CARDS') as $row) {
        $name = $str($row, 'name');
        if ($name === '') {
            continue;
        }
        $cards[] = [
            'name' => $name,
            'caption' => $str($row, 'caption'),
            'text' => $str($row, 'text'),
            'pic' => $pic($row),
            'alt' => $str($row, 'pic_alt') !== '' ? $str($row, 'pic_alt') : $name,
        ];
    }

    // --- категории каталога: название, ссылка и картинка берутся из раздела каталога,
    //     заполненные поля карточки важнее
    $cats = [];
    $catRows = $decode('BLAND_CATS');
    if ($catRows) {
        $codes = array_values(array_filter(array_map(static fn($r) => trim((string)($r['section'] ?? '')), $catRows)));
        $sections = [];
        $catalogId = (int)GetIBlockIDByCode('catalog');
        if ($codes && $catalogId) {
            $rs = \CIBlockSection::GetList(
                [],
                ['IBLOCK_ID' => $catalogId, 'CODE' => $codes, 'ACTIVE' => 'Y'],
                false,
                ['ID', 'CODE', 'NAME', 'PICTURE', 'DETAIL_PICTURE', 'SECTION_PAGE_URL']
            );
            while ($row = $rs->GetNext(true, false)) {
                $sections[(string)$row['CODE']] = $row;
            }
        }
        foreach ($catRows as $row) {
            $sec = $sections[trim((string)($row['section'] ?? ''))] ?? null;
            $title = $str($row, 'title') !== '' ? $str($row, 'title') : (string)($sec['NAME'] ?? '');
            $url = $str($row, 'url') !== '' ? $str($row, 'url') : (string)($sec['SECTION_PAGE_URL'] ?? '');
            $picId = $pic($row) ?: (int)($sec['PICTURE'] ?: ($sec['DETAIL_PICTURE'] ?? 0));
            if ($title === '' || $url === '') {
                continue;
            }
            $cats[] = ['title' => $title, 'url' => $url, 'pic' => $picId];
        }
    }

    $list = static function (array $rows, bool $withPic = false): array {
        $out = [];
        foreach ($rows as $row) {
            $name = trim((string)($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $item = ['name' => $name, 'text' => trim((string)($row['text'] ?? ''))];
            if ($withPic) {
                $item['pic'] = (int)($row['pic'] ?? 0);
                $item['alt'] = trim((string)($row['pic_alt'] ?? '')) !== '' ? trim((string)$row['pic_alt']) : $name;
            }
            $out[] = $item;
        }
        return $out;
    };

    $catalogPos = $str($page, 'catalog_pos') ?: 'bottom';
    $on = $str($page, 'mode') !== 'off';

    $out = [
        'brand' => ['id' => (int)$fields['ID'], 'name' => (string)$fields['~NAME']],
        'blocks' => $blocks,
        'series' => $series,
        'cards' => $cards,
        'cats' => $cats,
        'advantages' => $list($decode('BLAND_ADV')),
        'use' => $list($decode('BLAND_USE'), true),
        'catalogPos' => $catalogPos,
        'catalogTitle' => $str($page, 'catalog_title'),
        'catalogLead' => $str($page, 'catalog_lead'),
        'foot' => $str($page, 'foot'),
        'logo' => $pic($blocks['intro'] ?? [], 'pic'),
        'h1' => $str($blocks['hero'] ?? [], 'title'),
    ];
    // посадка имеет смысл, когда есть хотя бы первый экран или серии
    $out['active'] = $on && ($out['h1'] !== '' || $series || $cards || $cats);
    if (!$out['active']) {
        // каталог в этом случае выводится как раньше — над текстом бренда
        $out['catalogPos'] = 'top';
    }
    $out['_iblocks'] = [$iblockId];
    return $out;
};

$cache = Cache::createInstance();
$cachePath = '/profequip/brand_landing/' . $code;
$static = null;
if ($ttl > 0 && $cache->initCache($ttl, 'v1_' . $iblockId . '_' . $code, $cachePath)) {
    $static = $cache->getVars();
} else {
    $tagged = null;
    if ($ttl > 0) {
        $cache->startDataCache();
        $tagged = Application::getInstance()->getTaggedCache();
        $tagged->startTagCache($cachePath);
    }
    $static = $build();
    if ($ttl > 0) {
        foreach ($static['_iblocks'] ?? [$iblockId] as $ibId) {
            $tagged->registerTag('iblock_id_' . $ibId);
        }
        $tagged->endTagCache();
        $cache->endDataCache($static);
    }
}

$arResult = $static + $empty;
// Хлебные крошки отрисовывает страница и передаёт готовой разметкой: на посадке они
// стоят на тёмном первом экране, а не отдельной строкой над ним.
$arResult['showCrumbs'] = ($arParams['SHOW_CRUMBS'] ?? 'N') === 'Y';

// H1 посадки заменяет заголовок страницы с названием бренда; title/description — вкладка «SEO»
// элемента бренда, их по-прежнему ставит bitrix:news.detail, поэтому здесь только H1.
if ($setTitle && $arResult['active'] && $arResult['h1'] !== '') {
    $APPLICATION->SetTitle($arResult['h1']);
}

// Preload фото первого экрана: это LCP-кандидат
$heroPic = (int)($arResult['blocks']['hero']['pic'] ?? 0);
if ($setTitle && $arResult['active'] && $heroPic > 0) {
    $lcp = \CFile::ResizeImageGet($heroPic, ['width' => 1536, 'height' => 1024], BX_RESIZE_IMAGE_PROPORTIONAL, true);
    if (!empty($lcp['src'])) {
        $APPLICATION->AddHeadString('<link rel="preload" as="image" href="' . htmlspecialcharsbx($lcp['src']) . '" fetchpriority="high">', true);
    }
}

if (!$dataOnly) {
    $this->IncludeComponentTemplate();
}

// Шаблон страницы бренда (custom:news.with.filter / brands) по этим данным решает, выводить ли
// прежний H1 и текст бренда и где показать каталог.
return [
    'active' => (bool)$arResult['active'],
    'catalogPos' => (string)$arResult['catalogPos'],
    'catalogTitle' => (string)($arResult['catalogTitle'] ?? ''),
    'catalogLead' => (string)($arResult['catalogLead'] ?? ''),
];
