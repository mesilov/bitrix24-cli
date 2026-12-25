# Proposal

## Why

`task:chat:list` и `chats:messages:list` иногда не возвращают самое новое сообщение и при этом отвечают `exit 0` и `meta.complete = true`. Обход начинается с `LAST_ID = last_message_id + 1` из `im.dialog.get`, а портал может вернуть в `last_message_id` не последнее сообщение. Замеры 25.12.2026 — в `design.md`: значение не догоняет и через 25 секунд, пока в чат не придёт следующее сообщение.

Из-за той же точки отсчёта `task:chat:update` ложно отвечает `message-binding-unverified`, а `task:chat:send` — `readback-unverified` вместо подтверждённого ID.

## What Changes

- Обход истории без курсора начинается с `LAST_ID`, заведомо большего любого ID сообщения. `last_message_id` для стартовой позиции больше не используется.
- `task:chat:send` берёт точку отсчёта из самого нового сообщения `im.dialog.messages.get` (`LIMIT = 1`), а не из `im.dialog.get`.
- `task:chat:send`, `task:chat:update` и `task:chat:delete` больше не вызывают `im.dialog.get`. `task:chat:list` вызывает его только для сведений о звонках. Набор прав не меняется: нужен тот же `im`.
- Формат вывода, `meta`, бюджеты, `--before`/`--after` и проверка связи «задача → чат» не меняются.

## Capabilities

### New Capabilities

Нет.

### Modified Capabilities

- `task-console-runtime`: стартовая позиция обхода чата задачи и точка отсчёта `task:chat:send`.
- `chat-access`: стартовая позиция истории за период.

## Impact

`ChatSupport`, `TaskChatService`, `ChatHistoryScanner`, порт `TaskChatGateway` и `TaskChatAdapter`, маршруты `CommandCatalog`, матрица прав и `docs/chats.md`, unit-тесты. `task:chat:list`, `task:chat:update` и `task:chat:delete` делают на один запрос меньше.

## GitHub issues

- [#257](https://github.com/mesilov/bitrix24-cli/issues/257) — потеря нового сообщения при `complete=true`; change покрывает все требования issue. Решение пересматривает стартовую позицию из [#202](https://github.com/mesilov/bitrix24-cli/issues/202).
