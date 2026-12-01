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

## Обработка ошибок

API возвращает ошибки в формате JSON.

| HTTP-статус | Описание |
|---:|---|
| 400 | Некорректный JSON или запрос |
| 422 | Ошибка валидации, неподдерживаемая валюта или страховая сумма |
| 503 | Не удалось получить курс валюты |
| 500 | Внутренняя ошибка сервера |

Пример ответа с ошибкой:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Validation failed",
    "details": []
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