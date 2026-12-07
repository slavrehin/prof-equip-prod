<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
// Страница собрана на компоненте лендингов направлений — та же стилистика, что у «Прачечной» и «Текстиля» (Б24 #9801).
// Title/description и H1 — вкладка «SEO» элемента; содержимое блоков — Контент -> «О компании» -> элемент «О компании»,
// вкладка «Лендинг» (см. local/components/custom/direction.landing/README.md).
$APPLICATION->SetTitle("О компании ПРОФЭКВИП");
$APPLICATION->IncludeComponent(
    "custom:direction.landing",
    "",
    [
        "DIRECTION_CODE" => "about",
        "DIRECTION_IBLOCK_CODE" => "aboutpage",
        "CACHE_TIME" => 3600,
    ],
    false
);
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php");
