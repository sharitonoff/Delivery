# Delivery

**Версия: 3.0.0**

PHP-класс для определения возможных служб доставки по формату трек-номера.
Не требует внешних зависимостей.

Справочник содержит **90 служб доставки**, из которых **88** поддерживают автоматическое определение по **98** регулярным выражениям. Две службы доступны только по коду.

## Требования

- PHP 7.1 или новее (рекомендуется актуальная поддерживаемая версия PHP).
- Расширение PCRE.
- Composer — для установки пакета и автоматической загрузки классов (необязательно при ручном подключении).

## Структура проекта

```text
Delivery/
├── src/
│   └── Delivery.php
├── composer.json
└── README.md
```

## Установка

### Через Composer

После добавления `composer.json` в GitHub-репозиторий пакет можно установить напрямую из него, без публикации в Packagist:

```bash
composer config repositories.delivery vcs https://github.com/sharitonoff/Delivery.git
composer require webjob/delivery:dev-main
```

Для установки стабильной версии вместо ветки `dev-main` используйте ограничение версии после создания соответствующего Git-тега, содержащего `composer.json`:

```bash
composer require "webjob/delivery:^3.0"
```

Подключение в обычном PHP-проекте:

```php
use Webjob\Delivery;

require_once __DIR__ . '/vendor/autoload.php';

$services = Delivery::getService('RR123456785RU');
```

В проектах с уже настроенной автозагрузкой Composer (например, Laravel) достаточно импортировать класс `Webjob\Delivery`.

### Ручное подключение (без Composer)

Скачайте репозиторий или поместите файл `src/Delivery.php` в свой проект.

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

## Методы

| Метод | Возвращаемый тип | Описание |
| --- | --- | --- |
| `getService($track = '')` | `array` | Коды всех служб, подходящих по формату номера |
| `getInfo($code = '')` | `string` | Название службы или пустая строка |
| `normalize($track = '')` | `string` | Нормализованный номер или пустая строка |

Определение происходит локально, по формату номера. Оно не подтверждает существование отправления, не проверяет контрольную цифру и не запрашивает статус доставки у перевозчика.

## Список служб доставки

1. 4PX Express (`4px`)
2. Aliexpress Standard Shipping (`cainiao`)
3. Amazon Logistics (`amazon`)
4. BEL (`8256ru`)
5. Boxberry (`boxberry`)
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

## История изменений

### 3.0.0

- Пакет зарегистрирован под именем `webjob/delivery` в конфигурации Composer.
- Пространство имён изменено с `Haritonof` на `Webjob` (несовместимое изменение).
- Класс перенесён в `src/Delivery.php`.
- Добавлена поддержка Composer и автозагрузка PSR-4.

### 2.2.0

- Добавлена нормализация и проверка входных трек-номеров.
- Добавлен публичный метод `normalize()`.
- Сохранены ведущие нули строковых номеров.
- Нормализация автоматически применяется в `getService()`.
- Сохранены все 90 служб и 98 исходных правил.

### 2.1.0

- Названия и правила определения объединены в единый справочник.
- Удалены однотипные условия.
- Сохранены существующие методы, коды и порядок совпадений.
