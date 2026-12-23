# cli-experience Specification

## Purpose

Определить удобный и предсказуемый интерфейс будущего b24cli CLI для работы человека в терминале и автоматизации. Референс — [Command Line Interface Guidelines](https://github.com/cli-guidelines/cli-guidelines/tree/697d6a29fc8c93d3981a755c0c7683507ad39c3e), проверенный 2026-10-09; конкретные имена, значения и коды ниже являются решениями проекта, а не дословными требованиями гайда. Эта спецификация не подтверждает наличие реализации.

## Requirements

### Requirement: Direct and consistent command structure
CLI SHALL использовать b24cli и Symfony имена task:<action>/task:<resource>:<action>. Добавление задачи SHALL называться task:add; имена отражают операцию без маппинга REST 1:1. Команда одной задачи SHALL принимать позиционный TASK_ID, связанные ID — флагами; task:list/find задают критерии флагами. Для пунктов SHALL использоваться task:checklist:item:<action>. Документация SHALL содержать полные имена; однозначные сокращения Symfony сохраняются.

#### Scenario: Task editing from the terminal
- **WHEN** пользователь вызывает `b24cli task:update 123 --title "Отчёт за октябрь"`
- **THEN** интерфейс адресует задачу 123 и явное изменение заголовка без необходимости использовать Make или JSON

#### Scenario: Two related entities
- **WHEN** пользователь вызывает `b24cli task:chat:update 123 --message 456 --text "Уточнение"`
- **THEN** идентификатор задачи и идентификатор сообщения различаются; проверка привязки сообщения к задаче обязательна

#### Scenario: Mistyped write command
- **WHEN** пользователь вводит неизвестное или неоднозначное имя команды записи
- **THEN** CLI завершает вызов с ошибкой использования и предлагает известное имя без выполнения записи

### Requirement: Discoverable help without remote operations
CLI SHALL поддерживать `-h`/`--help`, `b24cli help COMMAND`, `b24cli list [NAMESPACE]` и `--version`/`-V`. Справка SHALL показывать краткое назначение, примеры обычных действий, обязательные флаги, значения по умолчанию, ограничения и ссылку на документацию. Справка и версия SHALL работать без авторизации и запросов на портал. Корневой `--help`/`-h` SHALL показывать обзор b24cli с актуальным списком публичных команд и примерами работы с задачами вместо справки `list`.

#### Scenario: Root or group invocation
- **WHEN** пользователь вызывает `b24cli` либо `b24cli list task`
- **THEN** CLI выполняет встроенную list и показывает доступные команды целиком либо в namespace task, возвращает 0 и не выполняет удалённых операций

#### Scenario: Command help
- **WHEN** пользователь вызывает `b24cli task:update --help` или `b24cli help task:update`
- **THEN** оба вызова показывают одну справку с примерами изменения заголовка, ответственного и описания, без требования TASK_ID

#### Scenario: Examples precede advanced details
- **WHEN** пользователь открывает task:find --help или help обычной команды задач
- **THEN** после назначения SHALL идти обычные корректные примеры, затем сведения о флагах/defaults и advanced input/API ограничениях; пример task:find SHALL объединять --title с --group-id и --responsible, справка не выполняет portal requests

#### Scenario: Root application help
- **WHEN** пользователь вызывает `b24cli --help` или `b24cli -h` без имени команды и без настроенного подключения
- **THEN** оба вызова возвращают 0 и показывают одинаковый обзор: назначение b24cli для работы с Битрикс24, синтаксис вызова приложения, актуальный список всех зарегистрированных публичных команд с краткими описаниями, глобальные опции, примеры создания (`task:add` с обязательными полями и `--dry-run`), просмотра (`task:show`) и поиска (`task:find`) задач, способы получить командную справку и ссылку на документацию; вывод не подменяется справкой list, не содержит шаблонного примера `list test`, не выполняет примеры, не требует credentials и не обращается к порталу

#### Scenario: Root command list remains current
- **WHEN** в проверяемой версии добавлена или удалена публичная команда
- **THEN** список в корневом `--help` SHALL соответствовать фактически доступным публичным командам `b24cli list`, включая стандартные команды; планируемые и недоступные команды SHALL не включаться

#### Scenario: Explicit list help
- **WHEN** пользователь вызывает `b24cli list --help` или `b24cli help list`
- **THEN** оба вызова показывают справку именно list с её аргументом namespace и опциями, возвращают 0 и не выполняют удалённых операций; обзор приложения не подменяет эту командную справку

#### Scenario: Task creation help remains command specific
- **WHEN** пользователь вызывает `b24cli task:add --help` или `b24cli help task:add`
- **THEN** оба вызова показывают справку создания задачи с назначением, примерами и опциями task:add без требования обязательных полей, возвращают 0 и не выполняют API-запросов; корневой обзор не подменяет справку команды

### Requirement: Convenient and explicit task field updates
CLI SHALL предоставлять `--title`, `--creator`, `--responsible`, `--group-id`, `--deadline`, `--description` и `--description-file` для создания и применимые флаги для изменения. `task:update` SHALL принимать хотя бы одно явное изменение и отправлять только заданные поля. `task:assign` SHALL изменять только responsibleId; остальные флаги SHALL отображаться на документированные writable REST3 поля.

#### Scenario: Basic task creation
- **WHEN** пользователь задаёт title, creator и responsible флагами команды task:add
- **THEN** CLI формирует title, creatorId и responsibleId; отсутствующие обязательные значения приводят к ошибке до записи, без молчаливого выбора сотрудника

#### Scenario: Several ordinary changes
- **WHEN** пользователь вызывает `b24cli task:update 123 --title "Отчёт" --responsible 84 --description "Добавить сравнение"`
- **THEN** CLI изменяет три заданных поля одним update-запросом и не отправляет значения остальных полей

#### Scenario: Empty and omitted description
- **WHEN** пользователь явно передаёт `--description ""` либо не передаёт описание
- **THEN** первый вызов задаёт пустое описание, а второй сохраняет существующее; пустой заголовок отклоняется

### Requirement: Explicit file and structured input
CLI SHALL различать литеральный текст, JSON в --fields и файл JSON в --fields-file. Текстовые и JSON файловые флаги SHALL принимать PATH или '-' для stdin. CLI SHALL проверять формат и доступность ввода до записи.

#### Scenario: Description from a file or pipe
- **WHEN** пользователь задаёт `--description-file brief.md` либо передаёт текст в pipe и задаёт `--description-file -`
- **THEN** CLI использует содержимое выбранного источника как описание; одновременный `--description` отклоняется

#### Scenario: Advanced update input
- **WHEN** пользователь передаёт `--fields '{"title":"Отчёт"}'`, `--fields-file changes.json` либо `--fields-file -` с JSON в stdin
- **THEN** CLI принимает один JSON object; неизвестные/read-only поля, конфликтующие источники и gated status changes отклоняются до записи

#### Scenario: Terminal is not a file payload
- **WHEN** файловый флаг содержит `-`, но stdin является терминалом, либо два файловых флага требуют stdin
- **THEN** CLI немедленно завершает вызов с ошибкой использования и объясняет способ передать файл или pipe

#### Scenario: Local binary attachment input
- **WHEN** task:file:attach получает --file PATH либо --file -
- **THEN** обычный локальный файл проверяется по task-file-upload; `-` отклоняется с usage-error/exit2 без чтения stdin/credentials/API, текстовые и JSON файловые флаги сохраняют собственный stdin режим

### Requirement: Binary attachment input restrictions
Бинарный task:file:attach --file SHALL принимать только локальный PATH с ограничениями task-file-upload, без stdin '-'.

#### Scenario: Reject stdin as a binary attachment
- **WHEN** task:file:attach получает --file -
- **THEN** CLI отклоняет бинарный stdin по task-file-upload; текстовые и JSON файловые флаги сохраняют свой stdin режим.

### Requirement: Advanced field input is a separate mode
--fields и --fields-file SHALL быть отдельным advanced режимом без смешивания с флагами редактирования полей.

#### Scenario: Advanced input cannot mix edit flags
- **WHEN** пользователь передаёт advanced JSON вместе с флагами редактирования полей
- **THEN** CLI отклоняет смешанный режим до записи; advanced input принимает один JSON object по существующему контракту.

### Requirement: Explicit stdin ownership
CLI SHALL не читать stdin неявно и не разрешать два потребителя stdin. '-' для текстового или JSON файлового ввода SHALL требовать redirected stdin, а не терминал.

#### Scenario: A single explicit stdin consumer
- **WHEN** файловый флаг содержит '-' при terminal stdin либо два файловых флага требуют stdin
- **THEN** CLI немедленно завершает вызов с usage error и объясняет явный файл или pipe; без '-' stdin не читается неявно.

### Requirement: Human output and composable structured output
При обычной verbosity CLI SHALL выводить компактные карточки или таблицы для человека; --quiet/--silent подавляют вывод по нативным правилам Symfony. `--plain` SHALL давать стабильный текст без оформления, `--json` — один JSON object с data, meta и error; meta SHALL содержать schemaVersion. Результат SHALL идти в stdout, диагностика и progress — в stderr. `--json` и `--plain` SHALL исключать друг друга.

#### Scenario: Successful ordinary edit
- **WHEN** пользователь успешно изменяет задачу без флагов формата
- **THEN** stdout кратко сообщает ID задачи и изменённые поля; API payload и debug trace не выводятся по умолчанию

#### Scenario: JSON in a pipeline
- **WHEN** пользователь вызывает команду с `--json` и передаёт stdout в jq
- **THEN** stdout содержит только валидный JSON object, включая empty result; progress и пояснения не нарушают JSON

#### Scenario: Plain list output
- **WHEN** пользователь вызывает список с `--plain`
- **THEN** вывод содержит стабильные TSV columns без заголовка и по одной строке на запись; tabs/newlines в значениях экранируются, порядок и поля описаны в справке

#### Scenario: Ordered task card without rendering requests
- **WHEN** пользователь читает task:show TASK_ID в human режиме
- **THEN** карточка SHALL показывать доступные данные в порядке title/ID, status, responsible/project/deadline, description и link; неизвестные selected поля сохраняются после основных данных. Имя SHALL показываться с ID только при наличии в полученном результате, иначе ID; оформление не вызывает API и не выбирает незапрошенные relations

#### Scenario: Long Unicode text and terminal controls
- **WHEN** human карточка или таблица содержит длинное русское описание, заголовок, markup либо управляющие символы в узком терминале
- **THEN** CLI SHALL переносить текст по доступной ширине, сохранять читаемость Unicode, показывать markup как данные и обезвреживать управляющие последовательности; non-TTY/NO_COLOR/TERM=dumb/--no-ansi не содержат ANSI, native quiet/silent сохраняются

#### Scenario: Stable machine formats after presentation changes
- **WHEN** пользователь повторяет существующие вызовы task:show/list/find в --plain или --json
- **THEN** CLI SHALL сохранять schemaVersion 1, data/meta/error и текущие формы данных/TSV columns; human пояснения не добавляются в stdout machine форматов, а обязательная plain диагностика полноты идёт в stderr

### Requirement: Explicit filtering and completeness of lists
Без новых временных флагов списки SHALL передавать на сервер id, а при task-v3 также группу, исполнителя, постановщика и документированный статус через REST1 tasks.task.list; остальные условия SHALL проверяться локально. Маршрут SHALL выбираться до запросов и показываться в meta. --limit ограничивает результат, --all снимает этот предел, --max-scan ограничивает просмотр. CLI SHALL сообщать scope, scanned и полноту; cap, ошибка страницы или недостающие данные SHALL означать partial.

#### Scenario: Responsible or project filter
- **WHEN** пользователь задаёт `task:list --responsible 42 --group-id 7` без новых временных флагов при task-v3
- **THEN** CLI отправляет REST1 tasks.task.list с filter GROUP_ID=7 и RESPONSIBLE_ID=42, просматривает только серверную выборку в scan budget, не вызывает REST3 tasks.task.list и tasks.task.get для проверки группы; meta.listRoute содержит apiVersion 1.0 и serverFilter [groupId, responsibleId]

#### Scenario: Large portal with a small project
- **WHEN** на портале больше 10000 видимых задач, а в группе 1096 их три и ни в одной текущий пользователь не ответственный
- **THEN** `task:list --role responsible --group-id 1096 --all` возвращает data.items=[], complete=true и exit 0 после серверной выборки, а не scan-budget-exhausted

#### Scenario: Unsupported fields keep the local route
- **WHEN** серверные условия сочетаются с --select, --order или --where по полю, которого нет в REST1 списке
- **THEN** CLI до запросов выбирает REST3 маршрут с локальной фильтрацией текущей семантики и указывает его в meta.listRoute с причиной; маршрут не меняется после ошибки запроса

#### Scenario: Remaining local predicates on the server route
- **WHEN** серверные условия сочетаются с --due-before, --title (task:find), --status declined или другими поддерживаемыми полями --where
- **THEN** эти условия проверяются локально по строкам серверной выборки через AND; формы data.items, TSV колонки и значения status/groupId/responsibleId совпадают с REST3 маршрутом

#### Scenario: Status filtered by the server
- **WHEN** `task:list --status in_progress` или where status со значением pending, in_progress, supposedly_completed, completed либо deferred выполняется без новых временных флагов при task-v3
- **THEN** CLI отправляет REST1 tasks.task.list с filter REAL_STATUS равным коду 2, 3, 4, 5 или 6 соответственно, не вызывает REST3 tasks.task.list; meta.listRoute содержит apiVersion 1.0 и serverFilter со status; статус каждой строки дополнительно проверяется локально, и строка с другим или неизвестным статусом не добавляется к совпадениям

#### Scenario: Undocumented status value stays local
- **WHEN** запрошен --status declined без других серверных условий при task-v3
- **THEN** REAL_STATUS не отправляется, CLI выбирает REST3 маршрут с локальной проверкой статуса и reason no-server-predicate; вместе с другими серверными условиями declined проверяется локально на REST1 маршруте

#### Scenario: Strict policy keeps local filtering
- **WHEN** `task:list --responsible 42 --group-id 7` выполняется при strict-rest3
- **THEN** CLI сохраняет REST3 маршрут с локальной фильтрацией и scan budget, meta.listRoute показывает apiVersion 3.0 без серверных условий кроме id; policy-denied не возвращается

#### Scenario: Scan cap reached
- **WHEN** просмотр прекращён из-за --max-scan до исчерпания доступных страниц
- **THEN** CLI возвращает partial с кодом 3, сохраняет полученные данные, указывает scanned count и причину в обычном, plain и JSON режимах

#### Scenario: Empty complete result
- **WHEN** полная разрешённая выборка не содержит совпадений
- **THEN** CLI возвращает 0, пустые данные и complete=true; пустой результат не считается ошибкой

#### Scenario: Fresh tasks are scanned first
- **WHEN** task:list запускается без --order и новых временных флагов на портале с более чем 10000 задач
- **THEN** сервер получает order {"id":"DESC"} на выбранном маршруте; новые задачи просматриваются первыми, вывод сохраняет порядок страниц; без группы, исполнителя и постановщика --id остаётся единственным серверным фильтром

#### Scenario: Explicit list order
- **WHEN** task:list получает повторяемый --order title:asc --order id:desc без новых временных флагов
- **THEN** указанный порядок передаётся выбранному маршруту без замены на default; если id не указан, добавляется id ASC для устойчивого порядка

#### Scenario: Incomplete duplicate check diagnostics
- **WHEN** task:list либо task:find исчерпывает --max-scan, в том числе без совпадений
- **THEN** JSON содержит meta.complete=false, reason=scan-budget-exhausted, scanned и фактический meta.order; error.code=partial-result и exit3 сохраняются; диагностика во всех форматах содержит причину, scanned, order и совет увеличить --max-scan; task:find предупреждает, что неполный поиск не доказывает отсутствие дублей, а task:list — что он не доказывает отсутствие подходящих задач; --all не снимает budget

#### Scenario: Explicit deadline route
- **WHEN** task:list получает --deadline-window или --overdue
- **THEN** выбирается заранее объявленный REST1 tasks.task.list с серверными границами DEADLINE по task-deadline-windows и теми же серверными условиями группы, исполнителя, постановщика и статуса, что и без временных флагов; metadata показывает маршрут, интервал и meta.listRoute с apiVersion 1.0 и serverFilter; strict-rest3 запрещает его до запросов; limit/all/max-scan/partial продолжают действовать

#### Scenario: Visible complete scan with limited output
- **WHEN** task:list или task:find завершила обход видимой выборки, но returned меньше matched из-за --limit
- **THEN** human вывод SHALL явно показывать scope, returned, matched, scanned, complete=true и limitApplied=true; код остаётся 0, ограничение вывода не называется неполным обходом, размер проекта не выдумывается

#### Scenario: Readable partial explanation and next step
- **WHEN** scan cap, page failure, missing predicate data или отсутствие progress прервали task:list/find
- **THEN** CLI SHALL сохранить полученные записи и exit 3, human/plain диагностика SHALL назвать причину и следующий шаг: увеличить --max-scan для cap, повторить чтение для page failure либо проверить данные/доступ для отсутствующих полей; --all не обещает снять scan cap

#### Scenario: Complete empty selection explained to a person
- **WHEN** complete=true и matched=0 в human task:list/find
- **THEN** CLI SHALL сообщить об отсутствии совпадений в scope подключения, показать counters и вернуть 0; JSON data.items остаётся [], plain stdout не содержит поясняющей строки

#### Scenario: Failure boundaries and current partial reasons
- **WHEN** task:list/find получает ошибку первой страницы, Ctrl-C либо после чтения части выборки page-error/role-read-error/missing-id/missing-predicate-field/pagination-no-progress
- **THEN** CLI SHALL сохранять execution error/exit1 для первой страницы и interrupted/exit130 для Ctrl-C; остальные неполные результаты SHALL сохранять exit3, scope/counters/order, доступные данные и конкретный следующий шаг по причине; неполная выборка не доказывает отсутствие дублей

#### Scenario: Completeness summaries obey streams and verbosity
- **WHEN** task:list/find выводит summary в human/plain/JSON при обычной verbosity, --quiet или --silent
- **THEN** human SHALL показывать summary рядом с таблицей, plain SHALL сохранять только TSV в stdout и отправлять summary в stderr, JSON SHALL сохранять один envelope без декоративных строк; --quiet SHALL подавлять обычные summaries/stdout, сохранять существенную partial диагностику в stderr, --silent SHALL подавлять весь вывод при неизменном exit status

### Requirement: Actionable errors and stable exit status
CLI SHALL возвращать 0 при успехе, 1 при ошибке выполнения, 2 при неверном вводе, 3 при частичном результате, 4 при недоступном gated действии или запрещённой API политике, 130 при Ctrl-C. Ошибка SHALL объяснять действие, причину и возможное исправление без секретов. В JSON режиме error SHALL иметь стабильный code; новые коды не SHALL менять значение существующих.

#### Scenario: Missing required flag
- **WHEN** вызов task:add не содержит --responsible
- **THEN** CLI возвращает 2, называет отсутствующий флаг и показывает корректный пример без создания задачи

#### Scenario: Gated lifecycle action
- **WHEN** действие complete не прошло проверку semantics либо выбранная API политика запрещает IM route
- **THEN** CLI возвращает 4, объясняет ограничение и не выполняет fallback; --force не отменяет gate

#### Scenario: Permission or transport failure
- **WHEN** сервер отказывает в правах либо запрос завершается ошибкой
- **THEN** CLI возвращает 1, указывает операцию и безопасный следующий шаг; webhook/token и stack trace не попадают в обычный вывод

#### Scenario: Safe concrete parser error
- **WHEN** пользователь вызывает task:find --titel договор либо задаёт отсутствующий/конфликтующий аргумент
- **THEN** CLI SHALL вернуть usage-error/exit 2 до подключения, назвать безопасное имя неверного или нужного флага/аргумента и корректный пример; если доступна однозначная suggestion, она SHALL быть подсказкой без автоматического выполнения

#### Scenario: Sensitive argument values are not echoed
- **WHEN** argv ошибочного вызова содержит webhook URL, token или произвольный текст с секретом
- **THEN** CLI SHALL строить диагностику из безопасных имён, категорий и известных примеров, без raw argv/секретных значений/stack trace; JSON сохраняет code usage-error, остальные error codes и exit status не переопределяются

### Requirement: Controlled remote deletion and dry run
Удаление удалённого объекта SHALL требовать явного подтверждения в TTY либо --force без диалога. --force SHALL отменять только подтверждение, сохраняя validation, права и API gates. Команды записи SHALL поддерживать --dry-run: показать цель, поля и шаги без mutating requests; неизбранный provider или недоказанный маршрут SHALL оставаться gated и в dry-run.

#### Scenario: Deletion in automation
- **WHEN** пользователь вызывает `task:delete 123 --no-interaction` без --force
- **THEN** CLI возвращает 2 до записи и предлагает --dry-run для проверки или --force для явно выбранного удаления

#### Scenario: Ordinary edit
- **WHEN** пользователь явно меняет title, responsible или description
- **THEN** дополнительное подтверждение не требуется, если команда не удаляет объект и не добавляет неявных разрушительных действий

#### Scenario: Preview of an update
- **WHEN** пользователь задаёт `task:update 123 --title "Отчёт" --dry-run`
- **THEN** CLI показывает задачу, изменение и предполагаемый REST3 route; проверочные чтения допустимы и обозначены, запись не выполняется и server acceptance не заявляется

### Requirement: Predictable noninteractive and terminal behavior
CLI SHALL поддерживать нативные --no-interaction/-n без prompts, pager и иных интерактивных элементов. Диалоги допустимы только при интерактивном stdin; при отсутствии обязательного ввода CLI SHALL возвращать ошибку с нужным флагом. --no-ansi, непустой NO_COLOR, TERM=dumb и non-TTY SHALL отключать оформление соответствующего потока; JSON/plain SHALL всегда выводиться без ANSI и animations.

#### Scenario: CI invocation
- **WHEN** команда запущена с --no-interaction, redirected stdin/stdout и NO_COLOR=1
- **THEN** CLI не ждёт диалога, не запускает pager и не печатает ANSI sequences; все необходимые данные передаются флагами

#### Scenario: Quiet structured output
- **WHEN** пользователь задаёт --quiet вместе с --json
- **THEN** CLI подавляет progress и обычный stdout, включая JSON data, по нативным правилам --quiet; существенные ошибки остаются в stderr и код завершения сохраняется. Для получения JSON пользователь убирает --quiet

### Requirement: Bounded requests and honest recovery
CLI SHALL поддерживать --timeout с конечным документированным default, реагировать на Ctrl-C и прекращать новые шаги. При неизвестном результате записи CLI SHALL сообщать неопределённость и способ сверить состояние без автоматического повторения create/send/add. Для неатомарных сценариев CLI SHALL показывать выполненные и невыполненные шаги и возвращать partial при частичном выполнении.

#### Scenario: Response lost after task add
- **WHEN** соединение оборвалось после отправки task:add и результат сервера неизвестен
- **THEN** CLI сам проверяет чтениями, создана ли задача; повторное создание не выполняется автоматически
- **AND** если найдена ровно одна созданная задача, CLI возвращает её как результат с признаком сверки, иначе возвращает ошибку с признаком outcomeUnknown, результатом проверки и способом сверить состояние

#### Scenario: Cancellation between workflow steps
- **WHEN** пользователь нажимает Ctrl-C после первого шага согласования, но до применения полей
- **THEN** CLI прекращает новые запросы, возвращает 130 и сообщает подтверждённые шаги и неопределённые результаты без обещания отката

### Requirement: Consistent global options and protected credentials
Общие флаги SHALL иметь одинаковые имена и значение во всех подкомандах и поддерживаться до либо после имени команды. Нечувствительные invocation flags SHALL иметь приоритет над явным config, environment и defaults. Секреты подключения не SHALL передаваться непосредственно в аргументах или выводиться в диагностике; механизм auth/storage определяется отдельно.

#### Scenario: Global option placement
- **WHEN** пользователь задаёт `b24cli --json task:show 123` либо `b24cli task:show 123 --json`
- **THEN** формат и поведение обоих вызовов совпадают

#### Scenario: Safe diagnostic information
- **WHEN** пользователь получает ошибку подключения или включает --verbose
- **THEN** CLI маскирует credentials и секретные части URL; поддержка --verbose не разрешает их раскрытие

### Requirement: Distinct checklist and item operations
CLI SHALL разделять task:checklist:add/list для корневых чек-листов и task:checklist:item:add/list/update/complete/renew/delete для пунктов. Создание пункта SHALL требовать --checklist; optional --parent SHALL принадлежать выбранному корню. CLI SHALL проверять принадлежность ID задаче и различать корень/пункт до записи. Согласование имён не SHALL отменять API gates.

#### Scenario: Create a checklist root
- **WHEN** пользователь задаёт task:checklist:add TASK_ID --title TEXT и маршрут допущен политикой
- **THEN** CLI создаёт отдельный корневой чек-лист с указанным названием, возвращает его ID и не добавляет пункт в существующий чек-лист

#### Scenario: Add an item to a selected checklist
- **WHEN** пользователь задаёт item:add TASK_ID --checklist CHECKLIST_ID --title TEXT с optional --parent ITEM_ID
- **THEN** пункт создаётся только внутри выбранного чек-листа; отсутствующий/чужой корень или parent не допускает запись и не приводит к неявному созданию другого чек-листа

#### Scenario: List roots and list items
- **WHEN** пользователь вызывает task:checklist:list TASK_ID либо task:checklist:item:list TASK_ID --checklist CHECKLIST_ID
- **THEN** первый вызов показывает корни задачи, второй — дочерние пункты выбранного корня, включая вложенные, с ID и PARENT_ID; пункты других чек-листов не смешиваются

#### Scenario: Edit a checklist item
- **WHEN** пользователь вызывает item:update/complete/renew/delete с --item ITEM_ID
- **THEN** проверяется пункт выбранной задачи; корневой ID не допускается. Update меняет только непустой title; delete сохраняет подтверждение и права, --force не отменяет gates

### Requirement: Bounded task search by title
MVP SHALL включать task:find --title TEXT: буквальная подстрока только title без регистра Unicode, trim запроса; пустой запрос отклоняется до API call. Результат SHALL всегда быть списком: таблица ID/TITLE, plain TSV id/title или JSON data.items array. Поиск SHALL соблюдать scan budget и limit/all/partial; scope, scanned/matched/returned counts, limitApplied и полнота показываются явно. Description/chat и wildcard/regex/fuzzy не SHALL участвовать.

#### Scenario: Find tasks by a title fragment
- **WHEN** пользователь вызывает b24cli task:find --title "ДОГОВОР"
- **THEN** CLI находит заголовок "Согласовать договор" и другие совпадения без учёта регистра; совпадение только в description не включает задачу, порядок обхода и результата по умолчанию — id DESC

#### Scenario: Literal title query and empty query
- **WHEN** пользователь передаёт --title "*договор*" либо пустой/пробельный --title
- **THEN** в первом случае звёздочки ищутся буквально; во втором CLI возвращает usage exit2 до запроса, не превращая поиск в выборку всех задач

#### Scenario: Search across pages within a scan budget
- **WHEN** совпадение находится после первой страницы либо исчерпан --max-scan до окончания доступной выборки
- **THEN** поиск просматривает следующие страницы в пределах budget; cap/ошибка/нет title дают partial exit3, complete=false и причину. --all не снимает scan cap; серверный title filter и legacy fallback не используются

#### Scenario: Complete empty title search and limited output
- **WHEN** просмотр всех доступных страниц не дал совпадений либо совпадений больше output limit
- **THEN** пустой complete результат возвращает exit0; при лимите CLI различает полную проверку видимой выборки и сокращённый вывод через matched/returned counts и limitApplied; прав сверх подключения не обещает

#### Scenario: Title search always returns a list
- **WHEN** task:find находит ноль, одну или несколько задач и пользователь выбирает обычный, --plain или --json формат
- **THEN** результат остаётся списком: обычная таблица ID/TITLE, plain TSV id/title без заголовка либо JSON data.items с массивом объектов id/title; при отсутствии совпадений массив пуст, а единственное совпадение не превращается в карточку или автоматически открытую задачу

#### Scenario: Fresh group task within a small scan budget
- **WHEN** без новых временных флагов среди более 10000 видимых задач самая новая задача содержит буквальный Unicode фрагмент title и относится к выбранной --group-id
- **THEN** task:find видит её на первой странице id DESC и возвращает её даже с малым --max-scan; groupId/title фильтруются локально, неполный обход сохраняет complete=false и exit3

#### Scenario: Explicit search order
- **WHEN** task:find без новых временных флагов получает повторяемый --order FIELD:asc|desc
- **THEN** поддерживается тот же allowlist и id ASC tie-breaker, что в task:list; порядок выдачи совпадает с порядком обхода, неподдерживаемое поле/направление отклоняется до API

#### Scenario: Search inside a deadline window
- **WHEN** task:find --title TEXT получает --deadline-window или --overdue
- **THEN** серверный интервал выбирается через явный REST1 маршрут по task-deadline-windows; title по-прежнему проверяется локально как буквальная Unicode подстрока, без серверного wildcard; id/title output и partial сохраняются; это объявленный маршрут, не legacy fallback

#### Scenario: Title and convenient filters compose with AND
- **WHEN** пользователь вызывает task:find --title "договор" --group-id 7 --responsible 42 либо добавляет --status/--due-before/повторяемый --id
- **THEN** CLI SHALL принять фильтры с validation и семантикой task:list и вернуть только задачи, удовлетворяющие title и всем критериям; --id использует документированный серверный id filter, остальные unsupported server predicates проверяются локально на всех просмотренных страницах

#### Scenario: Advanced search filters preserve conflicts and explicit stdin
- **WHEN** task:find объединяет --title с --where JSON либо --where-file PATH/- или пользователь смешивает where с convenient predicate flags
- **THEN** title SHALL применяться через AND с валидированными equality predicates; conflicting where/convenient flags и несколько stdin consumers SHALL дать usage-error/exit 2 без API, файл/stdin не читаются неявно

#### Scenario: Predicate fields do not change search result shape
- **WHEN** combined search выбирает дополнительные поля для проверки groupId/responsibleId/status/deadline, а поле отсутствует либо совпадение находится после первой страницы
- **THEN** CLI SHALL проверить следующие страницы в budget, отсутствие обязательного predicate field SHALL означать partial/exit 3; результат SHALL оставаться id/title array в JSON, двумя TSV columns или таблицей ID/TITLE, без auto-select и новых API routes

#### Scenario: Combined search preserves role and order
- **WHEN** task:find получает --title "договор" --group-id 7 --responsible 42 --role responsible --order title:asc либо --where-file filters.json --role auditor --order id:desc
- **THEN** CLI SHALL применять title, ID/where/ordinary predicates и выбранную роль через AND на всех страницах, сохранять явную сортировку и id ASC tie-breaker при отсутствии id; role identity, metadata, права и API policy SHALL соответствовать task-role-filtering, дополнительные predicate поля не попадают в id/title output

#### Scenario: Participant role reads remain explicit
- **WHEN** combined task:find запускается без --role, с responsible/creator либо с accomplice/auditor при strict-rest3
- **THEN** отсутствие роли SHALL не добавлять чтение current user/участников; responsible/creator SHALL сохранять REST3 list и identity выбранного подключения; accomplice/auditor SHALL сохранять заранее выбранное REST1 чтение участников при разрешённой политике и exit4 до API при strict-rest3, без скрытого fallback или новых routes

#### Scenario: Existing option and default contracts survive combined search
- **WHEN** task:find использует новые фильтры без --order/--limit/--max-scan, повторяемый --id либо неподдерживаемый --project
- **THEN** CLI SHALL сохранять id DESC, limit 50 и max-scan 10000; --id SHALL задавать server ID selection и scope explicit-task-ids, остальные вызовы сохраняют scope tasks-visible-to-connection; --project SHALL давать usage-error/exit2 без alias и API, --group-id остаётся единственным group option

### Requirement: Consistent group identifier option
The CLI SHALL use --group-id as the only explicit group identifier option in every command that provides one. JSON and REST 3.0 fields and filters MUST remain groupId. The old --project option MUST be rejected with usage-error/exit 2 before API requests, without alias or fallback. Current help, completion and examples MUST present --group-id; migration notes MUST explain the replacement.

#### Scenario: Create or update with groupId
- **WHEN** task:add or task:update receives --group-id 42
- **THEN** its fields contain groupId 42 and existing positive integer validation and REST route semantics are preserved

#### Scenario: Group identifier list filter
- **WHEN** task:list receives --group-id 42
- **THEN** the list uses the existing groupId filter with unchanged selection, scan budget and completeness semantics

#### Scenario: Removed project option
- **WHEN** a command previously supporting --project receives --project alone or with --group-id
- **THEN** it returns usage-error/exit 2 before any API request without processing the old flag as an alias

#### Scenario: Invalid or absent group identifier
- **WHEN** --group-id is empty, nonnumeric, zero or negative, or is absent
- **THEN** invalid supplied values produce usage-error before API; absence preserves existing behavior without injecting a group field or filter

#### Scenario: Structured input compatibility
- **WHEN** advanced --fields or --fields-file contains groupId, or task:list uses a JSON groupId filter
- **THEN** existing validation, payloads and filtering remain unchanged
- **AND** mixing advanced JSON and ordinary field flags remains rejected; task:find keeps its existing title search when --group-id is omitted

### Requirement: Group-scoped title search
The CLI SHALL accept task:find --group-id as a positive integer and combine a local groupId filter for queries without new temporal options with the existing Unicode case-insensitive title substring search. Omitting the option MUST preserve existing behavior. The search MUST retain id/title output, scan budget, limit/all, visible-task scope and partial exit 3; groupId MUST NOT be sent as a REST3 server filter.

#### Scenario: Search only the selected group
- **WHEN** task:find --title "договор" --group-id 42 without new temporal options scans tasks from multiple groups
- **THEN** it returns only matching titles from groupId 42, selecting groupId locally while preserving id/title output

#### Scenario: Search without a group filter
- **WHEN** task:find receives a title without --group-id or new temporal options
- **THEN** it searches all visible tasks within the existing scan budget

#### Scenario: Invalid search group identifier
- **WHEN** task:find receives an empty, nonnumeric, zero or negative --group-id
- **THEN** it returns usage-error/exit 2 before any API request

#### Scenario: Search limits and incomplete scan
- **WHEN** a group-scoped search uses --limit, --all or reaches --max-scan before all pages are scanned
- **THEN** output limits and scan budgets remain independent and an incomplete scan returns partial/exit 3 with scanned count and reason

#### Scenario: Temporal group scope
- **WHEN** task:find --title TEXT --group-id 42 получает новый временной флаг
- **THEN** явный REST1 маршрут получает GROUP_ID=42 и диапазон DEADLINE; REST3 groupId filter не отправляется; результат нормализуется в public CLI contract

### Requirement: Application information without remote operations
CLI SHALL поддерживать корневой `b24cli --about`: назначение приложения, фактическая версия запущенной сборки, автор, лицензия и ссылки на репозитории приложения и скилла. Версия SHALL совпадать с `--version`; автор и лицензия SHALL соответствовать метаданным проекта. Вызов SHALL возвращать 0 без настроенного подключения, авторизации, записи конфигурации и запросов к порталу. Флаг SHALL быть указан в общей справке.

#### Scenario: Application information without a connection
- **WHEN** пользователь вызывает `b24cli --about` без настроенного подключения
- **THEN** CLI возвращает 0 и показывает назначение b24cli, версию, автора Maksim Mesilov, лицензию `bitrix24-cli-license` с указанием основы BSD-3-Clause, ссылки `https://github.com/mesilov/bitrix24-cli` и `https://github.com/mesilov/bitrix24-cli-skill`; credentials не читаются, конфигурация не изменяется, API-запросы не выполняются, ссылки автоматически не открываются

#### Scenario: Build identity remains consistent
- **WHEN** пользователь последовательно вызывает `b24cli --version` и `b24cli --about` в одной релизной или dev сборке
- **THEN** версия в обоих выводах одинакова и соответствует фактической сборке; планируемый номер будущего релиза не подставляется в about

#### Scenario: About is discoverable
- **WHEN** пользователь вызывает корневой `b24cli --help` или `b24cli -h`
- **THEN** общая справка содержит `--about` с кратким пояснением, что флаг показывает сведения о приложении

### Requirement: Russian user-facing CLI help
The CLI SHALL render all user-facing help in Russian: headings, command purposes, argument and option descriptions, default/repeatability annotations, examples and limitations. This covers root help and every public command, including `completion`, `help` and `list`. Exact command, flag, argument, API/JSON identifiers, enum values, URLs, author and license names SHALL retain their spelling.

#### Scenario: Root overview uses Russian prose
- **WHEN** a user invokes `b24cli --help` or `b24cli -h`
- **THEN** the overview, headings, explanatory usage placeholders, global option descriptions and example explanations are in Russian
- **AND** executable examples retain valid CLI syntax

#### Scenario: Every public command supports both Russian help forms
- **WHEN** a user invokes `b24cli COMMAND --help` or `b24cli help COMMAND` for any registered public command
- **THEN** its purpose, usage headings, argument/option descriptions, default/repeatability annotations and help explanations are in Russian
- **AND** builtin commands and commands outside the task namespace follow the same language contract
- **AND** command-specific help retains its own scope, including help for `list`

#### Scenario: Human metadata in supported help formats is localized
- **WHEN** a user requests a supported non-text help format for a public command
- **THEN** human descriptions use the same Russian command metadata
- **AND** format schemas, field names and identifiers are preserved

#### Scenario: Help localization preserves offline behavior and completion scripts
- **WHEN** a user requests help without credentials or generates a supported shell completion script
- **THEN** help remains available without remote calls or configuration writes
- **AND** exit status, ANSI/non-TTY behavior and quiet/silent semantics are preserved
- **AND** completion emits valid shell code with unchanged command and option names

### Requirement: One common command group in the root overview
The root help SHALL group the current registered public command catalog before rendering it. It SHALL show exactly one group named «Общие», containing `completion`, `help`, `list` and any other public command without a namespace. «Общие» SHALL precede alphabetically ordered namespace groups; commands within each group SHALL be sorted by name. Hidden commands SHALL be excluded and each visible command and group SHALL appear once.

#### Scenario: Standard commands are displayed together
- **WHEN** a user invokes root help with the standard command catalog
- **THEN** `completion`, `help` and `list` appear together under the single heading «Общие»
- **AND** namespace groups follow without reopening «Общие»

#### Scenario: Additional public and hidden commands are registered
- **WHEN** root help runs after registering another public unnamespaced command, namespace commands and a hidden command
- **THEN** the public unnamespaced command joins «Общие» and namespace commands join their corresponding groups
- **AND** groups and commands follow the specified order without duplicates
- **AND** the hidden command is absent

### Requirement: Visible local scan in stderr
Когда task:list или task:find обходит видимые задачи по REST3 маршруту без явного --id, CLI SHALL до первого запроса сообщить в stderr о локальном обходе, его причине и бюджете --max-scan, а во время обхода SHALL сообщать число просмотренных задач. Сообщения MUST NOT попадать в stdout и MUST NOT менять JSON-конверт.

#### Scenario: Warning before a local scan
- **WHEN** `task:list --status declined --limit 5` выполняется без других серверных условий при task-v3
- **THEN** stderr до первого запроса содержит строку о локальном обходе с причиной no-server-predicate, бюджетом 10000 и советом добавить серверный критерий (--group-id, --responsible, --role responsible|creator, --status или временное окно); stdout содержит только результат

#### Scenario: Progress during a long local scan
- **WHEN** локальный обход просматривает больше 1000 задач
- **THEN** stderr получает строку прогресса после каждых 1000 просмотренных задач с числом просмотренных задач, совпадений и бюджетом; итоговые meta.scanned и meta.matched не меняются

#### Scenario: No warning on the server route or for explicit IDs
- **WHEN** команда идёт серверным маршрутом REST1 либо REST3 выборка ограничена явным --id
- **THEN** предупреждение и прогресс локального обхода не выводятся

#### Scenario: Quiet and silent modes
- **WHEN** локальный обход выполняется с --quiet или --silent
- **THEN** предупреждение и прогресс не выводятся; partial диагностика и коды завершения сохраняют текущее поведение

### Requirement: Explicit task unread list interface
CLI SHALL предоставлять boolean-флаг `task:list --unread` и сочетать его с существующими критериями через AND. Флаг SHALL включать также чаты задач без звука и исключать состояние только ручной метки. Help SHALL объяснять серверную семантику, отсутствие автоматического ограничения статуса/роли и отличие от бейджа или числа упоминаний.

#### Scenario: Unread combines with existing task criteria
- **WHEN** вызвана `task:list --unread --group-id 7 --status pending --role responsible --limit 5 --json`
- **THEN** все критерии проверяются до лимита вывода, а counter относится к пользователю выбранного подключения
- **AND** JSON сохраняет data.items и метаданные существующих фильтров и полноты

#### Scenario: Advanced equality and temporal modes
- **WHEN** --unread сочетается с допустимыми --where/--where-file либо --deadline-window/--overdue
- **THEN** сохраняются существующие разрешённые комбинации и конфликты; unread применяется дополнительно
- **AND** chatState не становится writable task API field, допустимым --where или полем серверного REST3 filter

#### Scenario: Plain list without the flag
- **WHEN** task:list выполняется без --unread
- **THEN** существующие маршруты, список полей и поведение сохраняются; новый снимок IM-счётчиков и chatState не добавляются

#### Scenario: Scope remains limited to task list
- **WHEN** --unread передаётся в task:find либо task:my
- **THEN** CLI возвращает usage-error/exit2 без API; наличие общего парсинга критериев не расширяет набор флагов этих команд

### Requirement: Distinct read state presentation
JSON SHALL добавлять `chatState.counter` и `chatState.manuallyMarkedUnread` только в режиме task:list --unread, а `unread` — в сообщения task:chat:list. Human SHALL различать непрочитанное, прочитанное и неизвестное состояние. Существующие JSON-поля, schemaVersion 1 и TSV-колонки обеих команд SHALL сохраняться.

#### Scenario: Structured unread task state
- **WHEN** задача включена в --unread со счётчиком 3 и без ручной метки
- **THEN** JSON содержит `chatState.counter=3`, `chatState.manuallyMarkedUnread=false` и проверенный `chatState.chatId`
- **AND** human показывает число непрочитанных и отдельную ручную метку без обещания совпадения с UI-бейджем

#### Scenario: Message state in machine and human output
- **WHEN** task:chat:list получает unread=true, false и неизвестное значение
- **THEN** JSON содержит соответственно true, false и null; human различает эти три состояния
- **AND** null не оформляется как прочитанное сообщение

#### Scenario: Existing plain columns
- **WHEN** используются --plain у task:list --unread либо task:chat:list
- **THEN** TSV сохраняет соответственно id/title/responsibleId/groupId/status/deadline и id/createdDate/authorId/text/kind/callId
- **AND** help указывает --json для извлечения новых полей; диагностика partial идёт в stderr

#### Scenario: Offline help and completion
- **WHEN** запрошены help/completion для task:list или task:chat:list без подключения
- **THEN** справка объясняет новые состояния и корректные примеры без credentials, сетевых запросов или выполнения примеров
