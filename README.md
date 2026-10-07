# Tile.Expert — тестовое задание (Symfony 7.4)

REST/SOAP-сервис: цена товара с tile.expert, статистика заказов, создание и получение заказа,
полнотекстовый поиск заказов через Manticore. Плюс разбор таблиц БД и улучшенный дамп.

**Стек:** PHP 8.4 · Symfony 7.4 LTS · Doctrine ORM 3 / Migrations · MySQL 8.4 · Manticore Search ·
FrankenPHP (Caddy + PHP в одном контейнере) · NelmioApiDoc (OpenAPI / Swagger) · PHPUnit · PHPStan.

## Запуск

Нужны Docker с Compose v2 и (необязательно) `make`.

```bash
make up            # то же самое: docker compose up -d --build --wait
```

При старте контейнер приложения сам выполняет (`docker/php/entrypoint.sh`):

1. миграции БД;
2. создание таблицы в Manticore и индексацию существующих заказов;
3. если таблица `orders` пустая — генерацию 1000 демо-заказов за 3 года
   (в исходном дампе только схема; отключается `APP_SEED_DEMO=0`).

| Что | Где |
|---|---|
| API | http://localhost:8096 |
| Swagger UI | http://localhost:8096/api/doc |
| OpenAPI JSON | http://localhost:8096/api/doc.json |
| WSDL | http://localhost:8096/soap/orders |
| MySQL | `localhost:33062` (app / app) |
| Manticore (SQL-протокол) | `localhost:19308` |

### Порты и настройки

Порты и доступы — переменные окружения, значения по умолчанию в [`.env`](.env)
(Docker Compose читает его автоматически):

| Переменная | По умолчанию | |
|---|---|---|
| `APP_PORT` | `8096` | HTTP-порт приложения на хосте |
| `DB_PORT` | `33062` | порт MySQL на хосте |
| `MANTICORE_PORT` | `19308` | SQL-порт Manticore на хосте |
| `APP_SEED_DEMO` | `1` | генерировать демо-заказы при пустой БД |

```bash
APP_PORT=9000 DB_PORT=3307 make up
```

### Make-команды

`make` без аргументов выводит список. Основные:

```
make up / down / reset   запуск, остановка, остановка с удалением данных
make test                тесты (создаёт тестовую БД app_test)
make phpstan             статический анализ
make seed COUNT=5000     ещё демо-заказы
make reindex             пересоздать индекс Manticore
make dump-schema         снять дамп схемы в db/dump.improved.sql
make logs / sh           логи приложения / shell в контейнере
```

## Эндпоинты

Подробные схемы запросов и ответов — в Swagger UI (`/api/doc`). Ошибки REST отдаются в формате
`application/problem+json` (RFC 7807), ошибки валидации — со списком `violations`.

| № | Метод и путь | Что делает |
|---|---|---|
| 1 | `GET /api/price?factory=&collection=&article=` | цена товара в евро со страницы tile.expert |
| 2 | `GET /api/orders/stats?group_by=day\|month\|year&page=&per_page=` | количество заказов по периодам, с пагинацией |
| 3 | `POST /soap/orders` (операция `createOrder`); WSDL — `GET /soap/orders` | создание заказа через SOAP |
| 3′ | `POST /api/orders` (JSON) | REST-аналог создания заказа (то же ядро и та же валидация) |
| 4 | `GET /api/orders/{id}` | один заказ с позициями |
| 5 | `GET /api/orders/search?q=&status=&page=&per_page=` | полнотекстовый поиск заказов (Manticore) |
| — | `GET /api/health` | проверка, что приложение живо |

### 1. Цена товара

```bash
curl 'http://localhost:8096/api/price?factory=marca-corona&collection=arteseta&article=k263-arteseta-camoscio-s000628660'
```
```json
{"price": 59.99, "factory": "marca-corona", "collection": "arteseta", "article": "k263-arteseta-camoscio-s000628660"}
```

Страница: `https://tile.expert/it/tile/{factory}/{collection}/a/{article}`. Цена — за единицу измерения
товара (м² для плитки, штука для бордюров) без скидки за объём. Коды ответа: `400` — неверные параметры,
`404` — товара нет на сайте, `502` — сайт недоступен или цена не найдена. Результат кешируется на час.

Откуда берётся цена. На странице есть JSON-хранилище React-приложения
(`script[data-js-react-on-rails-store="appStore"]`), в нём **все** артикулы коллекции; нужный ищется по полю
`url`, равному slug артикула, цена — `priceEuroIt` / первая ступень `discountsAmount`. Брать «первую цену на
странице» нельзя: на странице `k271-…` первой идёт цена соседнего артикула. Запасной источник —
отрендеренный сервером `.js-price-tag[data-price-raw]`. Цена из `ld+json` (`offers.price`) — за коробку и не подходит.

### 2. Статистика заказов

```bash
curl 'http://localhost:8096/api/orders/stats?group_by=month&page=1&per_page=3'
```
```json
{
  "group_by": "month", "page": 1, "per_page": 3, "total_items": 37, "total_pages": 13,
  "items": [
    {"period": "2026-10", "count": 4},
    {"period": "2026-09", "count": 18},
    {"period": "2026-08", "count": 29}
  ]
}
```

`group_by`: `day` (`2026-10-05`), `month` (`2026-10`, по умолчанию), `year` (`2026`); новые периоды первыми.
`per_page` — от 1 до 100 (по умолчанию 20). Формат периода (ISO) сортируется как строка в том же порядке,
что и по времени.

### 3. Создание заказа (SOAP)

WSDL: `GET /soap/orders`. Стиль document/literal; имена полей совпадают с колонками БД и JSON REST API.

```bash
curl -X POST http://localhost:8096/soap/orders -H 'Content-Type: text/xml' --data-binary @tests/Fixtures/soap-create-order.xml
```
```xml
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:tile-expert:orders">
  <SOAP-ENV:Body>
    <ns1:createOrderResponse>
      <ns1:id>1001</ns1:id><ns1:number>TE00001001</ns1:number><ns1:hash>…</ns1:hash>
      <ns1:status>1</ns1:status><ns1:create_date>2026-10-07T09:30:00+00:00</ns1:create_date>
    </ns1:createOrderResponse>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

Ошибки — SOAP Fault `Client` (HTTP 500 по SOAP 1.1): невалидный XML или несоответствие схеме
(`'abc' is not a valid value of the atomic type 'xs:int'`) и бизнес-валидация
(`Validation failed: email: This value is not a valid email address.`).

Тело запроса проверяется по XSD из WSDL **до** передачи в `\SoapServer`: при несоответствии типу
ext-soap не бросает `SoapFault`, а завершает запрос фатальной ошибкой, и клиент получил бы пустой ответ.

**REST-аналог** — `POST /api/orders` с тем же набором полей в JSON: `201 Created`,
`Location: /api/orders/{id}`, тело `{"id", "number", "hash", "status", "create_date"}`; ошибки валидации — `422`.

### 4. Один заказ

```bash
curl http://localhost:8096/api/orders/1001
```

Все поля заказа (ключи совпадают с колонками БД) и массив `articles`. Наружу не отдаются `token`
(хеш пользователя) и `bank_details` (банковские реквизиты). Нет заказа — `404`.

### 5. Поиск (Manticore)

```bash
curl 'http://localhost:8096/api/orders/search?q=rossi%20milano&per_page=2'
```
```json
{
  "query": "rossi milano", "page": 1, "per_page": 2, "total_items": 15, "total_pages": 8,
  "items": [{
    "id": 1001, "number": "TE00001001", "status": 1, "email": "mario.rossi@example.com",
    "client_name": "Mario", "client_surname": "Rossi", "company_name": null, "delivery_city": "Milano",
    "name": "Ordine Marca Corona Arteseta", "create_date": "2026-10-07 09:30:00",
    "highlight": "mario.<b>rossi</b>@example.com … <b>Rossi</b> … <b>Milano</b>"
  }]
}
```

* Ищется по номеру, e-mail, имени и фамилии, компании, названию, городу, адресу и комментарию,
  у полей разный вес (номер и e-mail важнее комментария).
* Слова запроса объединяются по И; каждое ищется и целиком (со стеммингом), и как часть слова от 3 символов:
  `ross` находит `Rossi`, `Rossini`, `rossi786@…`. Работает поиск по номеру заказа и по e-mail целиком.
* Фильтр `status`, пагинация как у статистики (не глубже 10 000 результатов).
* Строка запроса разбивается на слова, поэтому операторы языка запросов Manticore (`@`, `|`, `-`, `"`)
  в `MATCH()` не попадают: запрос вроде `") | @email -x` безопасен.
* Manticore отдаёт id по релевантности, данные берутся из MySQL — источника истины.
* Индекс обновляется Doctrine-листенером после каждого `flush` (созданный через SOAP или REST заказ сразу
  находится). Если Manticore недоступен, заказ всё равно сохраняется: ошибка пишется в лог,
  а `make reindex` выравнивает индекс.

## База данных

* [`db/dump.original.sql`](db/dump.original.sql) — исходный дамп из задания;
* [`db/dump.improved.sql`](db/dump.improved.sql) — **улучшенный дамп**;
* [`docs/DATABASE.md`](docs/DATABASE.md) — **что не так с таблицами и как их улучшить**, что сделано сейчас
  и что оставлено на следующие итерации.

Миграции: `Version20260930090626` накатывает исходную схему как есть, `Version20261001090000` — улучшения
(так разница видна в истории; миграция обратима). Сущности Doctrine совпадают со схемой —
проверка `bin/console doctrine:schema:validate`.

Кратко: деньги и количества `DOUBLE → DECIMAL`; внешний ключ `orders_article → orders` и `orders_id NOT NULL`;
`UNIQUE` на `hash` и `number`; удалён дублирующий индекс, осмысленные имена индексов, индексы по `token` и `email`;
флаги `NOT NULL DEFAULT`; `warehouse_data → JSON`; `CHECK`-ограничения; явные `InnoDB / utf8mb4`;
расширены слишком короткие поля.

## Тесты

```bash
make test
```

* **unit** — парсер цены на HTML-фикстуре, провайдер цены с `MockHttpClient` (кеш, 404, 5xx, ошибка соединения),
  валидатор SOAP-запросов, построение запроса к Manticore, пагинация;
* **функциональные** — каждый эндпоинт: MySQL `app_test` с откатом транзакции после каждого теста (DAMA),
  настоящий Manticore в отдельной таблице `orders_test`, настоящий `\SoapClient`, запросы которого уходят
  в ядро Symfony. Реальный tile.expert в тестах не вызывается.

## Структура

```
src/
  Controller/      тонкие контроллеры (Price, OrderStats, Order, OrderSoap, OrderSearch, Health)
  Price/           цена с tile.expert: парсер, HTTP-клиент + кеш, исключения → HTTP-коды
  Order/Stats/     статистика по периодам (enum GroupBy, DTO запроса и ответа)
  Order/Create/    создание заказа: DTO с валидацией + OrderCreator (общий для SOAP и REST)
  Soap/            обработчик операций WSDL и проверка запросов по XSD
  Search/          Manticore: клиент, индекс, листенер синхронизации, поиск
  Entity/  Repository/  Command/ (app:orders:seed, app:search:reindex)  Shared/Page.php
config/soap/orders.wsdl
migrations/  db/  docs/  tests/  docker/
```

## Осознанные компромиссы и что бы я сделал в продакшене

* **Сущность заказа отдаётся в JSON напрямую** (секреты скрыты `#[Ignore]`) — быстро для 75 полей,
  но API привязан к схеме БД. В продакшене — DTO ответа или группы сериализации (явный список полей).
* **Индексация в Manticore синхронная**, в листенере после `flush`. В продакшене — через Messenger
  (асинхронно, с повторами, по схеме outbox), чтобы не зависеть от доступности Manticore и транзакции.
* **Цена**: кешируется только успешный результат. Стоит добавить кеширование «товара нет», rate limiter
  и circuit breaker на исходящие запросы, отдачу устаревшего значения, пока сайт недоступен.
* **Статистика** считается `GROUP BY` по всей таблице — на больших объёмах нужна предагрегация
  (`orders_daily_stats`) или кеш.
* **Эндпоинты без авторизации** — в реальном проекте получение заказа и поиск закрываются ею.
* Prod-образ: `APP_ENV=prod`, `composer install --no-dev`, worker-режим FrankenPHP, CI с тестами и PHPStan.
