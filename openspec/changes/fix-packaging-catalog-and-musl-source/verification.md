# Verification: fix-packaging-catalog-and-musl-source

Дата: 2026-12-25. Issue: [#250](https://github.com/mesilov/bitrix24-cli/issues/250), milestone 0.3.0. База: dev 277c92f.

## Подтверждено локально

- PHAR собран из dev 277c92f в packaging-образе. `smoke.py --phar` (51 команда `task:*`) и `connection-smoke.py --phar` прошли.
- Проверки CLI из `rc-artifact-acceptance.py` прошли на PHAR: 82 публичные команды, 164 вызова справки, 82 примера; совпадение README, карты команд и каталога. Шаги архива и native-бинарника в этом прогоне заменены заглушками.
- `spc doctor --auto-fix` в чистом контейнере (Linux arm64) скачал musl 1.2.5 с зеркала Debian, SHA-256 совпал, `/usr/local/musl/lib/libc.a` установлен, код 0.
- `PackagingCatalogTest`: 3/3. Php-CS-Fixer и Rector без замечаний.
- Unit-набор: 1463 теста. Два отказа (`LocalFileUploadTest`, `ProblemTrajectoryTest`) вызваны запуском контейнера от root; от непривилегированного пользователя оба класса прошли, 83/83.
- PHPStan в packaging-образе сообщает `$argv might not be defined` в двух нетронутых файлах: там выключен `register_argc_argv`. Решающая проверка — CI проекта.

## Не подтверждено

- Native-сборка трёх платформ (задача 2.3) выполняется после доставки MR в `dev`.
