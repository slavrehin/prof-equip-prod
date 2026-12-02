<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * Посадка бренда — разметка по утверждённому шаблону из задачи Б24 №9773
 * (PROFEQUIP-brand-article-template.html, образец заполнения — SAYL).
 * Все классы с префиксом bl-, чтобы не пересекаться со стилями сайта (main.css).
 * Стили: /local/templates/profequip/assets/css/brand-landing.css
 * Скрипты (vanilla, defer): /local/templates/profequip/assets/js/brand-landing.js
 *
 * Вкладки категорий и серий отрисованы на сервере целиком: без JS виден первый вариант,
 * остальные остаются в разметке (атрибут hidden) — содержимое доступно поиску.
 *
 * @var array $arResult
 * @var CMain $APPLICATION
 */

use Bitrix\Main\Page\Asset;

if (empty($arResult['active'])) {
    return;
}

$tplPath = SITE_TEMPLATE_PATH;
$docRoot = $_SERVER['DOCUMENT_ROOT'];
$ver = static fn(string $rel) => is_file($docRoot . $rel) ? filemtime($docRoot . $rel) : 1;

Asset::getInstance()->addCss($tplPath . '/assets/css/brand-landing.css');
$APPLICATION->AddHeadString('<script defer src="' . $tplPath . '/assets/js/brand-landing.js?v=' . $ver($tplPath . '/assets/js/brand-landing.js') . '"></script>', true);

$h = static fn($s) => htmlspecialcharsbx((string)$s);
/** Многострочный текст из админки: экранируем и сохраняем переносы */
$text = static fn($s) => nl2br(htmlspecialcharsbx((string)$s), false);
/** Абзацы: разделитель — пустая строка */
$paragraphs = static function (string $s): array {
    $parts = preg_split('/\n\s*\n/', str_replace("\r", '', trim($s))) ?: [];
    return array_values(array_filter(array_map('trim', $parts), static fn($p) => $p !== ''));
};

/** <img> с 2x: $id — файл из админки */
$img = static function (int $id, int $w, int $hgt, string $alt, string $class = '', bool $lazy = true) use ($h): string {
    if ($id <= 0) {
        return '';
    }
    $one = \CFile::ResizeImageGet($id, ['width' => $w, 'height' => $hgt], BX_RESIZE_IMAGE_PROPORTIONAL, true);
    if (empty($one['src'])) {
        return '';
    }
    $two = \CFile::ResizeImageGet($id, ['width' => $w * 2, 'height' => $hgt * 2], BX_RESIZE_IMAGE_PROPORTIONAL, true);
    return '<img src="' . $h($one['src']) . '"'
        . (!empty($two['src']) && $two['src'] !== $one['src'] ? ' srcset="' . $h($one['src']) . ' 1x, ' . $h($two['src']) . ' 2x"' : '')
        . ' width="' . (int)$one['width'] . '" height="' . (int)$one['height'] . '"'
        . ' alt="' . $h($alt) . '"'
        . ($class !== '' ? ' class="' . $h($class) . '"' : '')
        . ($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"')
        . '>';
};

$B = $arResult['blocks'];
$brandName = (string)($arResult['brand']['name'] ?? '');
$series = $arResult['series'];
$cards = $arResult['cards'];
?>
<div class="bl">

    <?php // ---------------------------------------------------------------- первый экран
    $hero = $B['hero'] ?? null;
    if ($hero && trim((string)$hero['title']) !== ''):
        $heroBtn = trim((string)$hero['btn']) !== '' ? (string)$hero['btn'] : 'Смотреть серии ↓';
        $heroImg = $img((int)$hero['pic'], 1536, 1024, (string)($hero['pic_alt'] ?: $hero['title']), '', false);
        ?>
        <section class="bl-hero<?= $heroImg === '' ? ' bl-hero--no-photo' : '' ?>">
            <?php // крошки — отдельная строка сетки в левом верхнем углу баннера
            if (!empty($arResult['showCrumbs'])): ?>
                <div class="bl-hero__crumbs"><?php $APPLICATION->IncludeComponent(
                    'bitrix:breadcrumb',
                    '',
                    ['START_FROM' => '0', 'PATH' => '', 'SITE_ID' => 's1']
                ); ?></div>
            <?php endif; ?>
            <div class="bl-hero__copy">
                <?php if (trim((string)($hero['kicker'] ?? '')) !== ''): ?>
                    <p class="bl-hero__kicker"><?= $h($hero['kicker']) ?></p>
                <?php endif; ?>
                <h1 class="bl-hero__title"><?= $h($hero['title']) ?></h1>
                <?php if (trim((string)$hero['lead']) !== ''): ?>
                    <p class="bl-hero__lead"><?= $text($hero['lead']) ?></p>
                <?php endif; ?>
                <?php if ($series): ?>
                    <a class="bl-action" href="#bl-series"><?= $h($heroBtn) ?></a>
                <?php endif; ?>
            </div>
            <?php if ($heroImg !== ''): ?>
                <figure class="bl-hero__media">
                    <?= $heroImg ?>
                    <?php if (trim((string)$hero['caption']) !== ''): ?>
                        <figcaption><?= $h($hero['caption']) ?></figcaption>
                    <?php endif; ?>
                </figure>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php // ---------------------------------------------------------------- вступление с логотипом
    $intro = $B['intro'] ?? null;
    $introParts = $intro ? $paragraphs((string)$intro['text']) : [];
    if ($introParts):
        $logo = $img((int)($intro['pic'] ?? 0), 380, 240, 'Логотип ' . $brandName, 'bl-intro__logo');
        ?>
        <div class="bl-intro">
            <?php if ($logo !== ''): ?>
                <?= $logo ?>
            <?php else: ?>
                <div class="bl-intro__name"><?= $h($brandName) ?></div>
            <?php endif; ?>
            <div class="bl-intro__copy">
                <?php foreach ($introParts as $p): ?>
                    <p><?= $text($p) ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php // ---------------------------------------------------------------- серии: категории → серии
    $sBlock = $B['series'] ?? null;
    if ($series && $sBlock !== null): ?>
        <section class="bl-section" id="bl-series" data-bl-series>
            <?php if (trim((string)$sBlock['title']) !== ''): ?>
                <h2 class="bl-section__title"><?= $h($sBlock['title']) ?></h2>
            <?php endif; ?>
            <?php if (trim((string)$sBlock['lead']) !== ''): ?>
                <p class="bl-section__lead"><?= $text($sBlock['lead']) ?></p>
            <?php endif; ?>

            <?php if (count($series) > 1): ?>
                <div class="bl-tabs" role="tablist" aria-label="Категории оборудования">
                    <?php foreach ($series as $gi => $group): ?>
                        <button class="bl-tab" type="button" role="tab"
                                id="bl-cat-tab-<?= $gi ?>" aria-controls="bl-cat-<?= $gi ?>"
                                aria-selected="<?= $gi === 0 ? 'true' : 'false' ?>"
                                tabindex="<?= $gi === 0 ? '0' : '-1' ?>"><?= $h($group['name']) ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php foreach ($series as $gi => $group): ?>
                <div class="bl-cat" id="bl-cat-<?= $gi ?>" role="tabpanel" tabindex="0"
                     aria-labelledby="bl-cat-tab-<?= $gi ?>" <?= $gi === 0 ? '' : 'hidden' ?>>
                    <?php if (count($group['items']) > 1): ?>
                        <div class="bl-picker" role="tablist" aria-label="Серии: <?= $h($group['name']) ?>">
                            <?php foreach ($group['items'] as $si => $item): ?>
                                <button class="bl-tab" type="button" role="tab"
                                        id="bl-ser-tab-<?= $gi ?>-<?= $si ?>" aria-controls="bl-ser-<?= $gi ?>-<?= $si ?>"
                                        aria-selected="<?= $si === 0 ? 'true' : 'false' ?>"
                                        tabindex="<?= $si === 0 ? '0' : '-1' ?>"><?= $h($item['name']) ?></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($group['items'] as $si => $item):
                        $photo = $img((int)$item['pic'], 1200, 800, (string)$item['alt']);
                        ?>
                        <article class="bl-feature<?= $photo === '' ? ' bl-feature--no-photo' : '' ?>"
                                 id="bl-ser-<?= $gi ?>-<?= $si ?>" role="tabpanel" tabindex="0"
                                 aria-labelledby="bl-ser-tab-<?= $gi ?>-<?= $si ?>" <?= $si === 0 ? '' : 'hidden' ?>>
                            <?php if ($photo !== ''): ?>
                                <figure class="bl-feature__media">
                                    <button type="button" class="bl-zoom"
                                            aria-label="Увеличить изображение <?= $h($item['name']) ?>"
                                            data-bl-zoom data-bl-caption="<?= $h($item['name']) ?>"><?= $photo ?></button>
                                    <figcaption><?= $h($item['name']) ?></figcaption>
                                </figure>
                            <?php endif; ?>
                            <div class="bl-feature__copy">
                                <h3><?= $h($item['name']) ?></h3>
                                <?php if ($item['text'] !== ''): ?>
                                    <p><?= $text($item['text']) ?></p>
                                <?php endif; ?>
                                <?php if ($item['place'] !== ''): ?>
                                    <p class="bl-feature__place">Где поставить: <?= $text($item['place']) ?></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php // ---------------------------------------------------------------- карточки конфигураций
    $cBlock = $B['cards'] ?? null;
    if ($cards && $cBlock !== null): ?>
        <section class="bl-section" id="bl-cards">
            <?php if (trim((string)$cBlock['title']) !== ''): ?>
                <h2 class="bl-section__title"><?= $h($cBlock['title']) ?></h2>
            <?php endif; ?>
            <?php if (trim((string)$cBlock['lead']) !== ''): ?>
                <p class="bl-section__lead"><?= $text($cBlock['lead']) ?></p>
            <?php endif; ?>
            <div class="bl-grid">
                <?php foreach ($cards as $card): ?>
                    <article class="bl-card">
                        <details>
                            <summary>
                                <?= $img((int)$card['pic'], 800, 534, (string)$card['alt']) ?>
                                <span class="bl-card__copy">
                                    <strong><?= $h($card['name']) ?></strong>
                                    <?php if ($card['caption'] !== ''): ?>
                                        <span><?= $h($card['caption']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($card['text'] !== ''): ?>
                                        <span class="bl-card__more">Подробнее</span>
                                    <?php endif; ?>
                                </span>
                            </summary>
                            <?php if ($card['text'] !== ''): ?>
                                <p><?= $text($card['text']) ?></p>
                            <?php endif; ?>
                        </details>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php // ---------------------------------------------------------------- преимущества (тёмный блок)
    $aBlock = $B['advantages'] ?? null;
    if ($arResult['advantages'] && $aBlock !== null): ?>
        <section class="bl-section bl-adv" id="bl-advantages">
            <div class="bl-adv__head">
                <?php if (trim((string)$aBlock['title']) !== ''): ?>
                    <h2 class="bl-section__title"><?= $h($aBlock['title']) ?></h2>
                <?php endif; ?>
                <?php if (trim((string)$aBlock['lead']) !== ''): ?>
                    <p class="bl-section__lead"><?= $text($aBlock['lead']) ?></p>
                <?php endif; ?>
            </div>
            <div class="bl-adv__list">
                <?php foreach ($arResult['advantages'] as $i => $item): ?>
                    <details<?= $i === 0 ? ' open' : '' ?>>
                        <summary><?= $h($item['name']) ?></summary>
                        <p><?= $text($item['text']) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php // ---------------------------------------------------------------- где используют
    $uBlock = $B['use'] ?? null;
    if ($arResult['use'] && $uBlock !== null): ?>
        <section class="bl-section" id="bl-use">
            <?php if (trim((string)$uBlock['title']) !== ''): ?>
                <h2 class="bl-section__title"><?= $h($uBlock['title']) ?></h2>
            <?php endif; ?>
            <div class="bl-use">
                <?php foreach ($arResult['use'] as $item):
                    $usePic = $img((int)($item['pic'] ?? 0), 600, 400, (string)($item['alt'] ?? $item['name']));
                    ?>
                    <div class="bl-use__item<?= $usePic !== '' ? ' bl-use__item--photo' : '' ?>">
                        <?php if ($usePic !== ''): ?>
                            <div class="bl-use__media"><?= $usePic ?></div>
                        <?php endif; ?>
                        <h3><?= $h($item['name']) ?></h3>
                        <p><?= $text($item['text']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php // ---------------------------------------------------------------- категории каталога
    $catsBlock = $B['cats'] ?? null;
    if ($arResult['cats'] && $catsBlock !== null): ?>
        <section class="bl-section" id="bl-cats">
            <?php if (trim((string)$catsBlock['title']) !== ''): ?>
                <h2 class="bl-section__title"><?= $h($catsBlock['title']) ?></h2>
            <?php endif; ?>
            <?php if (trim((string)$catsBlock['lead']) !== ''): ?>
                <p class="bl-section__lead"><?= $text($catsBlock['lead']) ?></p>
            <?php endif; ?>
            <ul class="bl-cats">
                <?php foreach ($arResult['cats'] as $cat): ?>
                    <li class="bl-cats__item">
                        <a class="bl-cats__link" href="<?= $h($cat['url']) ?>">
                            <span class="bl-cats__media">
                                <?= $img((int)$cat['pic'], 600, 400, (string)$cat['title']) ?>
                            </span>
                            <span class="bl-cats__name"><?= $h($cat['title']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php // ---------------------------------------------------------------- финальный блок
    $cta = $B['cta'] ?? null;
    if ($cta && (trim((string)$cta['title']) !== '' || trim((string)$cta['btn']) !== '')): ?>
        <section class="bl-cta" id="bl-cta">
            <?php if (trim((string)$cta['title']) !== ''): ?>
                <h2 class="bl-section__title"><?= $h($cta['title']) ?></h2>
            <?php endif; ?>
            <?php if (trim((string)$cta['lead']) !== ''): ?>
                <p><?= $text($cta['lead']) ?></p>
            <?php endif; ?>
            <?php if (trim((string)$cta['btn']) !== '' && trim((string)$cta['url']) !== ''): ?>
                <a class="bl-action" href="<?= $h($cta['url']) ?>"><?= $h($cta['btn']) ?></a>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (trim((string)$arResult['foot']) !== ''): ?>
        <p class="bl-foot"><?= $text($arResult['foot']) ?></p>
    <?php endif; ?>

    <dialog class="bl-viewer" id="bl-viewer" aria-label="Увеличенное изображение">
        <figure>
            <img id="bl-viewer-photo" alt="">
            <div class="bl-viewer__bar">
                <figcaption id="bl-viewer-caption"></figcaption>
                <form method="dialog"><button type="submit">Закрыть</button></form>
            </div>
        </figure>
    </dialog>
</div>
