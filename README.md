# Euroins Travel Insurance Calculator

REST API для расчёта стоимости туристической страховки. Приложение разработано на PHP 8.4 и Symfony 8.2.

## Возможности

- Расчёт стоимости страховки на основании страховой суммы и продолжительности поездки.
- Поддержка нескольких страховых тарифов.
- Получение актуальных курсов валют из XML API Центрального банка РФ.
- Учёт номинала валюты (`Nominal`) при расчёте курса.
- Пересчёт стоимости страховки в рубли.
- Валидация входных данных и обработка ошибок с JSON-ответами.
- Покрытие доменной логики, сервисов и API автоматизированными тестами.

## Технологии

- PHP 8.4+
- Symfony 8.2
- Symfony HttpClient
- Symfony Serializer
- Symfony Validator
- PHPUnit
- PHP-CS-Fixer
- PHPStan
- Docker / Docker Compose
- Nginx

## Запуск проекта

Для запуска необходимы Docker Engine и Docker Compose.

Сборка и запуск контейнеров:

```bash
docker compose up -d --build
```

Установка зависимостей Composer:

```bash
docker compose exec php composer install
```

После запуска API доступно по адресу:

`http://localhost:8080`

## API

Полная спецификация API в формате OpenAPI 3.1 доступна в файле [docs/openapi.yaml](docs/openapi.yaml).

### Расчёт стоимости страховки

`POST /api/insurance/calculate`

Content-Type: `application/json`

Пример запроса:

```json
{
  "insuranceSum": 30000,
  "startDate": "2026-12-01",
  "endDate": "2026-12-05",
  "currency": "EUR"
}
```

Параметры запроса:

| Поле | Тип | Описание |
|---|---|---|
| `insuranceSum` | integer | Страховая сумма |
| `startDate` | string | Дата начала поездки (`YYYY-MM-DD`) |
| `endDate` | string | Дата окончания поездки (`YYYY-MM-DD`) |
| `currency` | string | Трёхбуквенный код валюты |

Поддерживаемые страховые суммы и дневные коэффициенты:

| Страховая сумма | Коэффициент |
|---:|---:|
| 30000 | 0.6 |
| 50000 | 0.8 |

Поддерживаемые валюты: EUR, USD.

### Пример успешного ответа

```json
{
  "totalCost": 3.0,
  "totalCostRub": 296.30,
  "tripDays": 5,
  "dailyCoefficient": 0.6,
  "currencyRate": 98.7654,
  "insuranceSum": 30000
}
```

Значения курса и стоимости в примере приведены для иллюстрации формата ответа. Фактический курс получается из ЦБ РФ при выполнении запроса.

### Правила расчёта

Количество дней поездки рассчитывается включительно: учитываются и дата начала, и дата окончания. Если даты совпадают, продолжительность поездки составляет один день.

Стоимость страховки в валюте:

`totalCost = dailyCoefficient × tripDays`

Стоимость в рублях:

`totalCostRub = totalCost × currencyRate`

Денежные значения округляются до двух знаков после запятой. Курс валюты округляется до четырёх знаков.

Курс валюты загружается из XML API Центрального банка РФ:

https://www.cbr.ru/scripts/XML_daily.asp

При расчёте учитывается номинал валюты: значение `Value` делится на `Nominal`.

### Ручная проверка API

Для ручной проверки API можно использовать `curl`. Перед выполнением запросов убедитесь, что контейнеры запущены:

```bash
docker compose up -d
```

Все запросы отправляются на адрес `http://localhost:8080/api/insurance/calculate`.

#### 1. Успешный расчёт в EUR

```bash
curl -i -X POST http://localhost:8080/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "insuranceSum": 30000,
    "startDate": "2026-12-01",
    "endDate": "2026-12-05",
    "currency": "EUR"
  }'
```

Ожидаемый HTTP-статус: `200 OK`.

Расчёт стоимости в валюте:

`0.6 × 5 = 3.0 EUR`

#### 2. Успешный расчёт в USD

```bash
curl -i -X POST http://localhost:8080/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "insuranceSum": 50000,
    "startDate": "2026-12-01",
    "endDate": "2026-12-10",
    "currency": "USD"
  }'
```

Ожидаемый HTTP-статус: `200 OK`.

Расчёт стоимости в валюте:

`0.8 × 10 = 8.0 USD`

#### 3. Неподдерживаемая страховая сумма

```bash
curl -i -X POST http://localhost:8080/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "insuranceSum": 100000,
    "startDate": "2026-12-01",
    "endDate": "2026-12-05",
    "currency": "EUR"
  }'
```

Ожидаемый HTTP-статус: `422 Unprocessable Entity`.

#### 4. Неподдерживаемая валюта

```bash
curl -i -X POST http://localhost:8080/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "insuranceSum": 30000,
    "startDate": "2026-12-01",
    "endDate": "2026-12-05",
    "currency": "GBP"
  }'
```

Ожидаемый HTTP-статус: `422 Unprocessable Entity`.

#### 5. Некорректный период поездки

Дата начала поездки позже даты окончания:

```bash
curl -i -X POST http://localhost:8080/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "insuranceSum": 30000,
    "startDate": "2026-12-10",
    "endDate": "2026-12-05",
    "currency": "EUR"
  }'
```

Ожидаемый HTTP-статус: `422 Unprocessable Entity`.

#### 6. Некорректный формат даты

```bash
curl -i -X POST http://localhost:8080/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "insuranceSum": 30000,
    "startDate": "01-12-2026",
    "endDate": "2026-12-05",
    "currency": "EUR"
  }'
```

Ожидаемый HTTP-статус: `422 Unprocessable Entity`.

#### 7. Некорректный JSON

```bash
curl -i -X POST http://localhost:8080/api/insurance/calculate \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"insuranceSum": 30000,'
```

Ожидаемый HTTP-статус: `400 Bad Request`.

Для успешных запросов курс валюты и стоимость в рублях зависят от актуального ответа ЦБ РФ. Для ошибочных запросов ожидается соответствующий HTTP-статус и JSON с описанием ошибки.

## Обработка ошибок

API возвращает ошибки в формате JSON.

| HTTP-статус | Описание |
|---:|---|
| 400 | Некорректный JSON или запрос |
| 422 | Ошибка валидации, неподдерживаемая валюта или страховая сумма |
| 503 | Не удалось получить курс валюты |
| 500 | Внутренняя ошибка сервера |

Пример ответа с ошибкой валидации:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Переданы некорректные данные.",
    "details": [
      {
        "field": "startDate",
        "message": "Дата начала поездки должна иметь формат YYYY-MM-DD."
      }
    ]
  }
}
```

## Тестирование

Запуск всех тестов:

```bash
docker compose exec php vendor/bin/phpunit
```

Запуск тестов конкретного раздела:

```bash
docker compose exec php vendor/bin/phpunit tests/ValueObject
docker compose exec php vendor/bin/phpunit tests/Service
docker compose exec php vendor/bin/phpunit tests/Controller
```

## Проверки качества кода

PHP-CS-Fixer:

```bash
docker compose exec php vendor/bin/php-cs-fixer fix --dry-run --diff
```

PHPStan:

```bash
docker compose exec php vendor/bin/phpstan analyse
```

Проверка контейнера Symfony:

```bash
docker compose exec php php bin/console lint:container
```

## Архитектура и расширяемость

Проект разделён на несколько логических областей:

- `DTO` — объекты входных и выходных данных API.
- `ValueObject` — объекты предметной области и проверки инвариантов.
- `Service/Pricing` — расчёт стоимости и получение тарифов.
- `Service/Currency` — получение и обработка курсов валют.
- `Service/Calculator` — координация процесса расчёта.
- `Controller/Api` — HTTP API.
- `EventSubscriber` — централизованная обработка API-ошибок.
- `Exception` — специализированные исключения предметной области.

Тарифы и поддерживаемые валюты задаются в конфигурации Symfony. Для изменения формулы расчёта предусмотрен `PricingFormulaInterface`, а для источника курсов валют — `CurrencyRateProviderInterface`.

Это позволяет расширять приложение без необходимости существенно изменять существующую бизнес-логику.