<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/local/include/info_pages.php");
$APPLICATION->SetPageProperty("title", "Сервисное обслуживание, монтаж, пуско-наладочные работы.");
$APPLICATION->SetPageProperty("description", "Собственная сервисная служба ПРОФЭКВИП. Монтаж, пусконаладка, диагностика, гарантийное и постгарантийное обслуживание профессионального оборудования по всей России.");
$APPLICATION->SetTitle("Сервисное обслуживание оборудования");
$APPLICATION->SetAdditionalCSS(SITE_TEMPLATE_PATH . "/assets/css/info-pages.css");
$img = SITE_TEMPLATE_PATH . "/assets/img/info/";
?>
<div class="ip-page">
<section class="service-content ip-top">
    <div class="container">
        <?php infoPages_RenderTitle(); ?>
        <div class="ip-hero">
            <div class="ip-hero__copy">
                <p class="ip-lead">Собственная сервисная служба ПРОФЭКВИП обслуживает оборудование профессиональных кухонь, прачечных и химчисток. Работаем по всей России: монтируем и запускаем технику, диагностируем неисправности и выполняем ремонт в гарантийный и постгарантийный период.</p>
                <div class="ip-actions"><a class="ip-btn" href="#request">Обратиться в сервис</a><a class="ip-link" href="tel:+74993023762">Позвонить</a></div>
            </div>
            <figure class="ip-hero__figure"><img src="<?= $img ?>service-hero.webp" width="1128" height="730" alt="Специалист обслуживает оборудование профессиональной кухни"></figure>
        </div>
        <dl class="ip-facts">
            <div><dt>Собственная служба</dt><dd>Принимаем обращения напрямую</dd></div>
            <div><dt>Многолетний опыт</dt><dd>Сервис кухонного и прачечного оборудования</dd></div>
            <div><dt>Вся Россия</dt><dd>Работаем с объектами в разных регионах</dd></div>
        </dl>
    </div>
</section>

<nav class="ip-nav" aria-label="Разделы страницы"><div class="container"><a href="#services">Услуги</a><a href="#warranty">Гарантия</a><a href="#geo">География</a><a href="#request">Как обратиться</a></div></nav>

<section id="services" class="ip-block"><div class="container">
    <div class="ip-head"><h2>Что делает сервисная служба</h2><p>Помогаем запустить новое оборудование, поддерживать технику в работе и восстанавливать её при неисправностях.</p></div>
    <div class="ip-grid ip-grid--2">
        <article class="ip-card"><h3>Монтаж и пусконаладка</h3><p>Монтируем оборудование, настраиваем рабочие режимы, проверяем работу техники и вводим её в эксплуатацию.</p><a class="ip-link ip-arrow" href="/montazhnye-i-puskonaladochnye-raboty/">Монтажные и пусконаладочные работы</a></article>
        <article class="ip-card"><h3>Плановое обслуживание</h3><p>Проверяем состояние техники и выполняем регламентные работы с учётом модели оборудования и интенсивности эксплуатации.</p></article>
        <article class="ip-card"><h3>Диагностика и ремонт</h3><p>Определяем причину неисправности, согласуем необходимые работы и устраняем поломку.</p></article>
        <article class="ip-card"><h3>Запчасти и расходные материалы</h3><p>Подбираем детали по модели и серийному номеру. Востребованные запчасти и расходные материалы держим на складе в Москве.</p><a class="ip-link ip-arrow" href="/postavka-aksessuarov-i-zapasnyh-chastej/">Запчасти и аксессуары</a></article>
    </div>
</div></section>

<section id="warranty" class="ip-block ip-block--tint"><div class="container">
    <div class="ip-head"><h2>Гарантийное и постгарантийное обслуживание</h2><p>По обоим вопросам можно обращаться напрямую в сервисную службу ПРОФЭКВИП.</p></div>
    <div class="ip-grid ip-grid--2">
        <article class="ip-card ip-card--white"><h3>В период гарантии</h3><p>Принимаем обращения по поставленному оборудованию и выполненным нами работам. Уточняем условия договора, проводим диагностику и определяем, какие работы покрывает гарантия.</p></article>
        <article class="ip-card ip-card--white"><h3>После окончания гарантии</h3><p>Продолжаем обслуживать технику: проводим диагностику, выполняем регламентные работы и ремонт, подбираем комплектующие. Объём и стоимость работ согласуем с вами.</p></article>
    </div>
</div></section>

<section id="geo" class="ip-block"><div class="container">
    <div class="ip-geo">
        <div class="ip-geo__copy"><h2>Сервис по всей России</h2><p>Скажите, в каком городе находится объект и какое оборудование требует обслуживания. По этим данным уточним, как можно организовать работы и согласовать выезд.</p><a class="ip-link ip-arrow" href="/kontakty/">Контакты офисов</a></div>
        <dl><div><dt>Москва</dt><dd>Головной офис и склад запчастей</dd></div><div><dt>Сочи и Симферополь</dt><dd>Представительства ПРОФЭКВИП</dd></div></dl>
    </div>
</div></section>

<section id="request" class="ip-block ip-block--request"><div class="container">
    <div class="ip-request">
        <div><h2>Обратиться в сервис</h2><p>Опишите задачу в заявке или позвоните. Если вы обращаетесь по гарантии, укажите номер договора или заказа, если он под рукой.</p>
            <div class="ip-actions"><a class="ip-btn" href="#form">Оставить заявку</a><a class="ip-phone" href="tel:+74993023762">8 (499) 302-37-62</a></div></div>
        <div class="ip-checklist"><h3>Что указать в заявке</h3><ul><li>Город и адрес объекта.</li><li>Марку, модель и серийный номер оборудования.</li><li>Что случилось или какие работы нужны.</li><li>Имя и телефон для связи.</li><li>По возможности — фото шильдика и код ошибки.</li></ul></div>
    </div>
</div></section>
</div>
<?php infoPages_RenderForm('Оставить заявку в сервис'); ?>
<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php"); ?>
