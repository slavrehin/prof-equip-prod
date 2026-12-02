<?php

use Bitrix\Main\EventManager;

$eventManager = EventManager::getInstance();
ini_set('error_log', $_SERVER['DOCUMENT_ROOT'] . '/error.log');
/*
Project includes
*/
require_once(__DIR__ . '/include/constants.php');
require_once(__DIR__ . '/include/function.php');
require_once(__DIR__ . '/include/landing.php'); // лендинги направлений (компонент custom:direction.landing)
require_once(__DIR__ . '/include/landing_editor.php'); // редактор содержимого лендинга в карточке направления
require_once(__DIR__ . '/include/brand_landing_editor.php'); // посадки брендов (компонент custom:brand.landing)
// require_once(__DIR__ . '/events/events.php');
//require_once __DIR__ . '/include/custom_fields.php';
require_once(__DIR__ . '/include/smartcaptcha.php');
require_once(__DIR__ . '/include/site_search.php'); // поиск по каталогу + подсказки в шапке
require_once(__DIR__ . '/include/catalog_standard.php'); // стандарт характеристик каталога: структура, свойства, фильтры по разделам
require_once(__DIR__ . '/include/product_type.php'); // «Тип» товара (TIP_TOVARA) — фасет фильтра на страницах брендов
require_once(__DIR__ . '/include/seo_tags.php'); // SEO-теги: посадочные подборки /product-category/<раздел>/<тег>/

/**** autoload ****/
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/vendor/autoload.php');

function sendFormToBitrix24($RESULT_ID, $arFields) {
    // Определяем ID результата (он может быть в arFields)
    $realResultId = 0;
    
    if (is_numeric($arFields) && $arFields > 0) {
        $realResultId = $arFields;
    } elseif (is_numeric($RESULT_ID) && $RESULT_ID > 0) {
        $realResultId = $RESULT_ID;
    } elseif (is_array($arFields) && isset($arFields['RESULT_ID'])) {
        $realResultId = $arFields['RESULT_ID'];
    }
    
    if ($realResultId <= 0) {
        return;
    }
    
    // Маппинг форм и их полей
    $formMapping = [
        'SIMPLE_FORM_1' => [
            'name_field' => 'order_name',
            'phone_field' => 'order_phone',
            'email_field' => 'order_email',
            'message_field' => 'order_message',
            'product_field' => 'order_product',
            'url_field' => 'order_url',
            'client_id_field' => 'order_client_id',
            'utm_source_field' => 'order_utm_source',
            'utm_medium_field' => 'order_utm_medium',
            'utm_campaign_field' => 'order_utm_campaign',
            'utm_content_field' => 'order_utm_content',
            'utm_term_field' => 'order_utm_term',
            'title' => 'Заявка с формы Запросить стоимость'
        ],
        'SIMPLE_FORM_2' => [
            'name_field' => 'calculate_name',
            'phone_field' => 'calculate_phone',
            'email_field' => 'calculate_email',
            'message_field' => 'calculate_company',
            'product_field' => 'calculate_comment',
            'url_field' => 'calculate_url',
            'client_id_field' => 'calculate_client_id',
            'utm_source_field' => 'calculate_utm_source',
            'utm_medium_field' => 'calculate_utm_medium',
            'utm_campaign_field' => 'calculate_utm_campaign',
            'utm_content_field' => 'calculate_utm_content',
            'utm_term_field' => 'calculate_utm_term',
            'title' => 'Заявка с формы Рассчитать проект'
        ],
        'SIMPLE_FORM_3' => [
            'name_field' => 'consultation_name',
            'phone_field' => 'consultation_phone',
            'email_field' => 'consultation_email',
            'message_field' => 'consultation_message',
            'product_field' => '',
            'url_field' => 'consultation_url',
            'client_id_field' => 'consultation_client_id',
            'utm_source_field' => 'consultation_utm_source',
            'utm_medium_field' => 'consultation_utm_medium',
            'utm_campaign_field' => 'consultation_utm_campaign',
            'utm_content_field' => 'consultation_utm_content',
            'utm_term_field' => 'consultation_utm_term',
            'title' => 'Заявка с формы Консультация'
        ]
    ];

    // Подключаем модуль веб-форм
    if (!CModule::IncludeModule('form')) {
        return;
    }
    
    // Получаем информацию о результате формы
    $rsResult = CFormResult::GetByID($realResultId);
    if (!$rsResult) {
        return;
    }
    
    $arResult = $rsResult->Fetch();
    if (!$arResult) {
        return;
    }
    
    $formId = $arResult['FORM_ID'];
    
    // Получаем SID формы
    $rsForm = CForm::GetByID($formId);
    if (!$rsForm) {
        return;
    }
    
    $arForm = $rsForm->Fetch();
    if (!$arForm) {
        return;
    }
    
    $formSid = $arForm['SID'];
    
    // Проверяем, что форма из нашего списка
    if (!isset($formMapping[$formSid])) {
        return;
    }
    
    $mapping = $formMapping[$formSid];
    
    // Получаем данные формы
    $arResultRaw = [];
    $arResultAnswers = [];
    $arResultFilter = [];
    CFormResult::GetDataByID($realResultId, $arResultRaw, $arResultAnswers, $arResultFilter);
    
    // Собираем данные из полей формы
    $formData = [];
    foreach ($arResultFilter as $fieldSid => $fieldData) {
        if (is_array($fieldData) && !empty($fieldData)) {
            $firstField = reset($fieldData);
            if (isset($firstField['USER_TEXT']) && !empty($firstField['USER_TEXT'])) {
                $formData[$fieldSid] = $firstField['USER_TEXT'];
            }
        }
    }
    
    // Извлекаем значения полей
    $name = !empty($formData[$mapping['name_field']]) ? $formData[$mapping['name_field']] : 'Клиент';
    $phone = $formData[$mapping['phone_field']] ?? '';
    $email = $formData[$mapping['email_field']] ?? '';
    $message = $formData[$mapping['message_field']] ?? '';
    $product = isset($mapping['product_field']) && $mapping['product_field'] ? ($formData[$mapping['product_field']] ?? '') : '';
    $url = $formData[$mapping['url_field']] ?? '';
    $clientId = $formData[$mapping['client_id_field']] ?? '';
    $utmSource = $formData[$mapping['utm_source_field']] ?? '';
    $utmMedium = $formData[$mapping['utm_medium_field']] ?? '';
    $utmCampaign = $formData[$mapping['utm_campaign_field']] ?? '';
    $utmContent = $formData[$mapping['utm_content_field']] ?? '';
    $utmTerm = $formData[$mapping['utm_term_field']] ?? '';

    // Если телефон не указан, не отправляем лид
    if (empty($phone)) {
        return;
    }
    
    // Формируем комментарий
    $comments = "Форма: $formSid\n";
    $comments .= "Дата: " . date("d.m.Y H:i:s") . "\n";
    
    if (!empty($message)) {
        $comments .= "Сообщение: $message\n";
    }
    
    if (!empty($product)) {
        $comments .= "Продукт/Комментарий: $product\n";
    }
    
    if (!empty($url)) {
        $comments .= "URL: $url\n";
    }
    
    $webhookUrl = BITRIX24_WEBHOOK_URL;
    
    // Данные для лида
    $leadData = [
        'fields' => [
            'TITLE' => $mapping['title'],
            'NAME' => $name,
            'PHONE' => [['VALUE' => $phone, 'VALUE_TYPE' => 'WORK']],
            'COMMENTS' => $comments,
        ]
    ];
    
    // Добавляем email, если указан
    if (!empty($email)) {
        $leadData['fields']['EMAIL'] = [['VALUE' => $email, 'VALUE_TYPE' => 'WORK']];
    }

    // Client ID Метрики и UTM-метки — для сквозной аналитики и матчинга
    // лида со стадиями в CRM. UF_CRM_1771401080 — поле с символьным названием
    // "metrika_client_id", которое читает расширение b242ya (это НЕ то же
    // самое, что UF_CRM_YA_CID/UF_CRM_YA_COUNTER_ID — те подписаны "...B242YA"
    // и, похоже, заполняются самим расширением только для нативных форм/
    // виджетов Битрикс24; для своих форм читается именно metrika_client_id).
    // Проверено через crm.lead.fields на самой CRM — оба поля существуют,
    // но с разными кодами и разным назначением.
    if (!empty($clientId)) {
        $leadData['fields']['UF_CRM_1771401080'] = $clientId; // metrika_client_id
        $leadData['fields']['UF_CRM_YA_CID'] = $clientId;
        $leadData['fields']['UF_CRM_YA_COUNTER_ID'] = (string)YANDEX_METRIKA_COUNTER_ID;
    }
    if (!empty($utmSource)) {
        $leadData['fields']['UTM_SOURCE'] = $utmSource;
    }
    if (!empty($utmMedium)) {
        $leadData['fields']['UTM_MEDIUM'] = $utmMedium;
    }
    if (!empty($utmCampaign)) {
        $leadData['fields']['UTM_CAMPAIGN'] = $utmCampaign;
    }
    if (!empty($utmContent)) {
        $leadData['fields']['UTM_CONTENT'] = $utmContent;
    }
    if (!empty($utmTerm)) {
        $leadData['fields']['UTM_TERM'] = $utmTerm;
    }

    // На тестовой копии не отправляем лиды в боевой Bitrix24 — иначе тестовые заявки
    // попадут в реальную CRM. Собранный payload логируем, чтобы проверять маппинг полей.
    if ($_SERVER['HTTP_HOST'] === 'test3.prof-equip.ru') {
        error_log('[test3] sendFormToBitrix24 (не отправлено): ' . json_encode($leadData, JSON_UNESCAPED_UNICODE));
        return;
    }

    // Отправляем запрос в Битрикс24
    $queryUrl = $webhookUrl . 'crm.lead.add.json';
    $queryData = http_build_query($leadData);

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_POST => 1,
        CURLOPT_HEADER => 0,
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_URL => $queryUrl,
        CURLOPT_POSTFIELDS => $queryData,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $result = curl_exec($curl);
    curl_close($curl);
    
    return json_decode($result, true);
}

$eventManager->addEventHandler('form', 'onAfterResultAdd', 'sendFormToBitrix24');



/**
 * Редирект на основе соответствия текущего URL свойству FROM
 */
function redirect_by_infoblock_properties() {

    if (defined('ADMIN_SECTION') && ADMIN_SECTION === true) {
        return;
    }
    if (defined('BX_AJAX') && BX_AJAX === true) {
        return;
    }
    
    global $APPLICATION;
    
    $currentUrl = $APPLICATION->GetCurDir();
    
    if (empty($currentUrl) || $currentUrl == '/') {
        return;
    }
    
    if (!\Bitrix\Main\Loader::includeModule('iblock')) {
        return;
    }

    // Адрес стал страницей SEO-тега (например, старый /product-category/professionalnyj-tekstil/yubki/
    // теперь подборка «Юбки») — ручной редирект из админки больше не нужен, страница отдаётся сама.
    if (class_exists('SeoTags') && preg_match('#^/product-category/([^/]+)/([^/]+)/$#', $currentUrl, $tagUrlMatch)
        && SeoTags::find($tagUrlMatch[1], $tagUrlMatch[2])) {
        return;
    }
    
    $arSelect = [
        'ID',
        'IBLOCK_ID',
        'PROPERTY_FROM',
        'PROPERTY_WHERE'
    ];
    
    $arFilter = [
        'IBLOCK_ID' => GetIBlockIDByCode("redirect"),
        'ACTIVE' => 'Y',
        '!PROPERTY_FROM' => false, // Исключаем пустые значения FROM
        '!PROPERTY_WHERE' => false  // Исключаем пустые значения WHERE
    ];
    
    $res = CIBlockElement::GetList(
        [], // Сортировка
        $arFilter,
        false,
        false,
        $arSelect
    );
    
    $redirectUrl = null;
    
    while ($ob = $res->GetNextElement()) {
        $arFields = $ob->GetFields();
        $arProps = $ob->GetProperties();
        
        $fromValue = $arProps['FROM']['VALUE'] ?? '';
        $whereValue = $arProps['WHERE']['VALUE'] ?? '';
        
        // Пропускаем, если значения пустые
        if (empty($fromValue) || empty($whereValue)) {
            continue;
        }
        
        // Нормализуем URL для сравнения
        $normalizedFrom = normalizeUrlForRedirect($fromValue);
        $normalizedCurrent = normalizeUrlForRedirect($currentUrl);
        
        // Проверяем точное соответствие
        if ($normalizedFrom === $normalizedCurrent) {
            $redirectUrl = $whereValue;
            break;
        }
        
        // Дополнительно проверяем, содержится ли FROM в текущем URL (для вложенных страниц)
        // Раскомментируйте, если нужно
        /*
        if (strpos($normalizedCurrent, $normalizedFrom) !== false) {
            $redirectUrl = $whereValue;
            break;
        }
        */
    }
    
    // Выполняем редирект, если найдено соответствие
    if ($redirectUrl) {
        // Проверяем, не пытаемся ли мы редиректнуть на тот же URL
        $normalizedRedirect = normalizeUrlForRedirect($redirectUrl);
        $normalizedCurrent = normalizeUrlForRedirect($currentUrl);
        
        if ($normalizedRedirect !== $normalizedCurrent) {
            // Используем 301 редирект для постоянного перенаправления
            LocalRedirect($redirectUrl, true, '301 Moved Permanently');
        }
    }
}

/**
 * Вспомогательная функция для нормализации URL
 */
function normalizeUrlForRedirect($url) {
    // Удаляем GET-параметры, если они есть
    if (strpos($url, '?') !== false) {
        $url = substr($url, 0, strpos($url, '?'));
    }
    
    // Удаляем слеш в конце, если он есть и это не просто слеш
    if ($url !== '/') {
        $url = rtrim($url, '/');
    }
    
    return $url;
}

redirect_by_infoblock_properties();