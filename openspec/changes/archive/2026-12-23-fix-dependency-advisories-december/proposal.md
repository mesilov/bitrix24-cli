## Why

`composer audit` на `dev` (1cf86f8) находит 31 записей об уязвимостях в пяти пакетах из `composer.lock`, опубликованных после исправления #196. Пакеты приходят через `bitrix24/b24phpsdk` и попадают в PHAR и native-сборки; `symfony/http-client` выполняет запросы к порталу. Обновление нужно до следующего RC 0.3.0.

| Пакет | Было | Стало | Записей |
| --- | --- | --- | --- |
| `symfony/http-client` | 8.1.11 | 8.1.15 | 15 |
| `symfony/http-foundation` | 8.1.11 | 8.1.15 | 8 |
| `symfony/mime` | 8.1.10 | 8.1.15 | 5 |
| `nesbot/carbon` | 3.14.2 | 3.16.1 | 2 |
| `giggsey/libphonenumber-for-php` | 9.0.40 | 9.0.46 | 1 |

## What Changes

- Обновить пять пакетов в `composer.lock` до исправленных версий. `composer.json` не меняется.
- Вместе с ними обновляется `giggsey/locale` (2.9.0 → 2.10.0, требование libphonenumber) и добавляется транзитивный `symfony/polyfill-time` 1.42.0.
- Добавить запись в CHANGELOG.

## Capabilities

### New Capabilities
Нет.

### Modified Capabilities
Нет: обновляются только версии зависимостей, поведение CLI не меняется (`skip_specs: true`).

## Impact

`composer.lock`, CHANGELOG. Команды, API-поля и конфигурация не меняются.

## GitHub issues

- https://github.com/mesilov/bitrix24-cli/issues/245 — milestone 0.3.0; устранить уязвимости зависимостей перед RC.
