# Verification: fix-packaging-catalog-and-musl-source

Дата: 2026-12-25. Issue: [#250](https://github.com/mesilov/bitrix24-cli/issues/250), milestone 0.3.0. База: dev 277c92f.

## Подтверждено локально

- PHAR собран из dev 277c92f в packaging-образе. `smoke.py --phar` (51 команда `task:*`) и `connection-smoke.py --phar` прошли.
- Проверки CLI из `rc-artifact-acceptance.py` прошли на PHAR: 82 публичные команды, 164 вызова справки, 82 примера; совпадение README, карты команд и каталога. Шаги архива и native-бинарника в этом прогоне заменены заглушками.
- `spc doctor --auto-fix` в чистом контейнере (Linux arm64) скачал musl 1.2.5 с зеркала Debian, SHA-256 совпал, `/usr/local/musl/lib/libc.a` установлен, код 0.
- `PackagingCatalogTest`: 3/3. Php-CS-Fixer и Rector без замечаний.
- Unit-набор: 1463 теста. Два отказа (`LocalFileUploadTest`, `ProblemTrajectoryTest`) вызваны запуском контейнера от root; от непривилегированного пользователя оба класса прошли, 83/83.
- PHPStan в packaging-образе сообщает `$argv might not be defined` в двух нетронутых файлах: там выключен `register_argc_argv`. Решающая проверка — CI проекта.

## Подтверждено в CI

- MR [#251](https://github.com/mesilov/bitrix24-cli/pull/251) и [#252](https://github.com/mesilov/bitrix24-cli/pull/252) влиты в `dev` при зелёном CI и без замечаний.
- [Run 51748719140](https://github.com/mesilov/bitrix24-cli/actions/runs/51748719140) (`builds` 63b6349): Linux с зеркалом musl и macOS прошли, Windows упала на декодировании вывода в connection-smoke. Исправлено в #252.
- [Run 51753527570](https://github.com/mesilov/bitrix24-cli/actions/runs/51753527570) (`builds` 8508e87): Linux amd64, macOS arm64, Windows amd64 и набор архивов — success.

## Границы

Живой портал не использовался: код CLI и API-контракты не менялись. Приёмка кандидата `0.3.0-rc-3` ведётся отдельно.
