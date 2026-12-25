## Why

Сборка `builds` 277c92f ([run 51744842510](https://github.com/mesilov/bitrix24-cli/actions/runs/51744842510)) упала на всех платформах и блокирует `0.3.0-rc-3`. Smoke ожидает 50 команд `task:*` вместо 51, а Linux runtime зависит от недоступного `musl.libc.org`. Приёмка RC также не прошла бы: README не перечисляет две команды, а таблица прав вебхука принимается за каталог. Упаковка запускается только для `builds` и RC-тегов, поэтому обычный CI этого не видел.

## What Changes

- Привести smoke, приёмку RC и README к текущему каталогу: 51 команда `task:*`, 82 публичные команды.
- Считать в приёмке RC строками каталога только строки таблиц с примером `b24cli …`.
- Добавить unit-тест, который сверяет каталог с README и ожиданиями упаковки в обычном CI.
- Загружать исходник musl 1.2.5 с зеркала Debian и проверять SHA-256.
- Читать вывод дочерних процессов в проверках упаковки как UTF-8: на Windows connection-smoke декодировал русский текст `auth:login` как cp1252 ([run 51748719140](https://github.com/mesilov/bitrix24-cli/actions/runs/51748719140)).

## Capabilities

### New Capabilities
Нет.

### Modified Capabilities
Нет: исправляются проверки упаковки, документация и источник сборочной зависимости (`skip_specs: true`). Требования `binary-distribution` не меняются.

## Impact

`build/tests/`, `build/config.json`, `build/patches/`, `.github/workflows/rc-artifact-acceptance.yml`, `tests/Unit/`, README, CHANGELOG. Код CLI в `src/`, зависимости приложения и API-контракты не изменяются.

## GitHub issues

- [#250](https://github.com/mesilov/bitrix24-cli/issues/250) — весь объём change; milestone `0.3.0`, label `bug`.
