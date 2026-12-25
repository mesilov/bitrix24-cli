## 1. Исправление

- [x] 1.1 Измерить на портале `last_message_id` и `im.dialog.messages.get` сразу после отправки, записать результат в `design.md`.
- [x] 1.2 Начинать обход `ChatSupport` и `ChatHistoryScanner` с `LAST_ID` выше любого ID сообщения.
- [x] 1.3 Брать точку отсчёта `task:chat:send` из `im.dialog.messages.get`, обновить маршруты и план `--dry-run`.
- [x] 1.4 Добавить unit-тесты с устаревшим `last_message_id` для `task:chat:list`, `task:chat:update`, `task:chat:delete`, `task:chat:send` и `chats:messages:list`.
- [x] 1.5 Обновить матрицу прав, `docs/chats.md`, `docs/task-usage.md` и CHANGELOG.

## 2. Проверки

- [x] 2.1 Пройти unit-тесты, линтеры, проверку справочника CLI и `openspec validate --strict`.
- [x] 2.2 Повторить сценарий с устаревшим `last_message_id` на тестовом портале, прогнать live-тест `ListTaskChatCommandTest`, удалить временные задачи.
