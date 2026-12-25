## MODIFIED Requirements

### Requirement: Verified task chat joining with muted counters
CLI SHALL соединять `TASKS_TASK`, `CHAT_MUTED` и вложенный раздел `CHANNEL_COMMENT` с доступными задачами по подтверждённому task API `chatId`. `CHAT_MUTED` SHALL учитываться независимо от звука. `CHANNEL_COMMENT` имеет форму «ID родительского чата → ID чата → счётчик»; CLI SHALL брать из него счётчик вложенного чата, а ID родительского чата SHALL не считать счётчиком. При этом чужие типы чатов SHALL не превращаться в задачи. Счётчики одного чата SHALL не складываться при дублировании между разделами.

#### Scenario: Muted task is included
- **WHEN** `CHAT_MUTED["10872"]=3`, task API подтверждает `chatId=10872` у задачи 6388 и остальные критерии выполнены
- **THEN** задача включается с `chatState.counter=3`, независимо от цвета и значения UI-бейджа

#### Scenario: Muted chat is unrelated to tasks
- **WHEN** `CHAT_MUTED` содержит чат, который не связан ни с одной проверенной задачей выбранной выборки
- **THEN** CLI не выводит его как задачу и не читает историю этого чата для поиска связи

#### Scenario: Duplicate counter entry
- **WHEN** оба раздела содержат один chatId с одинаковым счётчиком 2
- **THEN** CLI учитывает значение 2 один раз
- **AND** разные значения для одного chatId означают неизвестное состояние с partial/exit3, а не сумму или произвольный выбор

#### Scenario: Missing association differs from an absent chat
- **WHEN** поле chatId отсутствует или имеет неверный тип и разрешённое чтение выбранной задачи не подтвердило связь
- **THEN** CLI сохраняет известные совпадения, возвращает partial/exit3 и не подставляет счётчик 0
- **AND** явно подтверждённое отсутствие чата исключает задачу из `--unread` без выдуманного chatId

#### Scenario: Collab task is included
- **WHEN** `CHANNEL_COMMENT["10130"]["11046"]=1`, в `TASKS_TASK` чата 11046 нет, task API подтверждает `chatId=11046` у задачи коллабы и остальные критерии выполнены
- **THEN** задача включается с `chatState.counter=1` без дополнительных запросов к порталу

### Requirement: Manual unread marker is independent
В результатах `task:list --unread` CLI SHALL возвращать `chatState.manuallyMarkedUnread` как отдельный служебный boolean из подтверждённого членства chatId в `TASKS_TASK_UNREAD`. Метка SHALL не увеличивать `counter` и не включать задачу без непрочитанных сообщений. Если раздел меток отсутствует или не распознан, метка SHALL возвращаться как null с partial/exit3. Портал не перечисляет в `TASKS_TASK_UNREAD` метки вложенных чатов, поэтому отсутствие метки SHALL означать false только для чата со счётчиком в `TASKS_TASK`; для остальных чатов метка SHALL возвращаться как null, `meta.unreadState.manualMarksComplete` SHALL быть false, а полнота счётчиков и код выхода SHALL не меняться.

#### Scenario: Marker without unread messages
- **WHEN** чат помечен вручную, но его подтверждённый счётчик равен 0
- **THEN** задача не включается в `--unread`

#### Scenario: Marker and unread messages coexist
- **WHEN** задача проходит фильтры, счётчик равен 2 и chatId находится в подтверждённом наборе ручных меток
- **THEN** JSON содержит `chatState.counter=2` и `chatState.manuallyMarkedUnread=true`

#### Scenario: Manual marker source is unavailable
- **WHEN** числовые разделы валидны, задача имеет счётчик 2, но раздел ручных меток отсутствует или не распознан
- **THEN** задача сохраняется с `counter=2`, `manuallyMarkedUnread=null`, `meta.complete=false`, reason `manual-unread-state-unavailable` и exit3

#### Scenario: Marker of a nested chat cannot be confirmed
- **WHEN** задача коллабы имеет счётчик 1 в `CHANNEL_COMMENT`, а `TASKS_TASK_UNREAD` распознан и не содержит её chatId
- **THEN** JSON содержит `chatState.counter=1`, `chatState.manuallyMarkedUnread=null` и `meta.unreadState.manualMarksComplete=false`
- **AND** при полных счётчиках и обходе `meta.complete=true` и exit0

### Requirement: Unsupported counter schemas remain unknown
CLI SHALL проверять поддержку числовых разделов снимка, идентификаторы и целые неотрицательные счётчики до вывода отрицательного результата. Отсутствующий раздел, неподдерживаемая форма или неверный тип SHALL не трактоваться как пустая валидная карта. Имена wire-полей SHALL сохраняться без синонимов и автоматического перехода на другую версию API.

#### Scenario: Supported empty snapshot
- **WHEN** обязательные числовые разделы присутствуют в поддерживаемой форме и не содержат положительных счётчиков
- **THEN** CLI возвращает пустой результат с exit0 и complete=true только при подтверждённых необходимых состояниях

#### Scenario: Task counter section is missing
- **WHEN** ответ содержит CHAT, но не содержит поддерживаемого TASKS_TASK, CHAT_MUTED либо CHANNEL_COMMENT
- **THEN** CLI возвращает partial-result/exit3, complete=false и reason `unread-counter-schema-unsupported`
- **AND** ответ не объявляется доказательством отсутствия непрочитанных задач; fallback на COUNTERS, im.recent.list или историю сообщений не выполняется

#### Scenario: Invalid count and identity values
- **WHEN** счётчик имеет boolean, строку, отрицательное значение либо chatId не является положительным целым идентификатором
- **THEN** соответствующее состояние не принимается как 0 или false; результат сообщает неизвестную схему или конфликт и partial/exit3

#### Scenario: Nested section has an unsupported form
- **WHEN** `CHANNEL_COMMENT` содержит число вместо карты чатов, непустой список либо неверный ID родительского чата
- **THEN** подтверждённые счётчики остальных чатов сохраняются, результат получает partial/exit3 и reason `unread-counter-schema-unsupported`
