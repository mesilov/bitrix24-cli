## MODIFIED Requirements

### Requirement: Task chat history starts from the latest message
Без `--before`/`--after` обход чата задачи SHALL начинаться с самого нового сообщения, которое отдаёт `im.dialog.messages.get`: первый запрос SHALL задавать `LAST_ID` больше любого ID сообщения. Стартовая позиция не SHALL зависеть от `last_message_id` из `im.dialog.get` и от окна первого непрочитанного сообщения. Чтение SHALL не менять прочитанность. Явные курсоры SHALL сохранять свою позицию без дополнительного запроса.

#### Scenario: Unread messages in the task chat
- **WHEN** у пользователя подключения есть непрочитанные сообщения в чате задачи и вызван `task:chat:list TASK_ID --limit 3`
- **THEN** CLI возвращает три последних сообщения чата, а не первые непрочитанные; с `--all` возвращаются все сообщения, включая новее окна непрочитанных
- **AND** счётчик непрочитанных после чтения не меняется

#### Scenario: Stale last_message_id
- **WHEN** `im.dialog.get` возвращает `last_message_id` меньше ID самого нового сообщения чата
- **THEN** `task:chat:list` возвращает и самое новое сообщение; `meta.complete = true` не выдаётся для ответа без него

#### Scenario: Message binding with unread messages
- **WHEN** `task:chat:update` или `task:chat:delete` проверяет новое сообщение задачи при непрочитанных либо при устаревшем `last_message_id`
- **THEN** принадлежность подтверждается обходом от самого нового сообщения, и команда не возвращает ложный `message-binding-unverified`

#### Scenario: Explicit cursor
- **WHEN** задан `--before MESSAGE_ID` или `--after MESSAGE_ID`
- **THEN** обход начинается с заданной позиции, `im.dialog.get` не вызывается

### Requirement: Task chat send returns the verified message identity
`task:chat:send` SHALL до записи доказать привязку чата к TASK_ID и запомнить ID самого нового сообщения чата из `im.dialog.messages.get`, не полагаясь на `last_message_id`. После единственной отправки CLI SHALL с конечным budget читать сообщения новее этого ID и считать отправленным только единственное сообщение пользователя подключения с отправленным текстом. `messageId`/`resourceId` SHALL заполняться только при таком совпадении; неудача сопоставления не SHALL повторять отправку.

#### Scenario: Single matching message after the send
- **WHEN** после подтверждённой отправки в окне новее запомненного ID ровно одно сообщение пользователя подключения с отправленным текстом
- **THEN** CLI возвращает exit 0, `operation.readback = verified`, `operation.messageId` и `operation.resourceId` с ID этого сообщения, `operation.chatId` и `operation.dialogId = chat<chatId>`

#### Scenario: Older or foreign messages are not taken as the sent one
- **WHEN** в чате есть более старое сообщение того же пользователя с тем же текстом либо новое сообщение другого автора с тем же текстом
- **THEN** они не считаются кандидатами: старое лежит до запомненного ID, в том числе при устаревшем `last_message_id`; чужое отсекается автором

#### Scenario: Ambiguous or missing match
- **WHEN** после подтверждённой отправки найдено несколько кандидатов, ни одного, чтение сообщений завершилось ошибкой или budget исчерпан
- **THEN** CLI возвращает exit 3, `meta.complete = false`, `meta.reason = readback-unverified`, `operation.confirmed = true`, `operation.messageId = null`, статус и ID кандидатов в `data.readback`; `outcomeUnknown` не выставляется и отправка не повторяется

#### Scenario: Unverified task chat binding before the send
- **WHEN** карточка задачи не подтверждает чат с `entityType = TASKS_TASK` и `entityId = TASK_ID`
- **THEN** CLI возвращает `message-binding-unverified` с кодом 4 и не вызывает `tasks.task.chat.message.send`

#### Scenario: Dry-run of the task chat send
- **WHEN** пользователь запускает `task:chat:send --dry-run`
- **THEN** CLI выполняет только проверку привязки чата, не вызывает `tasks.task.chat.message.send` и показывает в плане запись и проверочное чтение сообщений
