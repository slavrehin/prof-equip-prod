<?php
/**
 * Общие блоки информационных страниц (Б24 #9801): «О компании», «Технологическое
 * проектирование», «Сервисное обслуживание», «Консалтинг».
 * Разметка — в index.php страниц, стили — assets/css/info-pages.css.
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/** Стандартная форма сайта «Рассчитать проект» (веб-форма №2), как на страницах направлений. */
function infoPages_RenderForm(string $title = 'Рассчитать проект', string $descr = ''): void
{
    global $APPLICATION;
    $phoneMain = getMainPhoneFromIblock();
    ?>
    <section class="calculate-project filled-bg" id="form">
        <div class="calculate-project__inner container">
            <div class="calculate-project__text">
                <div class="calculate-project__text_top">
                    <h2 class="calculate-project__title"><?= htmlspecialcharsbx($title) ?></h2>
                    <?php if ($descr !== ''): ?>
                    <p class="calculate-project__descr"><?= htmlspecialcharsbx($descr) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($phoneMain): ?>
                <div class="calculate-project__text_bottom"><a class="calculate-project__phone" href="tel:<?= $phoneMain ?>"><img src="<?= LAYOUT_DIR ?>assets/img/icons/phone.svg" alt="phone"><?= $phoneMain ?></a>
                    <p class="calculate-project__alert">Или позвоните нам по телефону, мы всегда на связи!</p>
                </div>
                <?php endif; ?>
            </div>
            <?php $APPLICATION->IncludeComponent(
                'bitrix:form.result.new',
                'calculate-project',
                [
                    'CACHE_TIME' => '3600',
                    'CACHE_TYPE' => 'A',
                    'CHAIN_ITEM_LINK' => '',
                    'CHAIN_ITEM_TEXT' => '',
                    'EDIT_URL' => 'result_edit.php',
                    'IGNORE_CUSTOM_TEMPLATE' => 'N',
                    'LIST_URL' => '/local/ajax/form/',
                    'SEF_MODE' => 'N',
                    'SUCCESS_URL' => '',
                    'USE_EXTENDED_ERRORS' => 'N',
                    'VARIABLE_ALIASES' => ['RESULT_ID' => 'RESULT_ID', 'WEB_FORM_ID' => 'WEB_FORM_ID'],
                    'WEB_FORM_ID' => 2,
                ]
            ); ?>
        </div>
    </section>
    <?php
}

/** Превью трёх последних новостей — тот же блок, что на главной. */
function infoPages_RenderNews(): void
{
    global $APPLICATION;
    $APPLICATION->IncludeComponent('bitrix:news.list', 'news_home', [
        'IBLOCK_TYPE' => 'content',
        'IBLOCK_ID' => GetIBlockIDByCode('news'),
        'NEWS_COUNT' => '3',
        'SORT_BY1' => 'ACTIVE_FROM',
        'SORT_ORDER1' => 'DESC',
        'SORT_BY2' => 'SORT',
        'SORT_ORDER2' => 'ASC',
        'FILTER_NAME' => '',
        'FIELD_CODE' => ['ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'DATE_ACTIVE_FROM'],
        'PROPERTY_CODE' => [],
        'CHECK_DATES' => 'Y',
        'DETAIL_URL' => '',
        'AJAX_MODE' => 'N',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '36000000',
        'CACHE_FILTER' => 'N',
        'CACHE_GROUPS' => 'Y',
        'PREVIEW_TRUNCATE_LEN' => '',
        'ACTIVE_DATE_FORMAT' => 'd.m.Y',
        'SET_TITLE' => 'N',
        'SET_BROWSER_TITLE' => 'N',
        'SET_META_KEYWORDS' => 'N',
        'SET_META_DESCRIPTION' => 'N',
        'SET_LAST_MODIFIED' => 'N',
        'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'HIDE_LINK_WHEN_NO_DETAIL' => 'N',
        'INCLUDE_SUBSECTIONS' => 'Y',
        'STRICT_SECTION_CHECK' => 'N',
        'DISPLAY_TOP_PAGER' => 'N',
        'DISPLAY_BOTTOM_PAGER' => 'N',
        'SET_STATUS_404' => 'N',
        'SHOW_404' => 'N',
    ], false);
}

/** Заголовок страницы с хлебными крошками — как у остальных страниц сайта. */
function infoPages_RenderTitle(): void
{
    global $APPLICATION;
    ?>
    <div class="title-block">
        <h1 class="title-block__title"><?php $APPLICATION->ShowTitle(false); ?></h1>
        <?php $APPLICATION->IncludeComponent('bitrix:breadcrumb', '', [
            'START_FROM' => '0',
            'PATH' => '',
            'SITE_ID' => 's1',
        ]); ?>
    </div>
    <?php
}
