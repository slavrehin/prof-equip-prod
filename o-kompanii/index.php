<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/local/include/info_pages.php");
$APPLICATION->SetPageProperty("description", "ПРОФЭКВИП осуществляет комплексное оснащение объектов питания, отелей, прачечных и химчисток, технологическим оборудованием, текстилем и химией с 2004 года.");
$APPLICATION->SetPageProperty("title", "Компания ПРОФЭКВИП - работаем на рынке с 2004 года.");
$APPLICATION->SetTitle("О компании ПРОФЭКВИП");
$APPLICATION->SetAdditionalCSS(SITE_TEMPLATE_PATH . "/assets/css/info-pages.css");
$img = SITE_TEMPLATE_PATH . "/assets/img/info/";
?>
<div class="ip-page">
<section class="service-content ip-top">
    <div class="container">
        <?php infoPages_RenderTitle(); ?>
        <div class="ip-intro">
            <div>
                <p class="ip-lead">Оснащаем гостиницы, рестораны и предприятия. Проектируем профессиональные кухни, прачечные и химчистки. Поставляем оборудование, текстиль для отелей, ресторанов и SPA, мебель, освещение и профессиональную химию для стирки. Работаем также с частными резиденциями.</p>
                <p class="ip-intro__offices"><a class="ip-link" href="#contacts">Головной офис в Москве, представительства в Сочи и Симферополе</a></p>
            </div>
            <div class="ip-own">
                <a class="ip-own__item" href="/tehnologicheskoe-proektirovanie/">
                    <span class="ip-own__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h6"/></svg></span>
                    <span class="ip-own__title">Собственное проектное бюро</span>
                    <span class="ip-own__text">Технологические планировки кухонь, прачечных и химчисток</span>
                </a>
                <a class="ip-own__item" href="/servisnoe-obsluzhivanie/">
                    <span class="ip-own__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/></svg></span>
                    <span class="ip-own__title">Собственная сервисная служба</span>
                    <span class="ip-own__text">Монтаж, пусконаладка, гарантийный и постгарантийный сервис</span>
                </a>
            </div>
        </div>
    </div>
</section>

<nav class="ip-nav" aria-label="Разделы страницы"><div class="container">
    <a href="#directions">Направления и бренды</a><a href="#process">Комплексное оснащение</a><a href="#projects">Проекты</a><a href="#service">Гарантия и сервис</a><a href="#contacts">Контакты</a>
</div></nav>

<section id="directions" class="ip-block"><div class="container">
    <div class="ip-head ip-head--split"><h2>Направления и бренды</h2><a class="ip-link ip-arrow" href="/brends/">Все бренды</a></div>
    <div class="ip-grid ip-grid--2">
        <article class="ip-card"><h3>Профессиональные кухни</h3><p>Оснащаем кухни ресторанов, отелей и предприятий питания. Подбираем технику для приготовления, хранения продуктов и мойки посуды с учётом меню и загрузки кухни.</p><p class="ip-brands"><strong>Бренды:</strong> Hobart, Rational, Winterhalter, Hoshizaki, SAYL, Angelo Po, MKN, Berto’s, Coldline, Halton и Moretti Forni.</p><a class="ip-link ip-arrow" href="/kuhnya/">Оборудование для кухни</a></article>
        <article class="ip-card"><h3>Прачечные и химчистки</h3><p>Оснащаем гостиничные и промышленные прачечные, а также химчистки. Подбираем оборудование для стирки, сушки, глажения и финишной обработки под объём и тип текстиля.</p><p class="ip-brands"><strong>Бренды:</strong> TOLON, Danube, Jensen, ФЕРМЕСТ, Macpi, Pony, Hawo, Oasis и Sovrana.</p><a class="ip-link ip-arrow" href="/prachechnaya/">Прачечное оборудование</a></article>
        <article class="ip-card"><h3>Профессиональный текстиль</h3><p>Комплектуем номера, рестораны и SPA текстилем по стандартам мировых отелей. Подбираем постельное бельё, полотенца, халаты и столовый текстиль с учётом требований объекта.</p><p class="ip-brands"><strong>Бренды:</strong> Fresco Maggiore — премиальный бренд ПРОФЭКВИП. Также работаем с Frette, De Witte Lietaer, Standard Textile, Mühldorfer, Welspun Hospitality, Hanse Textile, Creadore и Greiff.</p><a class="ip-link ip-arrow" href="/tekstil/">Профессиональный текстиль</a></article>
        <article class="ip-card"><h3>Профессиональная химия</h3><p>Поставляем средства для стирки, отбеливания и пятновыведения. Технологи подбирают составы под тип текстиля и загрязнений, настраивают дозирующие системы и программы стирки.</p><p class="ip-brands">ПРОФЭКВИП — дилер <strong>ФЕРМЕСТ</strong>.</p><a class="ip-link ip-arrow" href="/himiya/">Химия для прачечных</a></article>
        <article class="ip-card ip-card--wide"><h3>Мебель и освещение</h3><p>Комплектуем гостиничные номера, ресторанные залы и общественные зоны мебелью и освещением с учётом дизайн-проекта и назначения помещений.</p><a class="ip-link ip-arrow" href="/mebel/">Мебель для гостиниц и ресторанов</a></article>
    </div>
</div></section>

<section id="process" class="ip-block ip-block--line"><div class="container">
    <div class="ip-head"><h2>Комплексное оснащение от проекта до запуска</h2></div>
    <div class="ip-text">
        <p>Проектное бюро ПРОФЭКВИП подключается на этапе открытия или реконструкции. В одном проекте можем объединить несколько зон: например, спроектировать кухню ресторана и прачечную отеля, подобрать текстиль для номеров, мебель и освещение для зала.</p>
        <p>Согласуем планировку, комплектацию и требования к инженерным подключениям до поставки оборудования. ПРОФЭКВИП координирует проектирование, поставку, монтаж и запуск. После открытия объекта по вопросам гарантии и обслуживания можно обращаться в нашу сервисную службу.</p>
    </div>
    <ol class="ip-route">
        <li><h3>Расчёт нагрузки</h3><p>Уточняем задачи и рассчитываем нагрузку: от количества посадочных мест до объёма белья в высокий сезон.</p></li>
        <li><h3>Проектирование</h3><p>Разрабатываем технологическую планировку, размещаем оборудование и определяем требования к подключениям.</p></li>
        <li><h3>Комплектация</h3><p>Подбираем и поставляем оборудование. По задачам проекта добавляем текстиль, мебель, освещение и профессиональную химию.</p></li>
        <li><h3>Запуск</h3><p>Монтируем оборудование, выполняем пусконаладку и обучаем персонал работе с техникой.</p></li>
    </ol>
    <div class="ip-actions ip-note"><a class="ip-link ip-arrow" href="/kompleksnoe-osnashhenie-otelej/">Комплексное оснащение отелей</a><a class="ip-link ip-arrow" href="/tehnologicheskoe-proektirovanie/">Технологическое проектирование</a></div>
</div></section>

<section id="projects" class="ip-block ip-block--tint"><div class="container">
    <div class="ip-head ip-head--split"><h2>Наши проекты</h2><a class="ip-link ip-arrow" href="/portfolio/">Все проекты</a></div>
    <p class="ip-clients">Среди наших клиентов — <strong>MANTERA Supreme Seaside 5*, «Кофемания» и Hilton.</strong></p>
    <div class="ip-grid ip-grid--3">
        <article class="ip-project"><a href="/portfolio/mantera-supreme-seaside-5-2/"><img src="<?= $img ?>mantera-hotel.webp" width="1200" height="675" alt="Проект оснащения прачечной MANTERA Supreme Seaside 5*" loading="lazy"><div class="ip-project__body"><span class="ip-project__type">Прачечная</span><h3>MANTERA Supreme Seaside 5*</h3><p>Оснащение прачечной курорта</p><span class="ip-link ip-arrow">Смотреть проект</span></div></a></article>
        <article class="ip-project"><a href="/portfolio/kofemaniya-shkola-shefov-moskva-novinskiy-bulvar-2026-god/"><img src="<?= $img ?>shkola-shefov.webp" width="1000" height="563" alt="Кухня проекта «Школа шефов»" loading="lazy"><div class="ip-project__body"><span class="ip-project__type">Профессиональная кухня</span><h3>«Кофемания» — «Школа шефов»</h3><p>Оснащение кухни в Москве</p><span class="ip-link ip-arrow">Смотреть проект</span></div></a></article>
        <article class="ip-project"><a href="/portfolio/vladivostok-grand-hotel-spa/"><img src="<?= $img ?>vladivostok-benuar.webp" width="750" height="1125" alt="Проект VLADIVOSTOK Grand Hotel &amp; SPA" loading="lazy"><div class="ip-project__body"><span class="ip-project__type">Гостиничный текстиль</span><h3>VLADIVOSTOK Grand Hotel &amp; SPA</h3><p>Поставка текстиля для отеля</p><span class="ip-link ip-arrow">Смотреть проект</span></div></a></article>
    </div>
    <details class="ip-more"><summary>Другие клиенты и объекты по направлениям</summary><div class="ip-more__body">
        <p><strong>Кухни.</strong> «Кофемания» (Bez Tarelok), Hilton, Holiday Inn, частная резиденция в Барвихе и частные дома в Краснодаре и Таганькове.</p>
        <p><strong>Прачечные.</strong> RODINA Residences Vladivostok 5*, апарт-отель IDERA, отель «НебоАрт», парк-отель «Дубки» и гольф-клуб «Целеево».</p>
        <p><strong>Текстиль.</strong> MANTERA Supreme Seaside 5*, отели «Дача Рахманинов» 5* и RUMA, Riviera Wellness Resort, Palmira Istra Resort и ресторан Rony Oyster.</p>
    </div></details>
</div></section>

<section id="service" class="ip-block"><div class="container">
    <div class="ip-head"><h2>Комплексная гарантия, сервис и запчасти</h2><p>По гарантийным вопросам комплексного проекта можно обращаться напрямую в ПРОФЭКВИП. Наша сервисная служба принимает обращения по поставленному оборудованию и выполненным нами работам. Сроки и объём гарантии определяются условиями договора.</p></div>
    <div class="ip-grid ip-grid--2">
        <article class="ip-card"><h3>Собственная сервисная служба</h3><p>Проводим диагностику, техническое обслуживание и ремонт. После окончания гарантии продолжаем обслуживать оборудование и подбирать запчасти.</p><a class="ip-link ip-arrow" href="/servisnoe-obsluzhivanie/">Сервисное обслуживание</a></article>
        <article class="ip-card"><h3>Запчасти и расходники в Москве</h3><p>Подбираем детали по модели оборудования и поставляем запчасти и аксессуары для профессиональных кухонь, прачечных и химчисток. Востребованное оборудование, запчасти и расходные материалы держим на складе в Москве.</p><a class="ip-link ip-arrow" href="/postavka-aksessuarov-i-zapasnyh-chastej/">Запчасти и аксессуары</a></article>
    </div>
</div></section>

<section id="contacts" class="ip-block ip-block--tint"><div class="container">
    <div class="ip-geo">
        <div class="ip-geo__copy"><h2>Контакты</h2><p><strong>Головной офис</strong> — Москва.<br><strong>Представительства</strong> — Сочи и Симферополь.</p><a class="ip-link ip-arrow" href="/kontakty/">Контакты офисов</a></div>
        <dl><div><dt>Телефон</dt><dd><a class="ip-phone" href="tel:+74993023762">8 (499) 302-37-62</a></dd></div><div><dt>Почта</dt><dd><a class="ip-link" href="mailto:info@prof-equip.ru">info@prof-equip.ru</a></dd></div></dl>
    </div>
</div></section>
</div>
<?php infoPages_RenderForm(); ?>
<?php infoPages_RenderNews(); ?>
<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php"); ?>
