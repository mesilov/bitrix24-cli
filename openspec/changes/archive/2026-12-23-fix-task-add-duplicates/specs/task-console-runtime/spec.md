## ADDED Requirements

### Requirement: Unconfirmed write errors keep an unknown outcome
Ошибка записи или удаления SHALL возвращаться с outcomeUnknown=true, если она не доказывает отказ портала. Отказом SHALL считаться только ошибка валидации, отказ в доступе или структурированная ошибка API Битрикс24 с кодом. Обрыв, таймаут, 5xx без кода ошибки, неразбираемый ответ и внутренние ошибки SDK или сервера не SHALL выдаваться за отказ. Классификация чтений не меняется.

#### Scenario: Server error without an error code after a write
- **WHEN** запрос записи получает ответ 5xx без поля error либо ответ, который нельзя разобрать
- **THEN** CLI возвращает ошибку с outcomeUnknown=true и подсказкой проверить ресурс перед повтором; повтор записи не выполняется

#### Scenario: Structured rejection of a write
- **WHEN** запрос записи получает структурированную ошибку Битрикс24 с кодом, ошибку валидации или отказ в доступе
- **THEN** CLI сохраняет прежний код ошибки с outcomeUnknown=false

#### Scenario: Unconfirmed read
- **WHEN** запрос чтения получает ответ без подтверждения
- **THEN** код ошибки и outcomeUnknown=false не меняются

### Requirement: Task creation is reconciled after an unknown outcome
Если исход tasks.task.add неизвестен и запуск не отменён, task:add SHALL по умолчанию проверить чтениями, создана ли задача, без повтора записи и без удаления задач. Результат SHALL отражаться в reconciliation (status, lookups, createdFrom, taskIds): found — в meta, остальные статусы — в error.details. План маршрутов task:add SHALL включать условное чтение tasks.task.list REST 3.0; dry-run сверку не показывает.

#### Scenario: The lost creation is found
- **WHEN** ответ tasks.task.add потерян, а проверка находит ровно одну совпадающую задачу ID 123
- **THEN** CLI считает задачу 123 созданной и выполняет оставшиеся шаги (теги, наблюдатель) для неё
- **AND** возвращает код по результату этих шагов, data.operation.taskId=123, meta.reconciliation.status=found и статус reconciled у tasks.task.add в ledger

#### Scenario: No matching task is found
- **WHEN** обе проверки не находят совпадающей задачи
- **THEN** CLI возвращает исходную ошибку с outcomeUnknown=true, error.details.reconciliation.status=not-found и подсказкой проверить task:find по названию перед повторным созданием

#### Scenario: Several matching tasks
- **WHEN** проверка находит несколько совпадающих задач
- **THEN** CLI возвращает исходную ошибку с outcomeUnknown=true, error.details.reconciliation.status=ambiguous и их ID в taskIds; дальнейшие шаги не выполняются, задачи не удаляются

#### Scenario: The window is not covered or the lookup fails
- **WHEN** все 50 прочитанных задач созданы позже начала окна, либо чтение проверки завершается ошибкой
- **THEN** CLI возвращает исходную ошибку с outcomeUnknown=true и error.details.reconciliation.status=incomplete или failed

#### Scenario: Definite rejection or cancellation
- **WHEN** tasks.task.add возвращает подтверждённый отказ либо запуск отменён через Ctrl-C
- **THEN** проверка не выполняется и запросов tasks.task.list нет

### Requirement: Bounded task creation lookup
Проверка созданной задачи SHALL выполнять не более двух чтений REST 3.0 tasks.task.list (order id DESC, до 50 строк) с паузами 2 и 3 секунды перед ними. Совпадение SHALL требовать того же названия, постановщика, ответственного и группы (если передана) и даты создания не раньше начала запуска минус 120 секунд. Ctrl-C во время проверки SHALL прекращать чтения и возвращать 130 с outcomeUnknown=true.

#### Scenario: Second lookup finds the task
- **WHEN** первое чтение не находит совпадения, а второе находит одну задачу
- **THEN** CLI выполняет ровно два чтения tasks.task.list после паузы 2 и 3 секунды и возвращает found с lookups=2

#### Scenario: Cancellation during the lookup
- **WHEN** Ctrl-C поступает во время паузы перед чтением
- **THEN** чтение не выполняется, CLI возвращает 130 с outcomeUnknown=true

## MODIFIED Requirements

### Requirement: Complete result and execution accounting
Runtime SHALL нормализовать API ответы в пользовательские данные и meta, не выводя SDK объекты. Для списков SHALL сохраняться data.items array и признаки полноты; для многошаговой записи — выполненные/невыполненные шаги. При потере ответа после записи SHALL выставляться outcomeUnknown, без автоматического повтора; подтверждённая частичная запись SHALL возвращать код 3.

#### Scenario: Several files with a failure
- **WHEN** один из нескольких file attachments подтверждён, а следующий отклонён
- **THEN** CLI возвращает partial с кодом 3, перечисляет подтверждённые и невыполненные attachments и не заявляет откат

#### Scenario: Response lost after a single create
- **WHEN** API не вернул ответ после отправки task:add, а проверка созданной задачи не нашла ровно одно совпадение
- **THEN** CLI возвращает код 1 с outcomeUnknown=true, результатом проверки и безопасным способом сверки; повторная задача автоматически не создаётся

#### Scenario: Method-specific legacy write acknowledgements
- **WHEN** REST1 elapseditem update/delete или checklistitem update возвращают успешный null, либо participants update возвращает объект task выбранной задачи
- **THEN** runtime принимает только соответствующий подтверждённый формат: SDK `[null]` для трёх void методов либо совпадающий положительный task.id для participants; false, отсутствующее подтверждение и чужой task.id отклоняются

### Requirement: Creation and observer assignment have explicit outcomes
CLI SHALL сохранять подтверждённый ID созданной задачи при ошибке последующего чтения/назначения наблюдателя. Частичное выполнение SHALL возвращать exit3, complete=false и ledger подтверждённых/невыполненных шагов; Ctrl-C SHALL сохранять exit130. Неизвестный исход записи SHALL отмечаться outcomeUnknown без автоматического повторения или отката создания. ID, найденный проверкой после неизвестного исхода создания, SHALL использоваться для последующих шагов так же, как подтверждённый.

#### Scenario: Observer assignment fails after successful creation
- **WHEN** создание ID 123 подтверждено, затем чтение наблюдателей или REST1 update завершается отказом прав/API/transport
- **THEN** data.operation.taskId=123 сохраняется, creation подтверждено в ledger, observer step отмечен failed/unknown, error.code=partial-result и exit3
- **AND** вывод предлагает проверить существующую задачу/её участников; повторного create или автоматического удаления нет

#### Scenario: Creation is not confirmed
- **WHEN** tasks.task.add возвращает отказ либо ответ потерян, а проверка не нашла ровно одну созданную задачу
- **THEN** чтение/назначение наблюдателей не выполняется, сохраняются существующие error/outcomeUnknown semantics и создание не повторяется

#### Scenario: Cancellation between steps
- **WHEN** Ctrl-C получен после подтверждённого создания, но до назначения наблюдателя
- **THEN** дальнейшие запросы прекращаются, CLI возвращает 130 с ID задачи и ledger, без обещания назначенного наблюдателя или отката

#### Scenario: Offline creation plan
- **WHEN** basic task:add --dry-run использует профиль с включённой автодобавкой
- **THEN** вывод показывает создание, чтение существующих наблюдателей и возможное назначение через AUDITORS с ссылкой на будущий ID, без secrets/API calls
- **AND** политика проверяет полный потенциальный план и ordinary advanced fields are checked locally; custom input has its explicitly declared schema read

#### Scenario: Tags and observer share one creation
- **WHEN** task:add receives --tag and an enabled default observer
- **THEN** the plan and execution contain create, TAGS write, AUDITORS read and union update; each step uses the same created task ID
- **AND** a failed tag write stops observer calls and retains the created task ID with skipped observer steps; a failed observer step retains the confirmed tag write
