# Fresco Maggiore: халаты (2026-12-02)

Задача Bitrix24 [№9769](https://profequip.bitrix24.ru/company/personal/user/227/tasks/task/view/9769/) — «Прошу халаты в каталог направления Текстиль».

Раздел «Халаты» (`/product-category/halaty/`), в нём уже было 12 товаров.

- `products.json` — 9 моделей: Dune, Canali, Catena, Francia, Massoni Leggero, Lino, Pillola, Massoni, Privilegio.
  Источник — вложения задачи: «Описания халатов.docx» (название, описание для анонса, описание, характеристики)
  и 9 архивов фото. Тексты из docx перенесены без переписывания.
- Карточка повторяет существующие халаты Fresco Maggiore (ID 2421–2430): свойства по отдельности (не `SPECS`),
  `BRAND` + `PROIZVODITEL`, товар каталога без цены — текстиль продаётся оптом только юридическим лицам.
- Фото — партия `local/deploy/product_photos/batches/halaty_fresco_20261202` (9 товаров × 4 кадра).

## Расхождения в исходнике

- **Lino**: в блоке описания «Страна: Китай», в характеристиках «Страна: Россия» — взято значение из характеристик
  (Россия). Если верно «Китай», поправить `COUNTRY` в `products.json` и перезапустить импорт.
- **Massoni Leggero** в docx продублирован дважды одним и тем же текстом — создаётся одна карточка.
- Отдельных свойств «Материал лицевой/изнаночной стороны» в каталоге нет: значения сведены в «Материал»
  (`вафельная ткань / велюр` и т. п.), как у существующих двухсторонних халатов. Полные формулировки сторон
  остались в «Описании для анонса».
- Для лна и вискозы числовых свойств состава нет (есть только хлопок и полиэстер) — у Lino состав указан строкой
  в «Состав ткани».
- Свойство «Тип изделия» (`TIP_IZDELIYA`) в каталоге отключено (ACTIVE=N) — не заполняется; для фильтра
  используется «Тип» (`TIP_TOVARA` = Халаты).
- На фото **Privilegio** видна вышивка чужого логотипа («RS») — кадр поставщика, иллюстрирующий возможность
  фирменной вышивки. Если это нежелательно, убрать соответствующий кадр из `map.json` партии фото.

## Прод

```bash
ssh root@89.111.178.85 "mysqldump --defaults-extra-file=/root/.my-prof.cnf --single-transaction --no-tablespaces profdb \
  | gzip > /backup/prod_db_before_halaty_fresco_\$(date +%Y%m%d_%H%M%S).sql.gz"
ssh root@89.111.178.85 "cd /var/www/prof-equip.ru/docs && sudo -u www-data php local/deploy/halaty_fresco_20261202/import.php --dry"
ssh root@89.111.178.85 "cd /var/www/prof-equip.ru/docs && sudo -u www-data php local/deploy/halaty_fresco_20261202/import.php \
  --log=/var/www/prof-equip.ru/rollback_halaty_fresco_20261202.json"
ssh root@89.111.178.85 "cd /var/www/prof-equip.ru/docs && sudo -u www-data php local/deploy/product_photos/import.php halaty_fresco_20261202 \
  --log=/var/www/prof-equip.ru/rollback_photos_halaty_fresco_20261202.json"
```

Откат: сначала фото (`product_photos/import.php --rollback=…`), затем
`import.php --rollback=/var/www/prof-equip.ru/rollback_halaty_fresco_20261202.json`.

## Фото

Исходники — предметные и сюжетные кадры поставщика (4 на модель), вписаны в квадрат 1200×1200 JPEG через
`site/photos/_scripts/normalize.py` с `--no-crop --keep-bg`: кадрирование и фон оригинала не меняются.

- `--no-crop` добавлен в скрипт для этой партии: на светлом изделии поверх светлого фона обрезка по маске
  съедала края халата.
- `--keep-bg` обязателен: выбеливание фона на белых и бежевых халатах выжигает фактуру ткани (изделие
  выглядит «светящимся») и искажает цвет льна. Фон на фото поставщика ровный светло-бежевый.
- У Catena превью — предметный кадр (второй в архиве), сюжетный перенесён в галерею.
