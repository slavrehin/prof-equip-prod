<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/local/include/info_pages.php");
$APPLICATION->SetPageProperty("title", "Консалтинг для прачечных, химчисток, ресторанов, гостиниц, больниц.");
$APPLICATION->SetPageProperty("description", "Консультации ПРОФЭКВИП по оснащению отелей, ресторанов, прачечных и химчисток. Расчёт нагрузки, подбор оборудования, профессиональной химии и текстиля.");
$APPLICATION->SetTitle("Консалтинг по оснащению объектов");
$APPLICATION->SetAdditionalCSS(SITE_TEMPLATE_PATH . "/assets/css/info-pages.css");
$img = SITE_TEMPLATE_PATH . "/assets/img/info/";
?>
<div class="ip-page">
<section class="service-content ip-top">
    <div class="container">
        <?php infoPages_RenderTitle(); ?>
        <div class="ip-hero">
            <div class="ip-hero__copy">
                <p class="ip-lead">Помогаем принять технические решения при открытии и модернизации отелей, ресторанов, прачечных и химчисток. Разбираем нагрузку и ограничения объекта, сравниваем варианты оснащения и объясняем, как выбранное решение повлияет на ежедневную работу.</p>
                <div class="ip-actions"><a class="ip-btn" href="#request">Обсудить проект</a><a class="ip-link" href="#cases">Примеры проектов</a></div>
            </div>
            <figure class="ip-hero__figure ip-hero__figure--caption"><img src="<?= $img ?>cleanexpo-stand.webp" width="1200" height="900" alt="Команда и партнёры у стенда ПРОФЭКВИП на выставке CleanExpo 2026"><figcaption>Стенд ПРОФЭКВИП на CleanExpo 2026</figcaption></figure>
        </div>
        <dl class="ip-facts">
            <div><dt>Собственное проектное бюро</dt><dd>Планировки, рабочие потоки и требования к подключениям</dd></div>
            <div><dt>Специалисты по оснащению</dt><dd>Кухонное и прачечное оборудование, текстиль и химия</dd></div>
            <div><dt>Технологи и сервис</dt><dd>Режимы работы, запуск и обслуживание оборудования</dd></div>
        </dl>
    </div>
</section>

<nav class="ip-nav" aria-label="Разделы страницы"><div class="container"><a href="#services">Чем помогаем</a><a href="#cases">Опыт и проекты</a><a href="#expertise">Компетенции команды</a><a href="#request">Консультация</a></div></nav>

<section id="services" class="ip-block"><div class="container">
    <div class="ip-head"><h2>С какими задачами работаем</h2><p>Подключаемся, когда нужно оценить концепцию нового объекта, подготовить техническое задание или улучшить работу действующей площадки.</p></div>
    <div class="ip-grid ip-grid--2">
        <article class="ip-card"><h3>Концепция и нагрузка</h3><p>Уточняем формат объекта, меню и часы пик на кухне, объём и состав белья в прачечной. Для гостиницы помогаем оценить, что рациональнее при её загрузке: своя прачечная или аутсорсинг.</p></article>
        <article class="ip-card"><h3>Планировка и подбор техники</h3><p>Проверяем, как будут двигаться персонал, продукты, посуда или бельё. Сопоставляем оборудование по производительности, габаритам и требованиям к инженерным подключениям. При необходимости подключаем проектное бюро.</p><a class="ip-link ip-arrow" href="/tehnologicheskoe-proektirovanie/">Технологическое проектирование</a></article>
        <article class="ip-card"><h3>Технология стирки и профессиональная химия</h3><p>Подбираем средства под тип ткани и загрязнений, даём рекомендации по дозированию и программам стирки. Для действующей прачечной разбираем, где можно снизить расход воды, энергии и химии.</p></article>
        <article class="ip-card"><h3>Текстиль и комплектация</h3><p>Подбираем текстиль для номерного фонда, ресторанов и SPA с учётом стандартов объекта и интенсивности стирки. Помогаем подготовить техническое задание на изготовление и даём рекомендации по уходу.</p></article>
    </div>
    <p class="ip-text ip-note">По итогам консультации можно согласовать следующий шаг: сравнение вариантов комплектации, подготовку технического задания, проектирование или сопровождение запуска.</p>
</div></section>

<section id="cases" class="ip-block ip-block--tint"><div class="container">
    <div class="ip-head ip-head--split"><div><h2>Опыт на объектах разного формата</h2><p>В курортной прачечной важен объём обработки, в учебной кухне — сценарии занятий, а в ресторанном комплексе — требования каждой концепции.</p></div><a class="ip-link ip-arrow" href="/portfolio/">Все проекты</a></div>
    <div class="ip-grid ip-grid--3">
        <article class="ip-project"><a href="/portfolio/mantera-supreme-seaside-5-2/"><img src="<?= $img ?>mantera-laundry.webp" width="800" height="450" alt="Стиральные машины в прачечной MANTERA Supreme Seaside" loading="lazy"><div class="ip-project__body"><span class="ip-project__type">Курортный комплекс · Прачечная</span><h3>MANTERA Supreme Seaside 5*</h3><p>Подобрали и поставили оборудование для большого потока гостиничного текстиля. Комплектация охватила стирку, сушку, химчистку, финишную обработку и упаковку.</p><span class="ip-link ip-arrow">Смотреть проект</span></div></a></article>
        <article class="ip-project"><a href="/portfolio/kofemaniya-shkola-shefov-moskva-novinskiy-bulvar-2026-god/"><img src="<?= $img ?>shkola-shefov.webp" width="1000" height="563" alt="Учебная кухня «Школы шефов»" loading="lazy"><div class="ip-project__body"><span class="ip-project__type">Образовательный проект · Кухня</span><h3>«Кофемания» — «Школа шефов»</h3><p>Подобрали и поставили профессиональное оборудование для мастер-классов и практических занятий в условиях, приближенных к работе ресторанной кухни.</p><span class="ip-link ip-arrow">Смотреть проект</span></div></a></article>
        <article class="ip-project"><a href="/portfolio/vladivostok-grand-hotel-spa/"><img src="<?= $img ?>vladivostok-benuar.webp" width="750" height="1125" alt="Интерьер проекта VLADIVOSTOK Grand Hotel &amp; SPA" loading="lazy"><div class="ip-project__body"><span class="ip-project__type">Гостиничный комплекс · Текстиль</span><h3>VLADIVOSTOK Grand Hotel &amp; SPA</h3><p>Поставили коллекции профессионального текстиля для пяти гастрономических концепций. В каждом заведении учли его формат и стиль интерьера.</p><span class="ip-link ip-arrow">Смотреть проект</span></div></a></article>
    </div>
</div></section>

<section id="expertise" class="ip-block"><div class="container">
    <div class="ip-head"><h2>Компетенции команды</h2><p>К одной задаче можем подключить проектировщика, специалиста по комплектации, технолога и сервисного инженера. Это помогает учесть, как оборудование будет установлено, как им будет пользоваться персонал и как его обслуживать.</p></div>
    <div class="ip-expertise">
        <article><h3>Опыт оснащения и запуска</h3><p>Учитываем разные рабочие сценарии — от учебной кухни и гостиничной постирочной до курортного прачечного комплекса с несколькими участками обработки.</p></article>
        <article><h3>Профильное обучение</h3><p>Сотрудники проходят обучение по оборудованию и технологиям его эксплуатации. Эти знания применяем при подборе техники, настройке рабочих процессов и обучении персонала заказчика.</p></article>
        <article><h3>Участие в отраслевых выставках</h3><p>На CleanExpo и ПИР Экспо показываем решения, знакомимся с новыми технологиями и обсуждаем с заказчиками и партнёрами задачи действующих и будущих объектов.</p><a class="ip-link ip-arrow" href="/novosti/profekvip-na-cleanexpo-2026/">ПРОФЭКВИП на CleanExpo</a></article>
    </div>
</div></section>

<section id="request" class="ip-block ip-block--request"><div class="container">
    <div class="ip-request">
        <div><h2>Обсудим ваш объект</h2><p>Расскажите, что планируете открыть или изменить. По исходным данным подскажем, с чего начать и каких специалистов подключить.</p>
            <div class="ip-actions"><a class="ip-btn" href="#form">Запросить консультацию</a><a class="ip-phone" href="tel:+74993023762">8 (499) 302-37-62</a></div></div>
        <div class="ip-checklist"><h3>Что указать в обращении</h3><ul><li>Город и формат объекта.</li><li>На каком этапе проект и какую задачу нужно решить.</li><li>Планировка, предполагаемая загрузка или список оборудования, если они уже есть.</li><li>Желаемый срок запуска и контакт для связи.</li></ul></div>
    </div>
</div></section>
</div>
<?php infoPages_RenderForm('Запросить консультацию'); ?>
<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php"); ?>
