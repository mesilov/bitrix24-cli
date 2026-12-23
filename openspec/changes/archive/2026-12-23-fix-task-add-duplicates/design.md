# Design

## Context

- `SdkApiTransport::call()` переводит исключения SDK в `Failure`. `outcomeUnknown=true` для записи ставится только для `Transport`/`Timeout` в цепочке исключений, `internal_server_error -` и отмены. Всё остальное падает в последнюю ветку `api-error` с `outcomeUnknown=false`.
- SDK 3.7.0 (`Core::call`):
  - на 5xx (кроме 503), где в JSON нет `error`, `ApiLevelErrorHandler::handle()` ничего не бросает, и `call()` возвращает `null`. Дальнейший `->getResponseData()` бросает `\Error`;
  - неизвестные `\Throwable` превращаются в `BaseException('unknown error - …')` без цепочки;
  - ошибка разбора ответа 200 превращается в `BaseException('api request error: …')`;
  - структурированные ошибки API превращаются в `BaseException('<code> - <description>')` или в специальные подклассы.
- `AddTaskHandler` создаёт задачу через `TaskGateway::add()` (REST 3.0) или `TaskUserFieldGateway::add()` (REST 1.0, режим `--user-fields`), затем выполняет теги и наблюдателя.
- В production `Clock` уже зарегистрирован (`SystemClock`), его можно подменить через `ApplicationFactory::create(..., clock: …)`. Порта для паузы нет.

## Goals / Non-Goals

**Goals:**

- Не выдавать неясный исход записи за отказ.
- После неизвестного исхода `tasks.task.add` дать агенту ответ «создана, вот ID», «не найдена» или «несколько кандидатов», не повторяя записи.

**Non-Goals:**

- Ключ идемпотентности, автоматическое удаление дублей, сверка других команд создания.

## Decisions

### Классификация в `SdkApiTransport`

В последней ветке для `effect !== 'read'` отказ считается доказанным, только если исключение — `Bitrix24\SDK\Core\Exceptions\BaseException` или подкласс, а сообщение не начинается с `unknown error -` или `api request error:`. `\Error`/`TypeError` от `null`-ответа, исключения HttpClient вне `Transport` и «неизвестные» сообщения SDK получают `outcomeUnknown=true` и текст «Bitrix24 did not confirm the write; inspect the resource before retrying.». Код ошибки остаётся `api-error`, чтобы не ломать существующих потребителей. Ветки валидации и прав не меняются, они срабатывают раньше.

Альтернатива: считать неизвестной любую ошибку записи. Отклонена: тогда структурированный отказ 400 (например, неверное поле) запускал бы сверку и прятал понятную ошибку.

### Сверка в `TaskCreationReconciler`

Новый сервис приложения `TaskCreationReconciler::reconcile(array $fields, bool $legacy, \DateTimeImmutable $startedAt, Failure $failure): int`:

- `startedAt` берётся из `Clock::now()` непосредственно перед `add()`, `createdFrom = startedAt − 120 s` с запасом на расхождение часов.
- Ожидаемые значения берутся из отправленных полей: REST 3.0 `title`/`creatorId`/`responsibleId`/`groupId` или REST 1.0 `TITLE`/`CREATED_BY`/`RESPONSIBLE_ID`/`GROUP_ID` в режиме `--user-fields`.
- Делается до двух попыток: `Pause::wait(2)` и `Pause::wait(3)` перед ними, `checkCancellation()` до и после паузы. Каждая попытка — `TaskGateway::page([], ['id','title','creatorId','responsibleId','groupId','created'], ['id' => 'DESC'], 0, 50)`.
- Совпадение: `title === ожидаемый`, целые `creatorId`/`responsibleId` равны, `groupId` равен ожидаемому или пуст/0 при отсутствии группы, `created` разбирается как ISO 8601 и `>= createdFrom`.
- Окно не покрыто, если строк 50 и самая старая создана не раньше `createdFrom`.
- Исходы:
  - одно совпадение — вернуть ID;
  - несколько — бросить `ambiguous` сразу;
  - ноль — следующая попытка;
  - после последней попытки — `not-found` или `incomplete`, если окно не покрыто;
  - `Failure` чтения — `failed`;
  - отмена — исходная ошибка с кодом 130 и `outcomeUnknown=true`.
- Отказ возвращается как новый `Failure` с кодом, exit-статусом и `outcomeUnknown=true` исходной ошибки. В нём сообщение с подсказкой и `details.reconciliation = {status, lookups, createdFrom, taskIds}`.

Альтернатива: искать через REST 1.0 с серверным фильтром `CREATED_BY`/`RESPONSIBLE_ID`/`>=CREATED_DATE`. Отклонена: маршрут недоступен при `strict-rest3`, и нужна отдельная сверка контракта фильтра. Новейшие 50 задач по `id DESC` покрывают окно в пару минут, а непокрытое окно честно отмечается как `incomplete`.

### Встраивание в `AddTaskHandler`

Вызов `add()` оборачивается: при `Failure` с `outcomeUnknown && exitStatus !== 130` вызывается сверка. Найденный ID идёт в тот же путь, что и подтверждённый: результат и ledger создаются так же, затем у шага `tasks.task.add` ставится статус `reconciled`, а в `meta.reconciliation` записывается `{status: 'found', taskId, lookups, createdFrom}`. Если есть теги или наблюдатель, они выполняются для найденного ID. `routes()` получает условный `Route('tasks.task.list', 3)`. Dry-run plan не меняется.

### Порт паузы

`Bitrix24\CLI\Application\Pause` с методом `wait(float $seconds): void`. `SystemPause` вызывает `usleep`; при асинхронных сигналах `usleep` прерывается, а флаг отмены проверяет вызывающий код. `ApplicationFactory`/`ContainerFactory` получают необязательный параметр `?Pause $pause`, чтобы тесты не ждали.

## Источники и границы проверки

- MCP документации Битрикс24 (`https://mcp-dev.bitrix24.tech/mcp`): `bitrix-method-details tasks.task.list`. Подтверждено: REST 3.0 принимает `select`, `filter` списком условий, `order` объектом `{id: 'ASC'}`, `pagination` `{page, limit, offset}` и возвращает `items`. Также подтверждены коды ошибок `BITRIX_REST_V3_EXCEPTION_*`. URL: https://apidocs.bitrix24.ru/api-reference/tasks/tasks-task-list.html.
- `bitrix-article-details «Поля задачи»` описывает поля REST 1.0, где дата создания в ISO 8601 (https://apidocs.bitrix24.ru/api-reference/tasks/fields.html). Отдельной страницы DTO REST 3.0 MCP не дал. Имена полей REST 3.0 `title`, `creatorId`, `responsibleId`, `groupId`, `created` и их выбор через `tasks.task.list` берутся из действующего контракта проекта (`FieldSchema::LIST_FIELDS`, `ResponseNormalizer::task`), который уже используется `task:list`.
- Поведение SDK 3.7.0 проверено по исходникам тега `3.7.0` (`src/Core/Core.php`, `src/Core/ApiLevelErrorHandler.php`, `src/Core/Response/Response.php`). На живом портале потеря ответа не воспроизводилась.

## Risks / Trade-offs

- Сверка добавляет до 5 секунд и два чтения только при неизвестном исходе.
- Совпадение по названию и участникам может найти настоящую задачу с тем же названием, созданную в окне 120 секунд до запуска. Тогда для неё будут выполнены теги или наблюдатель. Риск принят: в этом окне такое совпадение почти всегда и есть потерянная задача, а два совпадения дают `ambiguous`.
- Если задача станет видимой в списке позже 5 секунд, результат будет `not-found`, хотя задача есть. Подсказка в ошибке требует проверить `task:find` перед повтором.
