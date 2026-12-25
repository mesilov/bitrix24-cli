# Карта команд CLI

Карта поставляется вместе с **b24cli** и покрывает все его публичные команды:
задачи, чаты, База знаний, пользователи, вход, настройки, doctor и служебные.
Соответствие каталогу и флагам проверяет тест в репозитории CLI. Источник истины
для установленного бинаря — `b24cli list --raw` и `b24cli COMMAND --help`.

Ищешь «комментарии» к задаче? Это сообщения [чата задачи](#чат-задачи) `task:chat:*`;
обсуждение до перехода задачи на чат — `task:legacy:comment:list`.

К шаблону команды добавляй `b24cli` в начале и `--json` в конце.
`TASK_ID`, `USER_ID`, `CHECKLIST_ID`, `ITEM_ID`, `ENTRY_ID`, `MESSAGE_ID`,
`FILE_ID`, `RESULT_ID`, `FOLDER_ID`, `DEPARTMENT_ID`, `TEMPLATE_ID`, `CALL_ID`
обозначают положительные числовые ID выбранных ресурсов.
Прочие значения в верхнем регистре тоже заменяются фактическими аргументами.

У всех команд записи и удаления данных портала есть `--dry-run`. У команд
удаления задач, их ресурсов и шаблонов есть `--force`, обязательный для automation.
Локальные команды `auth:*`, `config:*` и doctor не меняют данные портала.

## Общие команды

Эти команды не требуют подключения; `--json` envelope к ним не относится.

| Шаблон команды | Назначение |
| --- | --- |
| `help COMMAND` | Справка команды; эквивалент `COMMAND --help`. |
| `list` | Каталог; `--raw`, `--format txt\|xml\|json\|md`, необязательный namespace (`list task`). |
| `completion SHELL` | Скрипт автодополнения; допустимые SHELL уточняй в help. |

Корневые `b24cli --help`/`-h` показывают обзор, `b24cli --about` — сведения
о версии, лицензии и репозиториях. `list --help` — справка именно команды list.

## Вход и профили

`NAME` — alias сохранённого профиля. Каталог конфигурации можно указать через
глобальную опцию `--config-dir PATH`.

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `auth:login NAME` | Проверить вебхук на портале и сохранить профиль; скрытый ввод в TTY или `--webhook-stdin`. `--replace` меняет вебхук существующего профиля с сохранением настроек, `--skip-check` сохраняет без сети. |
| `auth:status NAME` | Проверить вебхук: владелец, права и затронутые команды. Без `NAME` проверяет фактическое подключение. Exit 4 — прав не хватает. |
| `auth:list NAME` | Профили и фактическое подключение, без сети. `NAME` необязателен. |
| `auth:switch NAME` | Сделать профиль профилем по умолчанию. Для разового выбора используй `--profile NAME`. |
| `auth:logout NAME` | Удалить локальный профиль, его настройки и credential file; вебхук на портале не отзывается. |

`auth:login`, `auth:switch`, `auth:logout` адресуют профиль аргументом `NAME`
и не принимают `--profile`/`--env-file`. Первый профиль становится профилем
по умолчанию, следующие его не меняют. Для `--webhook-stdin -n` stdin содержит
только полный webhook, а не dotenv-файл. Не передавай секрет в аргументах.
Неверный вебхук не сохраняется; нехватка прав даёт предупреждение и exit 0.

## Настройки профиля

| Шаблон команды | Назначение |
| --- | --- |
| `config:list` | Действующие значения и их источник: `profile`, `root` или `default`. |
| `config:get KEY` | Одно действующее значение. |
| `config:set KEY VALUE` | Изменить одну настройку без повторного ввода вебхука. |
| `config:unset KEY` | Удалить настройку и вернуть встроенное значение. |

Ключи профиля: `name`, `default.task.groupId`, `default.task.creatorId`,
`default.task.responsibleId`, `default.task.allowsTimeTracking`,
`default.users.observerId`, `default.users.managerId`,
`default.users.autoAddObserver` (`true` требует `observerId`). Ключи каталога:
`logging.*`, `telemetry.*`. Значения строгие: ID — целое от 1, флаги — `true`
или `false`. Профиль выбирается через `--profile NAME`, затем `B24CLI_PROFILE`
и профиль по умолчанию; `--env-file` не принимается.

```sh
b24cli auth:list --json
b24cli config:set default.task.groupId 42 --profile NAME
b24cli --profile NAME task:list --max-scan 100 --limit 10 --json
```

## Задачи, поля и доступ

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:add --title "Название" --creator USER_ID --responsible USER_ID` | Создать задачу; `--group-id`, `--deadline` либо `--deadline-day` с `--deadline-time` и `--timezone`, `--description`/`--description-file`, повторяемый `--tag`, `--user-fields`/`--user-fields-file`. Отдельный advanced режим: `--fields`/`--fields-file`. |
| `task:show TASK_ID` | Карточка; повторяемый `--select FIELD`. |
| `task:list` | Выборка; повторяемые `--id`, `--select`, `--order FIELD:asc`; `--responsible`, `--group-id`, `--status`, `--role`, `--due-before`, `--where`/`--where-file`, `--deadline-window`, `--created-window`, `--changed-window`, `--closed-window`, `--overdue`, `--timezone`, `--unread`, `--limit`, `--all`, `--max-scan`. |
| `task:find --title "Подстрока"` | Буквальная подстрока title без регистра Unicode; повторяемые `--id`/`--order`, `--responsible`, `--group-id`, `--status`, `--role`, `--due-before`, `--where`/`--where-file`, `--deadline-window`, `--created-window`, `--changed-window`, `--closed-window`, `--overdue`, `--timezone`, `--limit`, `--all`, `--max-scan`. |
| `task:my --user USER_ID` | Задачи явного исполнителя; `--open`, `--due-before`, `--max-scan`. Это не автоматическое определение пользователя подключения. |
| `task:update TASK_ID --title "Название"` | Явный патч; `--creator`, `--responsible`, `--group-id`, `--deadline` либо `--deadline-day` с `--deadline-time` и `--timezone`, `--description`/`--description-file`, повторяемый `--tag` либо `--clear-tags`, `--user-fields`/`--user-fields-file`. Отдельный режим `--fields`/`--fields-file`. |
| `task:delete TASK_ID` | Удалить задачу; `--force`. |
| `task:fields:list` | Metadata всех полей; `--name FIELD` выбирает metadata одного поля. |
| `task:access:show TASK_ID` | Права пользователя подключения на задачу. |
| `task:assign TASK_ID --responsible USER_ID` | Изменить только исполнителя. |
| `task:deadline:set TASK_ID --at ISO8601` | Изменить только срок, с явным часовым поясом; относительный срок — `--day` с `--time` и `--timezone`. |
| `task:handover --group-id GROUP_ID --responsible USER_ID` | Передать незавершённые задачи проекта другому участнику; `--from`, `--source-status`, повторяемый `--exclude-id`, `--target-status`, `--max-scan`. |
| `task:report --group-id GROUP_ID` | Недельный отчёт: закрытые, на контроле, новые, в работе; `--responsible`, `--week last-week\|this-week\|YYYY-MM-DD`, `--timezone`, `--max-scan`. |

Правила сроков и окон — в [сроках и периодах](deadline-windows.md), передача задач
и отчёт — в [рабочих сценариях](task-workflows.md).

У `task:add` title обязателен; creator/responsible могут поступить из
`default.task` выбранного профиля. Явные поля сильнее профильных defaults.
При подключении через `--env-file` или process credentials профильные
defaults не применяются. Подробнее — в [контракте транспорта](transport.md).

CLI проверяет допустимость полей. `task:fields:list --name FIELD`
показывает metadata одного поля; `task:show --select FIELD` выбирает поля
карточки. Например:

```sh
b24cli task:show 123 --select title --select auditors.id --json
b24cli task:show 123 --select accomplices --select auditors.email --json
```

Поддержанные projections участников: `id`, `name`, `email`, `gender`,
`externalAuthId`. Выбор роли без suffix означает `id/name`.

Доступны также projections `tags.id`/`tags.name` и
`userFields.key`/`userFields.value`. Запись — в [рабочих сценариях](task-workflows.md).

`--status` принимает одно из `pending`, `in_progress`, `supposedly_completed`,
`completed`, `deferred`, `declined`. `--role` принимает `responsible`,
`creator`, `accomplice`, `auditor` и относится к пользователю **выбранного
подключения**, а не произвольному USER_ID. Для другого исполнителя есть
`--responsible USER_ID`; фильтра по ID другого наблюдателя нет.
Критерии пересекаются через AND. Роль сама по себе не ограничивает статус.
`--where` и `--where-file` взаимоисключающие; не смешивай их с basic criteria
`--group-id`, `--responsible`, `--status`, `--due-before` или временными flags.
Временные flags также нельзя смешивать с `--due-before`.

Порядок по умолчанию `id:desc`; `--order` меняет обход и вывод.
`task:my --open` включает pending/in_progress/supposedly_completed/deferred,
выводит до 50 строк без `--all`/`--limit`, бюджет 10000 меняется `--max-scan`.
`--due-before` — строго раньше границы, задачи без срока исключаются.
Для календарных окон используй [сроки и периоды](deadline-windows.md).

`task:list --unread` оставляет задачи, в чате которых у пользователя подключения
есть непрочитанные сообщения. Критерий сочетается с остальными через AND и не
задаёт роль или статус: для «моих открытых» добавь `--role` и `--status`.
Счётчик — в `data.items[].chatState.counter`. Это число непрочитанных сообщений,
а не упоминаний; если счётчики неполны (`countersComplete=false`), команда даёт exit 3.
`manuallyMarkedUnread=null` — ручная метка неизвестна (задачи коллаб, чаты без звука);
на полноту списка это не влияет.
`task:find` и `task:my` этот флаг не принимают.

## Пользователи

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `users:current` | Пользователь выбранного подключения; ID не выводится из webhook. |
| `users:find --email EMAIL` | Активные сотрудники: точный email либо `--name "ФИО"` (все токены без регистра, порядок не важен); критерии взаимоисключающие. `--limit`, `--all`, `--max-scan`. |
| `users:colleagues` | Активные коллеги текущего отдела, без себя и дочерних отделов; `--department-id DEPARTMENT_ID`, `--limit`, `--all`, `--max-scan`. |
| `users:manager` | Руководитель по оргструктуре; `--department-id DEPARTMENT_ID`, `--source org\|config`. Config явно выбирает `default.users.managerId` профиля. |
| `users:presence TARGET` | Последняя активность и отсутствие участников чата; вместо TARGET — повторяемый `--user-id USER_ID`, `--max-members`. См. [чаты и созвоны](chats.md). |

При нескольких текущих отделах у colleagues и manager/org явно выбери
`--department-id`. По оргструктуре CLI поднимается к первому другому
руководителю, если текущий пользователь сам руководитель или отдел без него.
Поиск возвращает кандидатов, не назначает человека автоматически.
JSON сохраняет `ID`, `NAME`, `SECOND_NAME`, `LAST_NAME`, `EMAIL`, `UF_DEPARTMENT`.
Current/manager возвращают `data.user` (у manager может быть null),
find/colleagues — `data.items`; полнота — только в пределах прав подключения.
У find/colleagues default limit 50 и max-scan 1000; `--all` снимает только limit.

```sh
b24cli --profile NAME users:current --json
b24cli --profile NAME users:find --email "person@example.test" --all --json
b24cli --profile NAME task:list --role auditor --all --json
```

Последняя команда выбирает задачи наблюдателя подключения; она не фильтрует
по ID из предыдущего поиска. Для «мои открытые на завтра» используй четыре
штатные выборки `task:list --role responsible --deadline-window tomorrow
--timezone TIMEZONE --status STATUS --all --json`, по одной на каждый открытый
статус. Проверяй полноту каждой. Не передавай `--deadline-window` в task:my
или `--open` в task:list: этих flags у соответствующих команд нет.

## Статусы и результаты задачи

| Шаблон команды | Назначение |
| --- | --- |
| `task:start TASK_ID` | Начать работу. |
| `task:pause TASK_ID` | Приостановить работу. |
| `task:defer TASK_ID` | Отложить задачу. |
| `task:renew TASK_ID` | Возобновить задачу. |
| `task:complete TASK_ID` | Завершить либо передать на контроль. |
| `task:approve TASK_ID` | Принять результат задачи. |
| `task:disapprove TASK_ID` | Вернуть на доработку. |
| `task:result:add TASK_ID --text "Результат"` | Добавить native результат; альтернатива `--text-file PATH`. |
| `task:result:list TASK_ID` | Список результатов; `--limit`, `--all`, `--max-scan`. |
| `task:result:update TASK_ID --result RESULT_ID --text "Результат"` | Изменить результат; альтернатива `--text-file PATH`. |
| `task:result:delete TASK_ID --result RESULT_ID` | Удалить результат; `--force`. |

Все записи поддерживают `--dry-run`; он может читать задачу, права и результаты.
`requireResult=true` требует native результат: сообщение/файл его не заменяет.
`meta.complete=true` не означает завершённый status. Фактический status и
подтверждение действия проверяй по [рабочим сценариям](task-workflows.md).

## Участники

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:participants:set TASK_ID --auditor USER_ID` | Повторяемые `--auditor`, `--accomplice`; `--clear-auditors`, `--clear-accomplices`. |

Каждая указанная роль заменяется целиком; пропущенная роль сохраняется.
`--clear-*` явно очищает соответствующую роль.

## Чат задачи

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:chat:list TASK_ID` | Сообщения; `--before MESSAGE_ID`, `--after MESSAGE_ID`, `--limit`, `--all`, `--max-messages`, `--no-call-details`. |
| `task:chat:send TASK_ID --text "Текст"` | Отправить сообщение; альтернатива `--text-file PATH`. |
| `task:chat:update TASK_ID --message MESSAGE_ID --text "Текст"` | Изменить сообщение; альтернатива `--text-file PATH`. |
| `task:chat:delete TASK_ID --message MESSAGE_ID` | Удалить сообщение; `--force`. |
| `task:legacy:comment:list TASK_ID` | Прежняя лента комментариев, только чтение; `--before`, `--after`, `--limit`, `--all`, `--max-comments`. |

Сообщение чата задачи — это и есть «комментарий к задаче» в речи пользователя.
Отправка возвращает в `data.operation` `messageId`, `chatId`, `dialogId`
и `readback: verified`. Exit 3 с `reason=readback-unverified` означает, что
сообщение **отправлено**, но его ID не определён: не отправляй повторно, найди
его через `task:chat:list`. У каждого сообщения есть `unread` (`true`, `false`
или `null`, если портал не сообщил).

`meta.legacyComments` со статусом `not-checked` напоминает: полнота чата не
означает полноту обсуждения. Для старой задачи прочитай ещё
`task:legacy:comment:list`. Ошибка `legacy-comments-unavailable` — лента не
проверена, а не пуста. ID комментариев нельзя передавать в `task:chat:update`
и `task:chat:delete`. Чаты проектов и групповые чаты — в [chats.md](chats.md).

ID существующего сообщения выбирается через `task:chat:list`.
Перед изменением/удалением CLI проверяет его принадлежность чату задачи.

## Файлы

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:file:attach TASK_ID --file-id FILE_ID` | Прикрепить существующий файл Диска; повторяемый `--file-id`. Альтернативный режим: `--file PATH --folder-id FOLDER_ID`, необязательный `--name NAME`. |

Локальный режим загружает один обычный файл и затем прикрепляет его.
Режимы взаимоисключающие. Не придумывай folder ID; цель выбирает пользователь.
Лимит размера, plan и partial recovery — в [рабочих сценариях](task-workflows.md).
Каждый существующий ID обрабатывается отдельным шагом; проверяй все шаги.
Подтверждение прикрепления и независимая проверка наличия файла имеют
разный контракт; учитывай данные, возвращённые CLI.

## Учёт времени

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:time:show TASK_ID` | Контекст задачи, в том числе `elapsedTime`. |
| `task:time:add TASK_ID --seconds SECONDS` | Добавить запись; `--text`, `--created-date ISO8601` для записи задним числом или наперёд. |
| `task:time:list TASK_ID` | Записи; JSON `--params` или `--params-file PATH`. |
| `task:time:update TASK_ID --entry ENTRY_ID --seconds SECONDS` | Изменить запись; `--text`, `--created-date ISO8601`. |
| `task:time:delete TASK_ID --entry ENTRY_ID` | Удалить запись; `--force`. |

`SECONDS` — положительное целое число секунд. Для `--params` доступны
`order`, `filter`, `select`, `params.NAV_PARAMS`;
используй `help task:time:list` для синтаксиса. Update/delete проверяют запись
внутри задачи. Время из карточки и сумма записей имеют разный контракт.

## Чек-листы

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:checklist:add TASK_ID --title "Название"` | Создать корневой чек-лист. |
| `task:checklist:list TASK_ID` | Показать корневые чек-листы. |
| `task:checklist:item:add TASK_ID --checklist CHECKLIST_ID --title "Пункт"` | Добавить пункт; `--parent ITEM_ID` для вложенности. |
| `task:checklist:item:list TASK_ID --checklist CHECKLIST_ID` | Показать все вложенные пункты корня. |
| `task:checklist:item:update TASK_ID --item ITEM_ID --title "Пункт"` | Изменить заголовок пункта. |
| `task:checklist:item:complete TASK_ID --item ITEM_ID` | Выполнить пункт. |
| `task:checklist:item:renew TASK_ID --item ITEM_ID` | Вернуть пункт в невыполненное состояние. |
| `task:checklist:item:delete TASK_ID --item ITEM_ID` | Удалить пункт и всех потомков; `--force`. |

`CHECKLIST_ID` — ID корневого узла; `--parent` относится к тому же корню.
Без `--parent` новый пункт добавляется непосредственно в корень.
Эти команды меняют пункты чек-листа; завершение всей задачи ими не выполняется.

## Шаблоны задач

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:template:show TEMPLATE_ID` | Карточка шаблона. |
| `task:template:fields:list` | Metadata полей шаблона. |
| `task:template:add --title "Название" --creator USER_ID --responsible USER_ID` | Создать шаблон; `--description`, `--group-id` либо `--fields`/`--fields-file`. |
| `task:template:update TEMPLATE_ID --title "Название"` | Изменить явные поля; `--description`, `--creator`, `--responsible`, `--group-id` либо `--fields`/`--fields-file`. |
| `task:template:delete TEMPLATE_ID` | Запросить удаление; `--force`. |

Поля JSON — нативные имена REST 1.0 (`TITLE`, `CREATED_BY`, `RESPONSIBLE_ID`).
Списка и поиска шаблонов в CLI нет: `TEMPLATE_ID` даёт пользователь или ответ
создания. Подробнее — в [рабочих сценариях](task-workflows.md).

## Чаты и созвоны

`TARGET` — `chatN`, `sgN`/`group:N` (общий чат проекта), `task:N` или ссылка
портала. Правила адресации, периодов и записи — в [chats.md](chats.md).

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `chats:resolve TARGET` | Проверить адресат. |
| `chats:find --name "Название"` | Найти чат по названию; `--limit`, `--all`, `--max-scan`. |
| `chats:messages:list TARGET --period yesterday --timezone TIMEZONE` | История за период; либо `--from`/`--to`, `--limit`, `--max-messages`, `--no-call-details`. |
| `chats:send TARGET --text "Текст"` | Отправить сообщение; вместо TARGET — `--name`, вместо текста — `--text-file PATH`; `--max-scan`. |
| `chats:add --title "Название"` | Создать групповой чат; `--description`, `--type CHAT\|OPEN`, повторяемый `--user-id`, `--allow-duplicate-title`, `--max-scan`. |
| `chats:calls:list TARGET --period yesterday --timezone TIMEZONE` | Звонки чата за период; либо `--from`/`--to`, `--max-messages`. |
| `chats:calls:show TARGET CALL_ID` | Один звонок; `--max-messages`. |

## База знаний 2.0

Порядок чтения и правки статей — в [knowledge-base.md](knowledge-base.md).

| Шаблон команды | Назначение |
| --- | --- |
| `kb:list` | Доступные базы знаний. |
| `kb:article:list --collection COLLECTION_ID` | Дерево статей базы. |
| `kb:article:search --query "Текст"` | Поиск статей; `--limit`. |
| `kb:article:show ARTICLE_ID` | Статья; `--markdown` выводит только содержимое. |
| `kb:article:add --collection COLLECTION_ID --title "Заголовок"` | Создать статью; `--parent`, `--markdown-file`, `--allow-duplicate-title`. |
| `kb:article:update ARTICLE_ID --markdown-file PATH` | Заменить содержимое целиком и/или `--title`; `--overwrite`. |

## История изменений

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `task:history:list TASK_ID` | Изменения полей; JSON `--params` или `--params-file PATH`. |
| `task:status:durations TASK_ID` | Время в статусах; `--as-of ISO8601` с часовым поясом, не в будущем. Контракт — в [рабочих сценариях](task-workflows.md). |

Параметры истории ограничены `filter.FIELD` (строка) и
`order.createdDate` (`ASC` или `DESC`). Другие ключи, включая `select`,
отклоняются локально с exit `2`. Например, структура `--params`:

```json
{"filter":{"FIELD":"FIELD_NAME"},"order":{"createdDate":"DESC"}}
```

Замени `FIELD_NAME` кодом поля истории, по которому нужен фильтр;
`filter` и `order` можно передавать по отдельности.
При неполной/недоказанной пагинации CLI возвращает exit `3`.

## Локальные проблемные сценарии

| Шаблон команды | Назначение и основные опции |
| --- | --- |
| `doctor:problem-trajectory --action status` | Локальные обезличенные карточки и пакетный workflow; `--report-file`, `--idempotency-key`, `--batch-file`, `--settings-file`, `--state`, `--offset`, `--limit`, `--confirm-publication`, `--mock-feedback`. |

Actions: `status`, `record` (default), `list`, `record-offer`, `record-analysis`,
`submit`, `reconcile`, `configure`, `recover`. Входы, результаты, согласие
и ограничение mock — в [problem-trajectories.md](problem-trajectories.md).

## Границы карты

Карта покрывает весь публичный каталог. Создание задачи из шаблона, поиск шаблонов,
личные диалоги, отбор только упоминаний среди непрочитанных,
native результат из сообщения, произвольный
ID наблюдателя в фильтре и выбор/поиск папки Диска в этом каталоге отсутствуют.
Если установленный CLI не покрывает требуемую операцию, **остановись**,
назови недостающую возможность и следуй workflow из [SKILL.md](../SKILL.md):
при доступном doctor сохрани обезличенную карточку и предложи issue или
пакетный разбор; без doctor предложи [issue в bitrix24-cli](https://github.com/mesilov/bitrix24-cli/issues).
Не выполняй её через другой транспорт и не создавай issue автоматически.

Для другого бинаря сначала выполни:

```sh
b24cli --version
b24cli list task --raw
b24cli help task:update
```

Семантика результата, credentials и лимитов описана в
[контракте транспорта](transport.md).
