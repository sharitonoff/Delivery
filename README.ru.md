# Delivery

**Версия: 4.1.0**

PHP-библиотека для определения возможных служб доставки по формату трек-номера.
Не требует внешних зависимостей.

Справочник содержит **111 служб доставки**, из которых **92** поддерживают автоматическое определение по **102** регулярным выражениям. Ещё 19 служб доступны только по коду. В расширенном режиме добавлены 7 правил для 6 существующих перевозчиков (109 правил суммарно).

## Требования

- PHP 8.2–8.x (ограничение Composer: `^8.2`).
- Расширение PCRE.
- Composer — для установки пакета и автоматической загрузки классов (необязательно при ручном подключении).

## Структура проекта

```text
Delivery/
├── src/
│   ├── Delivery.php             # совместимый фасад Webjob\Delivery
│   ├── compat.php               # алиасы предыдущих классов
│   └── Delivery/
│       ├── Contracts/
│       ├── Data/
│       ├── Enums/
│       ├── Registry/
│       ├── Resources/
│       ├── Services/
│       └── Validators/
├── delivery.class.php           # старый путь ручного подключения
├── tests/
├── benchmarks/
├── examples/
├── .github/
├── composer.json
├── README.md
├── README.ru.md
├── UPGRADE.md
├── SECURITY.md
└── CHANGELOG.md
```

[English documentation](README.md)

## Установка

### Через Composer

После добавления `composer.json` в GitHub-репозиторий пакет можно установить напрямую из него, без публикации в Packagist:

```bash
composer config repositories.delivery vcs https://github.com/sharitonoff/Delivery.git
composer require webjob/delivery:dev-main
```

Для установки стабильной версии вместо ветки `dev-main` используйте ограничение версии после создания соответствующего Git-тега, содержащего `composer.json`:

```bash
composer require "webjob/delivery:^4.1"
```

Подключение в обычном PHP-проекте:

```php
use Webjob\Delivery;

require_once __DIR__ . '/vendor/autoload.php';

$services = Delivery::getService('RR123456785RU');
```

В проектах с уже настроенной автозагрузкой Composer (например, Laravel) достаточно импортировать класс `Webjob\Delivery`.

### Ручное подключение (без Composer)

Скачайте репозиторий или скопируйте **всю папку `src/`** в свой проект, сохранив структуру. Фасад самостоятельно подключает необходимые классы при ручном использовании.

```php
use Webjob\Delivery;

require_once __DIR__ . '/src/Delivery.php';
```

Старое имя файла `delivery.class.php` заменено на `src/Delivery.php`. При ручном подключении обновите путь в существующем проекте. Имена публичных методов сохраняются. Начиная с версии 3.0.0 пространство имён изменено: замените `use Haritonof\Delivery;` на `use Webjob\Delivery;` во всех проектах.

## Примеры использования

### Определение службы доставки

```php
Delivery::getService('RR123456785RU');
// ['ruspost']

Delivery::getService(' rr 123456785 ru ');
// ['ruspost']
```

Метод возвращает массив кодов всех подходящих служб. Если номер соответствует нескольким правилам, возвращаются все совпадения:

```php
Delivery::getService('RV123456785HK');
// ['cainiao', 'hkpost']
```

Если номер некорректен или ни одно правило не подошло, возвращается пустой массив.

### Получение названия службы по коду

```php
Delivery::getInfo('ruspost');
// 'Почта России'

Delivery::getInfo('cdek');
// 'СДЭК'

Delivery::getInfo('unknown');
// ''
```

### Нормализация трек-номера

```php
Delivery::normalize(' rr 123456785 ru ');
// 'RR123456785RU'

Delivery::normalize('tba123456789012');
// 'TBA123456789012'

Delivery::normalize('0000123456789');
// '0000123456789'

Delivery::normalize('123-4567890');
// ''
```

Нормализация выполняется автоматически в `getService()`. Дополнительный вызов не нужен.

Допустимые данные — строки и целые числа. Для сохранения ведущих нулей передавайте трек-номер строкой. Пробельные символы удаляются, латинские буквы приводятся к верхнему регистру. Остальные символы, кроме латинских букв и цифр, считаются недопустимыми. Для некорректных значений `normalize()` возвращает пустую строку.

### Работа со справочником и проверка формата

```php
Delivery::exists('cdek');
// true

Delivery::getCarrier('cdek');
// ['code' => 'cdek', 'name' => 'СДЭК', 'autodetect' => true]

Delivery::getCarriers();
// Список всех 111 служб в порядке справочника.

Delivery::count();
// 111

Delivery::supportsAutoDetection('dellin');
// false

Delivery::validate('1234567890', 'cdek');
// true

Delivery::validate('RR123456785RU', 'cdek');
// false
```

Коды служб чувствительны к регистру. Для неизвестных кодов `getCarrier()` возвращает `null`, `exists()` и `supportsAutoDetection()` — `false`. Метод `validate()` возвращает `false`, если код не зарегистрирован, у службы нет правил автоматического определения или номер не соответствует формату.

### Международный формат UPU S10

Идентификатор S10 состоит из 13 символов: двух букв индикатора услуги, восьми цифр серийного номера, контрольной цифры и двух букв кода страны, под чьей ответственностью был выдан номер.

Пример структуры (синтетический номер):

```text
RR 47312482 9 RU
```

```php
Delivery::isS10Format('RR473124828RU');
// true — структура совпадает, хотя контрольная цифра неверна

Delivery::validateS10('RR473124829RU');
// true

Delivery::validateS10('RR473124828RU');
// false

Delivery::calculateS10CheckDigit('47312482');
// 9

Delivery::calculateS10CheckDigit('00000008');
// 0

Delivery::calculateS10CheckDigit('123');
// null

Delivery::parseS10(' rr 473124829 ru ');
```

Результат разбора:

```php
[
    'tracking_number' => 'RR473124829RU',
    'service_indicator' => 'RR',
    'serial_number' => '47312482',
    'check_digit' => 9,
    'expected_check_digit' => 9,
    'country_code' => 'RU',
    'checksum_valid' => true,
]
```

При неверной контрольной цифре `parseS10()` всё равно возвращает данные с `checksum_valid = false`. Если структура не соответствует формату S10, результат — `null`. Ведущие нули серийного номера сохраняются; для них передавайте строку.

Контрольная цифра вычисляется на основании восьми цифр серийного номера по алгоритму взвешенного модуля 11 из [UPU S10-12, раздел 5.4](https://www.upu.int/UPU/media/upu/files/postalSolutions/programmesAndServices/standards/S10-12.pdf). Проверка выполняется полностью локально.

`validateS10()` проверяет структуру и контрольную цифру, но не проверяет актуальность или назначение кодов UPU, не определяет страну назначения и не подтверждает существование отправления. Не каждый номер формата A2-N9-A2 является действительно выданным идентификатором S10.

Старые методы `getService()` и `validate()` по-прежнему проверяют только форматы перевозчиков, без обязательной проверки S10. Если приложению нужна дополнительная проверка:

```php
$track = 'RR473124829RU';

if (Delivery::validate($track, 'ruspost') && Delivery::validateS10($track)) {
    // Номер соответствует формату службы и контрольной цифре S10.
}
```

### Расширенное определение перевозчика

```php
$result = Delivery::detect('RR473124829RU');

$result->format;        // TrackingFormat::S10
$result->checksumValid; // true
$result->toArray();
```

Ответ (JSON-сериализация DTO):

```json
{
    "tracking_number": "RR473124829RU",
    "format": "s10",
    "checksum_valid": true,
    "carriers": [
        {
            "code": "ruspost",
            "name": "Почта России",
            "match_type": "postal_format"
        }
    ]
}
```

`detect()` возвращает readonly DTO `Webjob\Data\DetectionResult`. Свойство `carriers` содержит список readonly DTO `CarrierMatch` (включая `Carrier` с метаданными). Формат — enum `TrackingFormat`: `invalid`, `s10`, `numeric`, `alphanumeric`. Для не-S10 номеров контрольная цифра не проверяется (`checksum_valid = null`); для некорректного ввода формат `invalid` и список пуст.

Тип соответствия — enum `MatchType`:

| Значение | Приоритет | Описание |
| --- | --- | --- |
| `carrier_pattern` | 3 | Совпадение с заданным форматом перевозчика |
| `postal_format` | 2 | Совпадение с почтовым правилом и кодом территории S10 |
| `numeric_length` | 1 | Общий цифровой формат, определяемый только длиной |

Приоритет является эвристикой специфичности правила, а не процентом вероятности или подтверждением принадлежности посылки. При равном приоритете сохраняется порядок исходного справочника. Неверная цифра S10 не исключает кандидатов, но явно отражается в результате. Старый `getService()` сохраняет прежний порядок без ранжирования.

### Расширенный справочник

```php
use Webjob\Enums\CarrierType;

$carrier = Delivery::getCarrierDetails('ruspost');
$carrier?->toArray();

Delivery::getCarrierDetailsList(); // list<Carrier>
Delivery::getByCountry('RU');     // list<Carrier>
Delivery::getByType(CarrierType::POSTAL);
Delivery::getByType('postal');

Delivery::getTrackingUrl('ruspost', 'RR473124829RU');
// https://www.pochta.ru/tracking#RR473124829RU
```

DTO `Carrier` содержит поля `code`, `name`, `autodetect`, `country`, `type`, `website`, `trackingUrl`, `aliases`, `active`. Метод `toArray()` сериализует `type` в строку, а `trackingUrl` — в ключ `tracking_url`.

- `country` — связанная со службой страна или территория, не страна назначения и не обязательно юридическое место регистрации.
- `type` — enum `CarrierType`: `postal`, `courier`, `logistics`, `marketplace`, `freight`, `unknown`.
- Неустановленные сайт, ссылка или статус оставлены `null`, альтернативные названия — пустой массив. `active = true` означает подтверждённую работу службы по открытым официальным сведениям, `false` — историческую службу, не принимающую новые отправления под прежним брендом, `null` — отсутствие подтверждённых сведений. Статус не исключает перевозчика из распознавания старых номеров. Алиасы являются метаданными, а не дополнительными кодами для поиска.
- `getTrackingUrl()` возвращает ссылку с URL-кодированным трек-номером, если в шаблоне есть `{tracking_number}`, либо проверенную общую страницу отслеживания для ручного ввода. При неизвестной ссылке или недопустимом номере возвращает `null`. Принадлежность номера перевозчику не подтверждается.
- Существующие 90 записей, их имена, порядок и 98 правил сохранены. Новые записи добавлены в конец; новые форматы могут дать совпадения там, где раньше список был пуст. Сведения проверены выборочно, не для всех старых операторов.

Старые методы `getCarrier()` и `getCarriers()` по-прежнему возвращают массивы с ключами `code`, `name`, `autodetect`.

Исходные ссылки для начального заполнения: [СДЭК](https://www.cdek.ru/ru/tracking/), [Почта России](https://info.pochta.ru/support/popular-questions/tracking/products-location), [публикация Почты о ссылках](https://t.me/s/russianpochta?before=22), [DHL](https://www.dhl.com/de-de/home/tracking.html), [пример интеграции FedEx](https://support.nrgsoft.com/article/142-how-can-i-display-fedex-tracking-data-in-filemaker). Шаблоны не проверялись отправкой реальных трек-номеров.

### Актуализация перевозчиков в 4.0.0

- Добавлена 21 служба. Проверенные форматы: UPS (18 символов с префиксом `1Z`), Evri (16 цифр), InPost (24 цифры), Thailand Post (S10-подобные форматы с префиксом E/R и суффиксом TH).
- Форматы Evri и InPost определяются только по длине и получают `numeric_length`, а не подтверждённую принадлежность. Например, другие службы также используют 16-значные номера.
- Для остальных новых служб доступны метаданные, а также официальные страницы отслеживания, где они подтверждены. Регулярные выражения, основанные на пересекающихся или неподтверждённых форматах, не добавлялись. В частности, 14-значный формат DPD пересекается с Почтой России; международный DPD (`dpd`) и DPD в России (`rusdpd`) имеют отдельные записи.
- Boxberry сохраняется для исторических номеров с `active: false`: новые отправления через прежние пункты Boxberry больше не принимаются после объединения с Яндекс Доставкой. Ссылка ведёт на официальную страницу перехода, а не на трекер старых отправлений.
- Evri содержит историческое название Hermes UK в `aliases`; для DHL Global Mail добавлено связанное современное название DHL eCommerce. Старые `code` и `name` не переименованы.
- У международных служб региональные ссылки могут требовать выбор страны, почтовый индекс, вход в аккаунт или иной дополнительный параметр. Для Ozon Доставки публичный трекер не указан.

Примеры (синтетические номера):

```php
Delivery::getService('1Z123ABC4567890123'); // ['ups']
Delivery::getService('RR473124829TH');    // ['thailandpost']
Delivery::getCarrierDetails('evri')?->aliases; // ['Hermes UK', 'Hermes Parcelnet']
Delivery::getCarrierDetails('boxberry')?->active; // false
Delivery::getTrackingUrl('5post', '1234567890'); // https://fivepost.ru/tracking/
```

Источники новых правил: [UPS](https://www.ups.com/us/en/support/tracking-support), [Evri](https://www.evri.com/faqs/receiving-a-parcel/how-do-i-track-my-parcel), [InPost](https://inpost.pl/en/find-parcel), [Thailand Post](https://track.thailandpost.co.th/?lang=en).
Источники статуса и названий: [переход Boxberry](https://dostavka.yandex.ru/boxberry/), [история Evri](https://www.evri.com/about-us/), [DHL eCommerce](https://ecommerceportal.dhl.com/track/pages/customer/trackItNowPublic.xhtml?locale=en), [формат DPD](https://www.dpd.com/de/en/support/recipients/parcel-tracking/).
Официальные страницы для остальных обновлённых записей хранятся в `src/Delivery/Resources/Carriers/`; действительность конкретных отправлений не проверялась.

## Дополнительные возможности 4.0.0

### Локализация RU и EN

```php
Delivery::getInfo('ruspost');       // Почта России (исходное название)
Delivery::getInfo('ruspost', 'en'); // Russian Post
Delivery::getInfo('cdek', 'ru');    // СДЭК
Delivery::getInfo('cdek', 'en');    // CDEK
Delivery::getInfo('ruspost', 'en-US'); // Russian Post
```

Переводы доступны для всех 111 встроенных записей; оригинальные написания международных брендов сохранены там, где перевод не нужен. Регистр и региональный суффикс локали (например, en_US) не имеют значения. Неизвестная локаль и пользовательский перевозчик без перевода возвращают исходное название. Без аргумента локали, в `Carrier::name`, а также в результатах прежних методов сохраняются исходные имена.

### Расширенная проверка S10

```php
$details = Delivery::parseS10Details('RR473124829RU');
$details?->serviceType;       // PostalServiceType::REGISTERED_MAIL
$details?->countryCodeValid;  // true
$details?->requiresAgreement; // false
$details?->toArray();

Delivery::validateS10Strict('RR473124829RU'); // true
Delivery::validateS10Strict('ZZ473124829ZZ'); // false
Delivery::validateS10('ZZ473124829ZZ');       // true: прежняя проверка цифры
```

Новый readonly DTO `S10Details` содержит все исходные поля, а также `country_code_valid`, `service_type`, `requires_agreement` и `strict_valid`. Код страны проверяется по списку из 249 назначенных кодов ISO 3166-1 alpha-2, включающему территории. Это не список членов UPU или фактических эмитентов. Категории индикаторов соответствуют таблице 5.6 стандарта [UPU S10-12](https://www.upu.int/UPU/media/upu/files/postalSolutions/programmesAndServices/standards/S10-12.pdf) (редакция 2018): EMS, отслеживаемые, зарегистрированные и страховые письма, M-мешки, международный ответ, товары без клиентского отслеживания, посылки, ECOMPRO, ограниченные и неизвестные категории. Статический список стран основан на данных ISO 3166-1 из пакета iso-codes, только неохраняемые двухбуквенные коды.

Строгая проверка учитывает структуру, контрольную цифру, назначенный код страны и таблицу индикаторов. Внутренние и ограниченные диапазоны исключаются по умолчанию; для осознанной проверки используйте `allowRestricted: true`. Для индикаторов, требующих соглашения (например, EX, LZ, RZ, HZ), выставляется `requires_agreement`; наличие соглашения не проверяется. Статическая проверка не доказывает факт выдачи идентификатора или существование посылки.

`parseS10()`, `validateS10()` и формат прежнего JSON не изменены. Дополнительные сведения доступны в `detect($track)->s10` и `detect($track)->toDetailedArray()` (ключ `s10`, равный null для остальных форматов).

### Поиск, фильтрация и экспорт

```php
Delivery::search('Hermes');    // list<Carrier>, Evri
Delivery::search('сдэк');      // list<Carrier>, СДЭК
Delivery::search('DHL');      // все совпадающие записи
Delivery::getActiveCarriers();
Delivery::getInactiveCarriers();
Delivery::getAutoDetectableCarriers();
Delivery::getManualCarriers();

$records = Delivery::filterCarriers(
    country: 'RU',
    type: CarrierType::COURIER,
    active: true,
);

// Такой же фильтр с прежней формой результата (массивы):
$legacy = Delivery::getCarriers(country: 'RU', type: 'courier', active: true);

$json = Delivery::exportJson('en');
```

Поиск по части кода, исходного/локализованного названия или алиаса не зависит от регистра (включая кириллицу) и возвращает DTO в порядке справочника без дубликатов. Пустая строка и некорректный запрос возвращают пустой список. `getCarrier()` и `exists()` по-прежнему работают только по точному коду.

В фильтрах `null` означает отсутствие соответствующего ограничения. `active: true` и `active: false` не включают записи с неизвестным статусом. `autodetect` фильтрует наличие правил. JSON содержит расширенное описание (без регулярных выражений), в том числе пользовательские записи, если они зарегистрированы; без локали используются исходные названия.

### Лучшее и массовое определение

```php
$match = Delivery::detectBest('1Z123ABC4567890123');
$match?->carrier->code; // ups

Delivery::detectBest('RV123456785HK');   // null: несколько кандидатов
Delivery::detectBest('1234567890123456'); // null: только цифры
Delivery::detectBest('RR473124828RU');   // null: неверная контрольная цифра

$results = Delivery::detectBatch([
    'RR473124829RU',
    '1Z123ABC4567890123',
    '',
]);
```

`detectBest()` возвращает единственного кандидата только при отсутствии неоднозначности, если номер не чисто цифровой, совпадение не основано только на длине, перевозчик не помечен как неактивный, а для S10 соблюдена строгая проверка. Даже единственное совпадение по формату не гарантирует принадлежность посылки. Это консервативный выбор; для полного списка по-прежнему используйте `detect()` или `getService()`.

`detectBatch()` принимает любой iterable и возвращает список результатов в исходном порядке (по одному на элемент, включая дубликаты и некорректные номера; ключи входного iterable не сохраняются). Сетевых запросов нет. Для очень больших импортов используйте ленивый `detectStream()` (см. ниже).

### Пользовательские перевозчики

```php
Delivery::registerCarrier(
    code: 'custom',
    name: 'Custom Express',
    patterns: ['/^(CUSTOM)[0-9]{10}$/'],
    country: 'RU',
    type: CarrierType::COURIER,
    aliases: ['Example Courier'],
    active: true,
);

Delivery::getService('CUSTOM0123456789'); // ['custom']
Delivery::unregisterCarrier('custom');
Delivery::resetCustomCarriers(); // удаляет только пользовательские записи
```

Регистрация необязательна, действует в памяти текущего PHP-процесса и не меняет встроенные файлы. Пользовательские записи добавляются после встроенных; их коды должны быть уникальными, строчными ASCII, не состоять только из цифр. Ошибочные данные или попытка перезаписи существующей службы вызывают `InvalidArgumentException`. Пустой список правил означает ручную службу. `unregisterCarrier()` не может удалить встроенный код, `resetCustomCarriers()` очищает только пользовательские записи.

Регистрируйте регулярные выражения только из доверенной конфигурации приложения, не из пользовательского HTTP-ввода. В долгоживущих процессах (Octane, очереди) регистрируйте их один раз при загрузке приложения; для временной регистрации используйте очистку в finally, не разделяйте изменяемый справочник между арендаторами.

### Структура данных и совместимость

Справочник разделён на PHP-файлы по регионам внутри `src/Delivery/Resources/Carriers/`. Отдельный `order.php` задаёт прежний глобальный порядок, независимо от региона. Все 111 встроенных записей, 102 правила, метаданные и порядок сохранены без изменения. При ручном подключении достаточно скопировать всю папку `src/`, включая Resources. Внешние зависимости не добавлены.

Для обычных вызовов старых методов поведение сохранено. У `getInfo()` и `getCarriers()` появились необязательные параметры; если проект переопределяет эти статические методы в наследнике Delivery, обновите сигнатуры наследника. `DetectionResult::toArray()` и JSON сохраняют прежний формат; подробный формат выбирается отдельно.

## Возможности 4.1.0

### Контрольные цифры

```php
Delivery::validateChecksum('1Z963V54DK46309411', 'ups'); // true
Delivery::validateChecksum('1Z963V54DK46309412', 'ups'); // false
Delivery::validateChecksum('1234567890123456789012', 'fedex'); // null

$checksum = Delivery::inspectChecksum('986578788855', 'fedex');
$checksum?->jsonSerialize();
// ['scheme' => 'fedex_express_12', 'actual' => 5, 'expected' => 5, 'valid' => true]
```

| Схема | Поддерживаемый формат |
|---|---|
| `upu_s10` | 13 символов S10; код `s10` или почтовый перевозчик соответствующей страны |
| `ups_1z` | 18 символов, префикс 1Z, последняя цифра |
| `usps_impb_pic` | 22 или 26 цифр, префикс 92/93 (PIC без маршрутизационного штрихкода) |
| `fedex_express_12` | 12 цифр, алгоритм Express |

`true` означает совпадение контрольной цифры, `false` — несовпадение, `null` — схема неприменима, формат не поддержан или ввод некорректен. Проверка не гарантирует, что посылка существует или принадлежит указанному перевозчику. Для строгой проверки S10 используйте также `validateS10Strict()`. Другие форматы FedEx, USPS и UPS не проверяются по неподтверждённым алгоритмам.

Ориентиры реализации: справочные материалы [UPS](https://www.ups.com/us/en/support/tracking-support), [USPS Publication 199](https://postalpro.usps.com/pub199), [FedEx tracking](https://www.fedex.com/en-us/tracking.html); алгоритм FedEx Express также описан в открытых технических примерах, не является результатом обращения к API перевозчика.

### Расширенный режим и страна

```php
$result = Delivery::detect('9212391234567812345670', enhanced: true);
print_r($result->toDetailedArray());

$canada = Delivery::detect('1234567890123456', country: 'CA');
Delivery::validateAdvanced('986578788855', 'fedex'); // true
Delivery::detectBest('1Z963V54DK46309412', enhanced: true); // null
```

Без параметров `country` и `enhanced` поведение прежних методов сохранено. Передача страны автоматически активирует расширенный режим. Страна — ISO 3166-1 alpha-2, связанная с записью перевозчика (не страна назначения); международные или неизвестные записи без страны исключаются. Неверный код даёт пустой список.

Дополнительные форматы: UPS T + 10 цифр, USPS 92/93 + 20/24 цифры, FedEx Express 12 цифр, Canada Post 16 цифр, DPD 14 цифр, исправление буквального диапазона в старой регулярке Hongkong Post (интерпретация B-IK-Z как класса символов; не подтверждение полного официального диапазона).

В расширенном режиме совпадения ранжируются по типу, результату контрольной цифры и статусу перевозчика. Некорректная контрольная цифра понижает оценку, но не удаляет кандидата; score — технический приоритет, не вероятность. `detectBest()` по-прежнему не выбирает неоднозначные и чисто цифровые номера, а также отклоняет известную неверную контрольную цифру и некорректный UPS 1Z. `validateAdvanced()` проверяет только формат; для контрольной цифры вызывайте `validateChecksum()`.

`toArray()` и JSON-сериализация сохраняют прежнюю структуру. В расширенном `toDetailedArray()` у каждого совпадения есть `checksum` и `score`; верхнеуровневый `checksum_valid` по-прежнему относится только к S10.

### Производительность и массовая обработка

```php
foreach (Delivery::detectStream($tracks, enhanced: true) as $result) {
    // Обработать результат и перейти к следующему.
}

$results = Delivery::detectBatch($tracks, country: 'RU');
```

`detectStream()` возвращает Generator, не требует заранее загружать весь iterable и сохраняет порядок и дубликаты. `detectBatch()` по-прежнему возвращает массив. Реестр и неизменяемые объекты перевозчиков кэшируются в процессе; индекс по длине и первому символу сокращает число запусков PCRE. Неиндексируемые и пользовательские регулярные выражения проверяются обычным способом. Регистрация, удаление и сброс пользовательских правил автоматически сбрасывают кэш и индекс.

Защита ввода: до 16 384 байт до нормализации и 1024 ASCII-символов после неё. Более длинные строки считаются невалидными. Не регистрируйте недоверенные регулярные выражения. Если вы наследуете Delivery и переопределяете `detect()`, `detectBest()` или `detectBatch()`, обновите сигнатуры с новыми необязательными параметрами.

Запуск измерений (полный перебор против индекса, поток против массива):

```bash
composer benchmark -- 10000
# или без Composer:
php benchmarks/detect.php 10000
```

Benchmark сначала проверяет совпадение результатов. Скорость зависит от PHP, конфигурации PCRE и набора номеров; фиксированное ускорение не гарантируется.

### Настройки и причины совпадений

```php
use Webjob\Delivery;
use Webjob\Delivery\Data\DetectionOptions;

$result = Delivery::detectWithOptions(
    '9212391234567812345670',
    new DetectionOptions(
        country: 'US',
        enhanced: true,
        activeOnly: true,
        requireValidChecksum: true,
    ),
);
print_r($result->toDetailedArray());
```

`activeOnly` оставляет только записи с `active === true`, включая исключение неизвестного статуса. `requireValidChecksum` включает расширенный режим и оставляет только подтверждённую контрольную цифру; неподдерживаемые схемы исключаются. Неверный ISO-код в `DetectionOptions` вызывает InvalidArgumentException (старый detect возвращает пустые совпадения). Причины — фактические признаки: совпадение регулярного выражения, известная длина или первый символ, страна, почтовый формат и результат контрольной цифры. Они доступны в свойстве `reasons` и расширенной сериализации, не изменяя прежний JSON.

### Временный реестр

```php
Delivery::withCustomCarriers(static function () {
    Delivery::registerCarrier('local', 'Local Courier', ['/LOCAL[0-9]+/']);
    return Delivery::getService('LOCAL123');
});
```

Снимок реестра восстанавливается после возврата или исключения. По умолчанию область начинается без прежних пользовательских записей; `inherit: true` сохраняет их на время выполнения. Используйте синхронные callbacks без yield, Fiber и интерливинга запросов. Это не изоляция параллельных корутин: для Octane с конкурентными запросами регистрируйте общие правила один раз при старте и не меняйте реестр в запросах.

Канонический namespace внутренних классов теперь `Webjob\Delivery\…`; старые имена доступны через алиасы при отсутствии конфликта с другим пакетом. См. [UPGRADE.md](UPGRADE.md), включая ограничения отражения и сериализации PHP-объектов. Пользовательские регулярные выражения остаются доверенным кодом, с уменьшенными лимитами PCRE при доступности ini_set. Код `s10` в API контрольной цифры обозначает именно схему UPU, даже если ранее приложение зарегистрировало одноимённого перевозчика.

## Методы

| Метод | Возвращаемый тип | Описание |
| --- | --- | --- |
| `getService($track = '')` | `array` | Коды всех служб, подходящих по формату номера |
| `getInfo($code = '', $locale = null)` | `string` | Исходное или локализованное название |
| `normalize($track = '')` | `string` | Нормализованный номер или пустая строка |
| `exists($code = '')` | `bool` | Существует ли служба |
| `getCarrier($code = '')` | `?array` | Данные службы или `null` |
| `getCarriers($country = null, $type = null, $active = null, $autodetect = null)` | `array` | Список служб в прежнем формате, с необязательными фильтрами |
| `count()` | `int` | Количество служб |
| `supportsAutoDetection($code = '')` | `bool` | Есть ли правила автоматического определения |
| `validate($track = '', $code = '')` | `bool` | Соответствует ли номер формату указанной службы |
| `isS10Format($track = '')` | `bool` | Соответствует ли номер структуре S10 |
| `calculateS10CheckDigit($serialNumber = '')` | `?int` | Контрольная цифра или `null` |
| `parseS10($track = '')` | `?array` | Разбор структуры и результат проверки цифры |
| `validateS10($track = '')` | `bool` | Проверка структуры и контрольной цифры S10 |
| `detect($track = '', $country = null, bool $enhanced = false)` | `DetectionResult` | Расширенный результат определения |
| `getCarrierDetails($code = '')` | `?Carrier` | DTO службы с метаданными |
| `getCarrierDetailsList()` | `list<Carrier>` | Расширенный справочник |
| `getByCountry($country = '')` | `list<Carrier>` | Фильтр по стране или территории |
| `getByType($type = '')` | `list<Carrier>` | Фильтр по типу службы |
| `getTrackingUrl($code = '', $track = '')` | `?string` | Ссылка на отслеживание |

Определение перевозчика происходит локально по формату номера. Оно не подтверждает существование отправления и не запрашивает статус доставки. Контрольная цифра S10 проверяется отдельно через `validateS10()`.

| Дополнительный метод | Возвращаемый тип |
| --- | --- |
| `parseS10Details($track)` | `?S10Details` |
| `validateS10Strict($track, $allowRestricted = false)` | `bool` |
| `detectWithOptions($track, $options)` | `DetectionResult` |
| `withCustomCarriers($callback, $inherit = false)` | Результат callback |
| `detectBest($track, $country = null, bool $enhanced = false)` | `?CarrierMatch` |
| `detectBatch(iterable $tracks, $country = null, bool $enhanced = false)` | `list<DetectionResult>` |
| `detectStream(iterable $tracks, $country = null, bool $enhanced = false)` | `Generator<int, DetectionResult>` |
| `inspectChecksum($track, $code)` | `?ChecksumResult` |
| `validateChecksum($track, $code)` | `?bool` |
| `validateAdvanced($track, $code)` | `bool` |
| `search($query)` | `list<Carrier>` |
| `filterCarriers($country, $type, $active, $autodetect)` | `list<Carrier>` |
| `getActiveCarriers()`, `getInactiveCarriers()` | `list<Carrier>` |
| `getAutoDetectableCarriers()`, `getManualCarriers()` | `list<Carrier>` |
| `exportJson($locale = null)` | `string` |
| `registerCarrier($code, $name, $patterns, $country, $type, $aliases, $active)` | `void` |
| `unregisterCarrier($code)` | `bool` |
| `resetCustomCarriers()` | `void` |

## Список служб доставки

1. 4PX Express (`4px`)
2. Aliexpress Standard Shipping (`cainiao`)
3. Amazon Logistics (`amazon`)
4. BEL (`8256ru`)
5. Boxberry (`boxberry`) — историческая служба
6. China EMS ePacket (`chinaems`)
7. Correo Argentino (`correoargentino`)
8. DHL Express (`dhl`)
9. DHL Global Mail (`dhlglobalmail`)
10. DPD в России (`rusdpd`)
11. FedEx (`fedex`)
12. IML (`iml`)
13. J-NET (`jnet`)
14. Joom Logistics (`joom`)
15. MailAmericas (`mailamericas`)
16. Meest Express (`meestexpress`)
17. Pony Express (`pony`)
18. Postnord Denmark (`postnorddk`)
19. Qwintry Logistics (`qwintry`)
20. SunYou (`sypost`)
21. YANWEN international express (`yanwen`)
22. Yun Express (`yuntrack`)
23. Деловые линии (`dellin`) — только по коду
24. Европочта (`evropochta`)
25. СДЭК (`cdek`)
26. КСЭ (`cse`) — только по коду
27. Почта Австралии (`australiapost`)
28. Почта Австрии (`austrianpost`)
29. Почта Азербайджана (`azerpost`)
30. Почта Албании (`albanianpost`)
31. Почта Армении (`haypost`)
32. Почта Беларуси (`belpost`)
33. Почта Бельгии (`bpost`)
34. Почта Болгарии (`bgpost`)
35. Почта Боснии и Герцеговины (`postaba`)
36. Почта Бразилии (`brazilcorreios`)
37. Почта Великобритании (`royalmail`)
38. Почта Венгрии (`magyarposta`)
39. Почта Вьетнама (`vnpost`)
40. Почта Германии (`deutschepost`)
41. Почта Гонконга (`hkpost`)
42. Почта Греции (`eltacourier`)
43. Почта Грузии (`georgianpost`)
44. Почта Израиля (`israelpost`)
45. Почта Индонезии (`indonesiaint`)
46. Почта Ирландии (`anpost`)
47. Почта Исландии (`islandicpost`)
48. Почта Испании (`correoses`)
49. Почта Италии (`posteitaliane`)
50. Почта Казахстана (`kazpochta`)
51. Почта Канады (`canadapost`)
52. Почта Кипра (`cypruspost`)
53. Почта Киргизстана (`kyrgyzpost`)
54. Почта Китая (`chinapost`)
55. Почта Колумбии (`colombiapost`)
56. Почта Латвии (`latvijaspasts`)
57. Почта Ливана (`libanpost`)
58. Почта Литвы (`lietuvospastas`)
59. Почта Люксембурга (`luxembourgpost`)
60. Почта Мадагаскара (`madagascarpost`)
61. Почта Малайзии (`malaysiapost`)
62. Почта Мальты (`maltapost`)
63. Почта Марокко (`postemaroc`)
64. Почта Мексики (`correosmx`)
65. Почта Молдавии (`postamd`)
66. Почта Монголии (`mongolpost`)
67. Почта Нидерландов (`postnl`)
68. Почта Новой Зеландии (`nzpost`)
69. Почта Норвегии (`norwaypost`)
70. Почта ОАЭ (`emiratespost`)
71. Почта Омана (`omanpost`)
72. Почта Пакистана (`pakpost`)
73. Почта Польши (`pocztapolska`)
74. Почта Португалии (`ctt`)
75. Почта России (`ruspost`)
76. Почта Румынии (`postaromana`)
77. Почта Сингапура (`singaporepost`)
78. Почта Словакии (`slovenskaposta`)
79. Почта Словении (`postaslovenije`)
80. Почта США (`usps`)
81. Почта Таджикистана (`tajikpost`)
82. Почта Турции (`pttposta`)
83. Почта Украины (`ukrposhta`)
84. Почта Финляндии (`posti`)
85. Почта Чехии (`ceskaposta`)
86. Почта Швеции (`swedenposten`)
87. Почта Эстонии (`omniva`)
88. Почта Южной Кореи (`koreapost`)
89. Почта Японии (`japanpost`)
90. СберЛогистика (`sber`)
91. UPS (`ups`)
92. Evri (`evri`)
93. InPost (`inpost`)
94. DPD (`dpd`) — только по коду
95. GLS (`gls`) — только по коду
96. OnTrac (`ontrac`) — только по коду
97. UniUni (`uniuni`) — только по коду
98. Purolator (`purolator`) — только по коду
99. J&T Express (`jtexpress`) — только по коду
100. SPX Express Thailand (`spxth`) — только по коду
101. Flash Express Thailand (`flashexpressth`) — только по коду
102. SF Express (`sfexpress`) — только по коду
103. Ninja Van (`ninjavan`) — только по коду
104. Яндекс Доставка (`yandexdelivery`) — только по коду
105. 5Post (`5post`) — только по коду
106. Ozon Доставка (`ozondelivery`) — только по коду
107. Почта Таиланда (`thailandpost`)
108. Почта Филиппин (`phlpost`) — только по коду
109. Почта Саудовской Аравии (`spl`) — только по коду
110. Почта Швейцарии (`swisspost`) — только по коду
111. Почта Франции (`laposte`) — только по коду

## Тестирование

Для разработки установите зависимости и запустите PHPUnit:

```bash
composer install
composer test
```

Тесты проверяют нормализацию, публичный API, некорректные данные, множественные совпадения и регрессию на 96 уникальных синтетических примерах исходных форматов (включая отклоняемый исторический пример hkpost с дефисами), а также новые правила UPS, Evri, InPost и Thailand Post, актуализированные метаданные, контрольную цифру S10, расширенное определение, ранжирование, DTO, локализацию, строгую S10-валидацию, поиск, фильтры, JSON-экспорт, массовое определение и регистрацию пользовательских служб. PHPUnit устанавливается только как зависимость для разработки; при использовании пакета в другом проекте он не требуется.

## Проверки качества кода

Установите зависимости разработки:

```bash
composer update
```

| Команда | Назначение |
| --- | --- |
| `composer test` | PHPUnit |
| `composer analyse` | PHPStan, уровень 6 |
| `composer lint` | Проверка стиля PSR-12 без изменения файлов |
| `composer format` | Автоматическое исправление стиля |
| `composer check` | Все три проверки: тесты, анализ и стиль |

PHPStan анализирует исходный код в `src/` для минимальной версии PHP 8.2. PHP-CS-Fixer проверяет `src/` и `tests/` с набором правил PSR-12, без рискованных преобразований. Инструменты установлены в `require-dev` и не требуются пользователям библиотеки.

GitHub Actions автоматически запускает проверки при push, pull request и вручную на PHP 8.2, 8.3, 8.4 и 8.5. В каждом задании проверяется Composer-конфигурация, устанавливаются совместимые зависимости и запускаются PHPUnit, PHPStan и PHP-CS-Fixer.

Конфигурация CI находится в `.github/workflows/ci.yml`. Кэш и локальные переопределения конфигурации исключены из Git.

## Лицензия

Проект распространяется под лицензией [Apache License 2.0](LICENSE) (Apache-2.0).

## История изменений

Подробная история версий находится в файле [CHANGELOG.md](CHANGELOG.md).
