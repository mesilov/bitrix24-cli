# Tasks

## 1. Классификация ошибок записи

- [x] 1.1 В `SdkApiTransport` отмечать неподтверждённые ошибки записи (`\Error` от `null`-ответа SDK, `unknown error -`, `api request error:`, исключения вне SDK) как `outcomeUnknown=true`. Структурированные ошибки API, ошибки валидации и прав не трогать.
- [x] 1.2 Юнит-тесты через MockHttpClient: 5xx без `error` при записи → unknown; тот же ответ при чтении → прежний `api-error`; структурированный 400 при записи → `outcomeUnknown=false`.

## 2. Сверка создания задачи

- [x] 2.1 Порт `Pause` и `SystemPause`, регистрация в контейнере, необязательный параметр в `ApplicationFactory`/`ContainerFactory`.
- [x] 2.2 `TaskCreationReconciler` с исходами found, not-found, ambiguous, incomplete и failed, отменой и окном `createdFrom`.
- [x] 2.3 Встроить сверку в `AddTaskHandler` для REST 3.0 и `--user-fields`, статус `reconciled` в ledger, `meta.reconciliation`, условный маршрут `tasks.task.list` v3 (в `routes()` и `CommandCatalog::ROUTES`).
- [x] 2.4 Юнит-тесты `task:add`: found (без тегов и с тегами/наблюдателем), not-found после двух чтений, ambiguous, incomplete, failed, отказ без сверки, отмена без чтений, найденное совпадение в режиме `--user-fields`.

## 3. Документация и поставка

- [x] 3.1 Правило в `skills/bitrix24-cli/SKILL.md` (раздел «Интерпретация транспорта») про `reconciliation` после `task:add`; раздел в `docs/task-usage.md`, ссылка в `docs/development.md`, маршрут в `docs/auth-scopes.md`.
- [x] 3.2 Запись в `CHANGELOG.md` со ссылкой на #240.
- [x] 3.3 Полный прогон unit-тестов, php-cs-fixer, phpstan, rector; `openspec validate fix-task-add-duplicates`.
- [ ] 3.4 Раздел `## OpenSpec` в issue #240 и MR в `dev`.
