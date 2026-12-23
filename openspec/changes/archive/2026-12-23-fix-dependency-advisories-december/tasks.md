## 1. Dependencies
- [x] 1.1 Обновить пять пакетов целевым `composer update`, Symfony — в пределах 8.1.x; `composer.json` не менять.
- [x] 1.2 Добавить запись в CHANGELOG со ссылкой на #245.

## 2. Verification
- [x] 2.1 `composer audit --locked` без записей; линтеры, проверка лицензий и unit-тесты проходят.
- [x] 2.2 Strict OpenSpec validate; проверить согласованность change ↔ issue ↔ CHANGELOG перед MR в dev.
