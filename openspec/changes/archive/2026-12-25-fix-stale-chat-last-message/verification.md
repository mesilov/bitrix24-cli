# Verification: fix-stale-chat-last-message

Дата: 2026-12-25. Issue: [#257](https://github.com/mesilov/bitrix24-cli/issues/257), milestone 0.3.0. База: `dev` f5b2784.

## Подтверждено локально

- Три новых unit-теста с устаревшим `last_message_id` падали до исправления и проходят после него.
- Unit-набор: 1473 теста, 23810 проверок, без отказов. Php-CS-Fixer, PHPStan, Rector, справочник CLI и матрица прав — без замечаний.
- `openspec validate fix-stale-chat-last-message --strict` — valid.

## Подтверждено на тестовом портале

Один и тот же случай: `last_message_id` меньше ID самого нового сообщения.

| Команда | До исправления | После |
| --- | --- | --- |
| `task:chat:list --all` | сообщения нет, `complete: true` | сообщение есть, `complete: true` |
| `chats:messages:list task:N` | сообщения нет, `complete: true` | сообщение есть, `complete: true` |
| `task:chat:update` нового сообщения | `message-binding-unverified` | выполнено |
| `task:chat:delete` нового сообщения | не проверялось | выполнено |
| `chats:calls:list task:N` | не проверялось | просмотрены оба сообщения (`scanned: 2`), `complete: true` |
| `task:chat:send` с тем же текстом | `ambiguous`, exit 3 | `verified`, exit 0 |

- После исправления отставание поймано 3 раза на 32 новых задачах; все ответы верны.
- Непрочитанные (#202): у второго пользователя 6 непрочитанных. Запрос без `LAST_ID` отдаёт начало окна, `task:chat:list --limit 2` — два последних сообщения, `--all` — всю историю. Счётчик до и после чтения одинаковый.
- `ListTaskChatCommandTest::testHappyPathListsMessagesOfSelectedTask` прошёл 8 раз из 8 отдельными запусками.
- Live-тесты `task:chat:*` и `chats:messages:list`: 10 тестов, 2 пропущены (см. границы), отказов нет.
- Временные задачи удалены.

## Границы

- Отставание воспроизведено только сразу после создания задачи. В обычных чатах и чатах проектов оно не наблюдалось и отдельно не искалось; исправление от вида чата не зависит.
- `chats:calls:show` на портале не проверен: нужен завершённый звонок, а в общем чате тестовой группы звонков нет и `B24CLI_TEST_CALL_ID` не задан. Команда использует тот же `ChatHistoryScanner`, что и `chats:calls:list`.
- Верхняя граница `LAST_ID` не документирована; `PHP_INT_MAX` подтверждён на тестовом портале.
- Пропущены два live-теста отказа пользователю без роли: второй пользователь стенда — администратор.
