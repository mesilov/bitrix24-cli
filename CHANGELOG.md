# Changelog

## [Unreleased]

### Ломающие изменения

- **Команды `auth:*` и `config:*` вместо `connection:*`:** учётные данные и выбор портала отделены от несекретных настроек. `auth:login NAME` до сохранения проверяет вебхук на портале методами REST 1.0 `profile` и `scope`: неверный вебхук не сохраняется, вебхук с неполными правами сохраняется с предупреждением, первый профиль становится профилем по умолчанию. `--replace` меняет вебхук с сохранением настроек, `--skip-check` сохраняет профиль без сети. `auth:status` показывает владельца вебхука (`owner`: `ID`, `NAME`, `LAST_NAME`, `ADMIN`), права и затронутые команды, `auth:list` — профили и фактическое подключение без обращения к порталу. `config:list`, `config:get`, `config:set` и `config:unset` меняют одно значение (`name`, `default.task.*`, `default.users.*`, `logging.*`, `telemetry.*`) без повторного ввода вебхука, со строгой проверкой типов. Команды `connection:*` удалены без алиасов; форматы `config.json`, `state.json` и файлов учётных данных не изменились. [#214](https://github.com/mesilov/bitrix24-cli/issues/214)

  | Было | Стало |
  | --- | --- |
  | `connection:add NAME` | `auth:login NAME` |
  | `connection:add NAME --group-id N --creator-id N --responsible-id N` | `auth:login NAME`, затем `config:set default.task.groupId N`, `default.task.creatorId N`, `default.task.responsibleId N` |
  | `connection:add NAME --allows-time-tracking true` | `config:set default.task.allowsTimeTracking true` |
  | `connection:add NAME --observer-id N --manager-id N --auto-add-observer true` | `config:set default.users.observerId N`, `default.users.managerId N`, `default.users.autoAddObserver true` |
  | `connection:add NAME --portal-domain DOMAIN` | `config:set name DOMAIN` |
  | `connection:use NAME` | `auth:switch NAME`; первый профиль выбирается при `auth:login` |
  | `connection:check [NAME]` | `auth:status [NAME]` |
  | `connection:list` | `auth:list` |
  | `connection:show [NAME]` | `auth:list [NAME]` и `config:list [--profile NAME]` |
  | `connection:remove NAME` | `auth:logout NAME` |
  | `connection:remove` + `connection:add` для смены значения или вебхука | `config:set KEY VALUE` или `auth:login NAME --replace` |

  Документация: [вход и профили](docs/auth.md), [настройки](docs/config.md#команды-config), [проверка разрешений](docs/auth-scopes.md). Приёмка на тестовом портале выполняется отдельно.

### Добавлено

- **Агентский скилл в репозитории CLI:** скилл `bitrix24-cli` перенесён из отдельного репозитория `bitrix24-cli-skill` в `skills/bitrix24-cli/` и поставляется вместе с версией CLI, которую описывает. Карта покрывает все публичные команды, добавлены `auth:*`, `config:*`, `chats:*`, `task:report`, `task:handover`, `task:template:*`, `task:legacy:comment:list`, `users:presence`, относительные сроки и новые временные окна; появился справочник по чатам и созвонам. Словарь терминов ведёт от «комментария к задаче» к `task:chat:*` ([#243](https://github.com/mesilov/bitrix24-cli/issues/243)). Unit-тест сверяет команды, флаги и ссылки скилла с приложением. `--about` и README указывают на новое место, установка описана в [руководстве](docs/agent-skill.md). [#241](https://github.com/mesilov/bitrix24-cli/issues/241)
- **База знаний 2.0:** namespace `kb:*` из шести команд поверх REST 3.0 (`note.*`, право вебхука `note`). `kb:list` показывает доступные базы знаний, `kb:article:list` — дерево статей базы, `kb:article:search` — поиск по заголовку и тексту, `kb:article:show` — статью с Markdown (`--markdown` выводит содержимое байт в байт). `kb:article:add` создаёт статью, в том числе дочернюю, с защитой от дубля заголовка у того же родителя; `kb:article:update` заменяет заголовок и/или содержимое целиком, `--overwrite` перезаписывает несохранённые правки совместного редактора. Запись выполняется одним вызовом без повтора, с `--dry-run`, `outcomeUnknown` и сверкой ответа. Старая база знаний на лендингах не поддерживается. Integration cases прошли на тестовом портале; код ошибки конфликта совместного редактора не снят. [#234](https://github.com/mesilov/bitrix24-cli/issues/234)
- Архивирован OpenSpec change `add-knowledge-base-articles` (`openspec/changes/archive/2026-11-27-add-knowledge-base-articles/`); требования `kb:*` перенесены в новую основную спецификацию `openspec/specs/knowledge-base`. Проверка конфликта совместного редактора отложена: код ошибки не снят, при неизвестной ошибке записи содержимого CLI по-прежнему подсказывает `--overwrite`. [#234](https://github.com/mesilov/bitrix24-cli/issues/234)
- **Где взять входящий вебхук:** в [руководстве по входу](docs/auth.md#incoming-webhook) появился раздел о создании вебхука в Битрикс24: путь *Разработчикам → Готовые сценарии → Другое → Входящий вебхук*, выбор прав в *Настройка прав* со ссылками на таблицу прав и матрицу разрешений, поле *Вебхук для вызова rest api*, что делать без доступа к созданию вебхуков или без REST на тарифе, из чего состоит URL, почему ввод скрыт и как перевыпустить вебхук и сохранить его через `auth:login NAME --replace`. README ведёт к разделу с шага входа, справка `auth:login` начинается с краткого объяснения и ссылки. В интерактивном терминале `auth:login` перед скрытым вводом выводит в stderr трёхстрочную подсказку, а строка запроса стала русской: `URL входящего вебхука: ` вместо `HTTPS incoming webhook: `. С `--webhook-stdin`, `-n` и при ошибках до ввода подсказки нет. [#152](https://github.com/mesilov/bitrix24-cli/issues/152)
- **Матрица прав вебхука:** в [проверке разрешений](docs/auth-scopes.md#матрица-разрешений) появилась таблица «команда → обязательные scope → scope только при опциях → необязательные источники → REST-маршруты» для всех команд, которые обращаются к порталу, и список команд без scope. Таблица строится из манифеста проверки прав (`make scope-matrix`), а unit-тест сверяет её с документацией. README перечисляет scope с их названиями в настройках вебхука и рекомендуемый набор. Новый раздел [«Если портал отказывает в доступе»](docs/auth-scopes.md#если-портал-отказывает-в-доступе) различает `scope-missing`, `permission-denied` с `insufficient_scope` и без него, `policy-denied` и информационную строку о маршруте REST 1.0 и предлагает самодиагностику через `auth:status`. [#178](https://github.com/mesilov/bitrix24-cli/issues/178)
- Архивирован OpenSpec change `explain-webhook-setup` (`openspec/changes/archive/2026-11-27-explain-webhook-setup/`); требования о разделе «Где взять входящий вебхук», подсказке в справке `auth:login` и подсказке перед скрытым вводом синхронизированы в основную спецификацию `connection-configuration`. На живом портале не сверены пункты меню Битрикс24 и не выполнен интерактивный вход с реальным вебхуком (задача приёмки осталась открытой). [#152](https://github.com/mesilov/bitrix24-cli/issues/152)
- Архивирован OpenSpec change `document-webhook-scope-matrix` (`openspec/changes/archive/2026-11-26-document-webhook-scope-matrix/`); требования о матрице разрешений и разделе об отказах доступа синхронизированы в основную спецификацию `connection-scope-validation`. На живом портале матрица не проверялась: изменились только документация и её генератор. [#178](https://github.com/mesilov/bitrix24-cli/issues/178)
- **Прежняя лента комментариев задачи (legacy):** `task:legacy:comment:list TASK_ID` читает комментарии старой карточки задачи, которые не попали в новый чат, через устаревший REST 1.0 `task.commentitem.getlist`. Команда выводит автора, дату, текст и вложения без ссылок с токеном доступа, обходит ленту курсором по ID с `--limit`, `--all`, `--before`, `--after`, `--max-comments` и честной полнотой. Недоступный метод или задача — ошибка `legacy-comments-unavailable`, а не пустая лента. Легаси-статус виден в имени, в описании `[legacy]`, в help, в `meta.legacy` и в заголовке вывода. `task:chat:list` сообщает в `meta.legacyComments`, что прежняя лента не проверялась. [#182](https://github.com/mesilov/bitrix24-cli/issues/182)
- **Правила мейнтейнера: Auto-fix для каждого MR:** скилл `bitrix24-cli-maintainer` требует сразу после открытия MR включать Auto-fix без вопроса человеку; сбои CI и конфликты исправляются и пушатся без отдельного подтверждения, замечания ревью разбираются по общим правилам, auto-merge не включается и правила merge не меняются.
- Архивирован OpenSpec change `add-task-legacy-comments` (`openspec/changes/archive/2026-11-23-add-task-legacy-comments/`); требования `task:legacy:comment:list` синхронизированы в новую основную спецификацию `task-legacy-comments`, признак `meta.legacyComments` у `task:chat:list` — в `task-console-runtime`. Число команд в `Exact MVP command registration` приведено к каталогу: 51 task-команда и пять users-команд (с `users:presence`); та же формулировка перенесена в незавершённый `add-weekly-task-report`. На живом портале не проверены доступ пользователя без роли в задаче и страницы больше 50 комментариев. [#182](https://github.com/mesilov/bitrix24-cli/issues/182)
- Архивирован OpenSpec change `return-task-chat-message-id` (`openspec/changes/archive/2026-11-19-return-task-chat-message-id/`); требования о проверенном ID отправленного сообщения `task:chat:send`, ID сообщения в ответе `task:chat:update` и праве `im` для `task:chat:send` синхронизированы в основные спецификации `task-console-runtime` и `connection-scope-validation`. На живом портале не проверены исходы `ambiguous`, `missing` и `failed`, тексты с BB-кодами и упоминаниями и вебхук без права `im`. [#223](https://github.com/mesilov/bitrix24-cli/issues/223)
- **Относительные сроки и периоды:** `task:deadline:set --day TOKEN --time HH:MM` и `task:add`/`task:update --deadline-day TOKEN --deadline-time HH:MM` с `--timezone IANA` назначают срок относительным днём (`today`, `tomorrow`, `day-after-tomorrow`, `monday…sunday` — ближайший после сегодня, `next-week-monday…sunday`, `YYYY-MM-DD`) и явным временем. Часа по умолчанию нет. CLI отклоняет срок не позже now и время, пропущенное или повторённое переходом DST; `meta.deadlineResolution` показывает вычисленный ISO8601. `--deadline`/`--at` по-прежнему принимают только ISO8601. `task:list`/`task:find` получили окна `last/next-week`, `last/next-month`, `last/next-quarter`, `next-7-days`/`last-7-days` (семь календарных дней, включая сегодня) и `--closed-window` по фактической дате завершения (`CLOSED_DATE`, REST 1.0) без подмены дедлайном или статусом. [#141](https://github.com/mesilov/bitrix24-cli/issues/141)
- Архивирован OpenSpec change `add-relative-task-dates` (`openspec/changes/archive/2026-11-26-add-relative-task-dates/`); требования относительных сроков синхронизированы в новую основную спецификацию `task-deadline-assignment`, расширенные окна, `next-7-days`/`last-7-days` и `--closed-window` — в `task-deadline-windows`. Не выполнены проверка native-бинарника, live-проверка `--closed-window` и новых окон на портале и обновление `bitrix24-cli-skill`. [#141](https://github.com/mesilov/bitrix24-cli/issues/141)
- Архивирован OpenSpec change `restructure-auth-config-commands` (`openspec/changes/archive/2026-11-13-restructure-auth-config-commands/`); требования команд `auth:*` и `config:*` синхронизированы в основные спецификации `connection-configuration`, `connection-scope-validation` и `user-workflows`. На живом портале не проверены вебхук без права `user` и `auth:status` с кодом выхода 4 при нехватке прав. [#214](https://github.com/mesilov/bitrix24-cli/issues/214)
- Архивирован OpenSpec change `add-chat-creation` (`openspec/changes/archive/2026-11-13-add-chat-creation/`); требования `chats:add` и CHAT-06 синхронизированы в основную спецификацию `chat-access`. [#185](https://github.com/mesilov/bitrix24-cli/issues/185)
- **Создание чата для рассылки (CHAT-06):** `chats:add --title TITLE [--description] [--type CHAT|OPEN] [--user-id ID]...` создаёт закрытый или открытый групповой чат через `im.chat.add` от имени пользователя подключения; адресат `chatN` сразу пригоден для `chats:send`. До записи ищет одноимённые доступные чаты и без `--allow-duplicate-title` блокирует создание (`chat-exists`, `search-incomplete`); `im.chat.add` вызывается один раз, потерянный ответ — `outcomeUnknown` без повтора; после создания сверяются название и участники (`im.dialog.get`, `im.dialog.users.list`). Каналы Битрикс24 REST не создаёт. OpenSpec change `add-chat-creation`, JTBD CHAT-06. [#185](https://github.com/mesilov/bitrix24-cli/issues/185)
- **Непрочитанные сообщения чатов задач:** `task:list --unread` оставляет задачи с положительным серверным счётчиком непрочитанных сообщений пользователя подключения, включая чаты без звука, по одному снимку REST 1.0 `im.counters.get` (область доступа `im`) на запуск; флаг сочетается с остальными критериями до `--limit`. JSON получает `data.items[].chatState` (`chatId`, `counter`, отдельная ручная метка `manuallyMarkedUnread`) и `meta.unreadState` с моментом снимка и полнотой; неподдерживаемая схема счётчиков, конфликт или неподтверждённая связь задачи с чатом дают `complete=false`/exit 3, а не пустой результат. `task:chat:list` сохраняет серверное `unread` каждого сообщения (`true`/`false`, `null` при отсутствии — partial). Это счётчик сервера, не число упоминаний и не бейдж «@»; столбцы `--plain` не меняются, команды ничего не отмечают прочитанным. [#148](https://github.com/mesilov/bitrix24-cli/issues/148)
- Архивирован OpenSpec change `add-task-unread-state` (`openspec/changes/archive/2026-11-26-add-task-unread-state/`); требования серверного состояния непрочитанных сообщений синхронизированы в новую основную спецификацию `task-chat-state`, интерфейс `task:list --unread` — в `cli-experience`, маршруты — в `task-console-runtime`, сценарии PM-06, AM-06 и EMP-07 — в `task-workflows`. На живом портале не проверены непустая форма ручной метки `TASKS_TASK_UNREAD`, приёмка на удаляемых fixtures с двумя подключениями, ограниченная роль и число запросов на многостраничной выборке. [#148](https://github.com/mesilov/bitrix24-cli/issues/148)
- **Созвоны в истории чатов:** `task:chat:list` и `chats:messages:list` размечают сообщения (`kind`: `text`, `system`, `call`; `callRef` у сообщений о звонке) и по умолчанию добавляют `data.calls`: UUID, начало, конец, длительность, инициатор, завершивший, состояние записи с причинами её отсутствия, состав чата, фактические участники из AI Follow-up (`call.followup.get`, необязательный scope `call`) и оценку присутствия по правилам `rulesVersion: 1` с доказательствами. Токены подключения к звонку не выводятся. `--no-call-details` отключает дополнительные запросы; plain получает столбцы `kind`, `callId`. Новые `chats:calls:list` (звонки чата за период) и `chats:calls:show` (один звонок с проверкой привязки к чату). [#208](https://github.com/mesilov/bitrix24-cli/issues/208)
- **`users:presence`:** последняя активность, отсутствие и момент наблюдения по списку `--user-id` или участникам чата из TARGET через `im.user.list.get`; статус мессенджера и признак онлайна не используются, неизвестные ID видны в `meta.notFound`. [#208](https://github.com/mesilov/bitrix24-cli/issues/208)
- **Дата записи времени:** `task:time:add` и `task:time:update` принимают `--created-date` (ISO 8601 с часовым поясом) и передают его в `CREATED_DATE` записи REST 1.0 `task.elapseditem.*`. Время можно внести задним числом или наперёд и исправить ошибочную дату; без флага поведение прежнее. Неверная дата отклоняется до запросов к порталу, который иначе молча записал бы текущий момент. [#179](https://github.com/mesilov/bitrix24-cli/issues/179)
- JTBD CHAT-03…05, PM-10, PM-11 и OpenSpec change `add-chat-call-insights` со сверкой по официальной документации и live-проверкой на портале. [#208](https://github.com/mesilov/bitrix24-cli/issues/208)
- Архивирован OpenSpec change `add-chat-call-insights` (`openspec/changes/archive/2026-11-26-add-chat-call-insights/`); требования разметки и обогащения звонков, `chats:calls:list`, `chats:calls:show` и CHAT-03…05 синхронизированы в новую основную спецификацию `chat-calls`, PM-10 и PM-11 — в `task-workflows`, `users:presence` — в `user-directory`. На живом портале не проверены сверка оценки участников с заранее известным составом звонка, звонок с началом до границы периода и подтверждённые участники из Follow-up. [#208](https://github.com/mesilov/bitrix24-cli/issues/208)

### Исправлено

- **Новое сообщение чата больше не теряется при `complete: true`:** портал иногда возвращает в `last_message_id` не последнее сообщение, и до следующего сообщения `task:chat:list` и `chats:messages:list` не показывали самое новое, `task:chat:update` отвечал `message-binding-unverified`, а `task:chat:send` — `readback-unverified`. Теперь чтение начинается с самого нового сообщения `im.dialog.messages.get`, `last_message_id` для этого не используется. `task:chat:send`, `task:chat:update` и `task:chat:delete` больше не вызывают `im.dialog.get`; права вебхука не изменились. [#257](https://github.com/mesilov/bitrix24-cli/issues/257)
- Архивирован OpenSpec change `fix-stale-chat-last-message` (`openspec/changes/archive/2026-12-25-fix-stale-chat-last-message/`); требования о стартовой позиции чтения чата синхронизированы в основные спецификации `task-console-runtime` и `chat-access`. `chats:calls:show` на портале не проверен: на стенде нет завершённого звонка. [#257](https://github.com/mesilov/bitrix24-cli/issues/257)
- **`task:list --unread` находит задачи коллаб:** портал считает их чаты в отдельном разделе `CHANNEL_COMMENT` ответа `im.counters.get`, который CLI не читал и возвращал пустой результат как полный. Дополнительных запросов нет; без этого раздела результат неполный (exit 3). `manuallyMarkedUnread` равен `null`, если портал не позволяет подтвердить отсутствие ручной метки (задачи коллаб, чаты без звука). [#254](https://github.com/mesilov/bitrix24-cli/issues/254)
- Архивирован OpenSpec change `fix-unread-collab-task-chats` (`openspec/changes/archive/2026-12-25-fix-unread-collab-task-chats/`); требования о счётчиках вложенных чатов и неизвестной ручной метке синхронизированы в основную спецификацию `task-chat-state`. Обычные группы и ограниченная роль на портале не проверены. [#254](https://github.com/mesilov/bitrix24-cli/issues/254)
- **Сборка standalone-бинарников:** проверки упаковки и README приведены к текущему каталогу команд (в README добавлены `task:report` и `task:legacy:comment:list`), а расхождения теперь ловит unit-тест в обычном CI. Исходник musl для Linux загружается с зеркала Debian с проверкой SHA-256 и не зависит от доступности `musl.libc.org`. Проверка подключений на Windows читает русский вывод CLI как UTF-8. [#250](https://github.com/mesilov/bitrix24-cli/issues/250)
- Архивирован OpenSpec change `fix-packaging-catalog-and-musl-source` (`openspec/changes/archive/2026-12-25-fix-packaging-catalog-and-musl-source/`); основные спецификации не менялись. [#250](https://github.com/mesilov/bitrix24-cli/issues/250)
- **`task:add` не создаёт дубль после потерянного ответа:** если ответ на `tasks.task.add` не дошёл, CLI до двух раз читает новейшие задачи через REST 3.0 `tasks.task.list` (паузы 2 и 3 секунды) и ищет задачу с тем же названием, постановщиком, ответственным и группой, созданную с начала запуска. Найденная задача возвращается с кодом 0 и `meta.reconciliation.status=found`, к ней применяются теги и наблюдатель. Иначе ошибка сохраняет `outcomeUnknown=true` и `error.details.reconciliation` со статусом `not-found`, `ambiguous` (с ID дублей), `incomplete`, `failed` или `interrupted`. Запись не повторяется, задачи не удаляются. Ответ 5xx без кода ошибки, неразбираемый ответ и внутренние ошибки SDK при записи больше не выдаются за отказ портала и помечаются `outcomeUnknown=true`. Скилл получил правило не повторять `task:add` после неизвестного исхода. [#240](https://github.com/mesilov/bitrix24-cli/issues/240)
- Архивирован OpenSpec change `fix-task-add-duplicates` (`openspec/changes/archive/2026-12-23-fix-task-add-duplicates/`); требования о сверке `task:add` после неизвестного исхода и о неподтверждённых ошибках записи синхронизированы в основные спецификации `task-console-runtime` и `cli-experience`. [#240](https://github.com/mesilov/bitrix24-cli/issues/240)
- Устранена 31 запись `composer audit` в пяти зависимостях: `symfony/http-client`, `symfony/http-foundation` и `symfony/mime` 8.1.15, `nesbot/carbon` 3.16.1, `giggsey/libphonenumber-for-php` 9.0.46. Поведение команд не меняется. [#245](https://github.com/mesilov/bitrix24-cli/issues/245)
- Архивирован OpenSpec change `fix-dependency-advisories-december` (`openspec/changes/archive/2026-12-23-fix-dependency-advisories-december/`); основные спецификации не менялись. HTTP-клиент 8.1.15 на живом портале не проверялся. [#245](https://github.com/mesilov/bitrix24-cli/issues/245)

- **`task:chat:send` возвращает ID отправленного сообщения:** метод `tasks.task.chat.message.send` отвечает только `true`, поэтому CLI до записи проверяет привязку чата к задаче и запоминает последнее сообщение, а после единственной отправки находит единственное новое сообщение пользователя подключения с тем же текстом. `data.operation` содержит `messageId` (он же `resourceId`), `chatId`, `dialogId` и `readback: verified`; при неоднозначном или неудачном сопоставлении — код 3, `reason=readback-unverified`, кандидаты в `data.readback`, без повторной отправки. `task:chat:update` дополнительно возвращает `chatId` и `messageId`. Команде теперь нужно право вебхука `im`. Готовая ссылка на сообщение не формируется: её формат не описан в документации REST. OpenSpec change `return-task-chat-message-id`. [#223](https://github.com/mesilov/bitrix24-cli/issues/223)

- Архивирован OpenSpec change `add-time-entry-created-date` (дата записи времени `--created-date`); требования синхронизированы в основную спецификацию `task-mvp-scope`. [#179](https://github.com/mesilov/bitrix24-cli/issues/179)

- `task:list` и `task:find` при `task-v3` передают `--status` и `where.status` в серверный фильтр REST 1.0 `REAL_STATUS`; выборка по статусу больше не обходит до 10 000 задач портала. `declined` не задокументирован для этого фильтра и проверяется локально. Временные флаги теперь передают на сервер не только группу, но и исполнителя, постановщика (в том числе из `--role responsible|creator`) и статус; `meta.listRoute` появился и на временном маршруте. Локальный обход REST 3.0 без `--id` пишет в stderr причину, бюджет `--max-scan` и прогресс каждые 1000 задач; `--quiet`/`--silent` подавляют эти строки, stdout и JSON не меняются. [#186](https://github.com/mesilov/bitrix24-cli/issues/186)

- `task:chat:list` без `--before`/`--after` больше не теряет новые сообщения, когда в чате задачи есть непрочитанные: обход начинается с последнего сообщения (`im.dialog.get` → `last_message_id`), а не с окна первого непрочитанного. Та же проверка в `task:chat:update`/`task:chat:delete` теперь находит новые сообщения. Прочитанность не меняется. [#202](https://github.com/mesilov/bitrix24-cli/issues/202)

- `task:list` и `task:find` без временных флагов передают `--group-id`, `--responsible`, `--role responsible|creator` и одноимённые поля `--where` в серверный фильтр REST 1.0 `tasks.task.list`. Выборка небольшого проекта на портале с десятками тысяч задач стала полной и быстрой, вместо `scan-budget-exhausted` после 10 000 задач. `meta.listRoute` показывает маршрут и серверные условия; `--api-policy strict-rest3` сохраняет прежнюю локальную фильтрацию REST 3.0. Подсказка неполного обхода `task:list` больше не упоминает дубли. [#183](https://github.com/mesilov/bitrix24-cli/issues/183)

- Архивирован OpenSpec change серверных фильтров `task:list`/`task:find`; требования синхронизированы в основные спецификации `cli-experience`, `task-console-runtime` и `task-role-filtering`. [#183](https://github.com/mesilov/bitrix24-cli/issues/183)

- Устранены 8 security advisories `composer audit`: `symfony/filesystem` 8.1.11 (GHSA-6prc-h956-hxjq), `symfony/http-client` 8.1.11 (CVE-2026-121971, CVE-2026-123119), `symfony/http-foundation` 8.1.11 (CVE-2026-118514 и три GHSA), `symfony/mime` 8.1.10 (CVE-2026-45070). Обновлён только `composer.lock`; ограничения `composer.json` и поведение CLI не менялись. [#196](https://github.com/mesilov/bitrix24-cli/issues/196)

- Архивирован OpenSpec change установки Bash и zsh на Linux packaging runner: сохранены результаты трёхплатформенной intermediate-сборки run 43092552553 (`builds` 201e643), прохождение `test_documented_shell_sequences` на Linux и проверка SHA256SUMS скачанных артефактов. [#177](https://github.com/mesilov/bitrix24-cli/issues/177)

- Linux native packaging явно устанавливает Bash и zsh перед приёмкой документированных shell-последовательностей и проверяет их наличие; обязательные проверки `shell-installer-check.py` не ослаблены. Устранён блокер трёхплатформенной intermediate-сборки. [#177](https://github.com/mesilov/bitrix24-cli/issues/177)

- Архивирован OpenSpec change исправления native connection fixture: сохранены причина общего сбоя packaging, ограниченный scope/list контракт и результаты проверки PHAR; повторная native-сборка и live-приёмка отслеживаются отдельно. [#174](https://github.com/mesilov/bitrix24-cli/issues/174)

- Native connection acceptance учитывает проверку scope: fixture обслуживает ограниченную readonly последовательность `scope` → `tasks.task.list`, а smoke проверяет свежий и кэшированный scope для profiles/env/process credentials. Исправлен общий блокер intermediate macOS/Windows/Linux packaging. [#174](https://github.com/mesilov/bitrix24-cli/issues/174)

- Синхронизирована основная спецификация EMP-09 (scope проекта и восстановление статуса); OpenSpec change архивирован с итогами 18 live-проверок, 4 integration tests и cleanup. [#170](https://github.com/mesilov/bitrix24-cli/issues/170)

- `task:handover` проверяет фактический scope `sonet_group` для чтения участников проекта; устранена ложная блокировка EMP-09 с разрешённым API. Серверный сброс статуса в `pending` после назначения обрабатывается штатным достижением цели или восстановлением исходного статуса с проверками прав/result/control. Обновлены help, JTBD и регрессионные контракты. [#170](https://github.com/mesilov/bitrix24-cli/issues/170)

- Установщик Linux/macOS повторяет временные HTTP-ошибки, таймауты и отказы соединения до трёх раз с ограничением времени повторов. При окончательном сбое команды из README и руководства установки не подключают env и не запускают CLI. [#151](https://github.com/mesilov/bitrix24-cli/issues/151)

### Добавлено

- **Отправка в чат (CHAT-02):** `chats:send TARGET|--name NAME --text|--text-file` отправляет одно сообщение через `im.message.add`. По названию запись разрешена только при единственном точном совпадении в полном поиске; иначе `chat-not-found`, `chat-ambiguous` с кандидатами или `search-incomplete`, и ничего не отправляется. `--dry-run` проверяет адресат без записи. Потерянный ответ даёт `outcomeUnknown` без повтора; созданное сообщение читается по ID и сверяется с чатом. [#180](https://github.com/mesilov/bitrix24-cli/issues/180)

- **Поиск чата по названию:** `chats:find --name NAME` ищет групповые чаты (`im.search.chat.list`), проекты (`sonet_group.get` → `sgN`) и задачи по заголовку (→ `task:N`), потому что поиск чатов не возвращает чаты проектов и задач. Совпадения только по участнику скрыты; точные совпадения проекта и задачи подтверждаются как в `chats:resolve`. `data.selection` различает `unique`, `none`, `ambiguous`, `unavailable` и `incomplete` (exit 3); неполный источник не превращается в «не найдено». [#180](https://github.com/mesilov/bitrix24-cli/issues/180)

- **История чата за период (CHAT-01):** `chats:messages:list TARGET --period yesterday --timezone ZONE` или `--from/--to` возвращает сообщения интервала [from, to) с авторами, временем и ID. Обход идёт от последнего сообщения, а не от окна непрочитанных, и не меняет прочитанность. Порядок дат по ID не предполагается: полнота подтверждается только началом истории, иначе exit 3 с причиной (`message-budget-exhausted`, `page-error`, `output-limit` и др.). [#180](https://github.com/mesilov/bitrix24-cli/issues/180)

- **Адресат чата:** `chats:resolve TARGET` проверяет общий чат проекта (`sgN`, `group:N`), чат задачи (`task:N`) и групповой чат (`chatN`) по типизированному ID или ссылке портала. Ссылка разбирается локально; ссылка другого портала, голое число и личный диалог отклоняются до запросов. Недоступный чат возвращает `chat-unavailable`, а не пустой результат; strict-rest3 отклоняет REST 1.0 маршрут. [#180](https://github.com/mesilov/bitrix24-cli/issues/180)

- Подготовлен OpenSpec `add-unified-chat-access` с самостоятельным namespace `chats:*`: вход по URL/названию, история периода и отправка в чат проекта, задачи и произвольный чат. Зафиксированы планируемые CHAT-01/CHAT-02 и текущее покрытие JTBD; runtime ещё не реализован. В инструкциях проекта закреплена работа с GitHub только через неинтерактивный `gh`. [#180](https://github.com/mesilov/bitrix24-cli/issues/180)

- **Окна по дате создания и изменения:** `task:list` и `task:find` принимают `--created-window` и `--changed-window` с мнемониками `--deadline-window` (`today` … `this-quarter`). Окна идут на сервер REST 1.0 как `CREATED_DATE`/`CHANGED_DATE`, сочетаются между собой и с остальными критериями через AND и показывают границы в `meta.createdFilter`/`meta.changedFilter`. Пример: `b24cli task:list --group-id 42 --created-window this-quarter --json`. При `--api-policy strict-rest3` флаги отклоняются до запросов. [#186](https://github.com/mesilov/bitrix24-cli/issues/186)

- **Файловое логирование:** корневой объект `logging` в `config.json` включает суточный лог JSON Lines (`b24cli-{YYYY}{MM}{DD}.log` в `logs/` рядом с config, хранение 7 дней) при любом способе подключения. Пишутся начало и завершение команды, ошибки и события b24phpsdk с `runId`; выше `debug` о REST-вызовах только сводка, данные на `debug` ограничены, webhook и токены маскируются. Неверный `logging` не ломает команды и профили, `config:list` показывает статус и путь к файлу. Версии CLI без поддержки `logging` отклоняют такой `config.json`: перед их запуском удалите ключ. [#189](https://github.com/mesilov/bitrix24-cli/issues/189)

- **Скилл grill-me:** в `.agents/skills/` добавлены `grill-me` и обязательный для него `grilling` из mattpocock/skills (MIT, commit `fcf0071`). В `grill-me` добавлен запасной путь для агентов без инструмента `Skill` (Codex): прочитать `../grilling/SKILL.md`; остальное совпадает с upstream. Скилл проводит интервью по плану раундами перед подготовкой OpenSpec change; происхождение и лицензия лежат рядом со скиллами, требования — в `openspec/specs/agent-skills/`. [#190](https://github.com/mesilov/bitrix24-cli/issues/190)

- **Недельный отчёт (PM-09):** `task:report --group-id ID` показывает закрытые и новые за неделю, текущие задачи на контроле и количество в работе. По умолчанию весь проект и прошлая календарная неделя; `--responsible` сужает область. Период учитывает timezone/DST, неполные секции сохраняют строки и observedCount с неизвестным точным count. [#168](https://github.com/mesilov/bitrix24-cli/issues/168)
- Архивирован OpenSpec change `add-weekly-task-report` (`openspec/changes/archive/2026-11-26-add-weekly-task-report/`); требования `task:report` синхронизированы в новую основную спецификацию `task-weekly-report`, допуск команды после исторического MVP — в `task-mvp-scope`, PM-09 — в `task-workflows`. На живом портале не проверены отчёт по всему проекту и по исполнителю, пагинация, созданная, закрытая и повторно открытая задача; native smoke не запускался. [#168](https://github.com/mesilov/bitrix24-cli/issues/168)

- **Передача задач проекта:** `task:handover --group-id ID --responsible ID` передаёт все доступные незавершённые задачи текущего пользователя другому участнику; `--from ID` позволяет руководителю передать работу между двумя сотрудниками. Проверяются членство, полная выборка (включая точную границу бюджета) и результат каждого назначения; dry-run и отчёт сохраняют частичные/неизвестные исходы без автоматического повтора. Добавлен EMP-09, уточнён PM-04. [#162](https://github.com/mesilov/bitrix24-cli/issues/162)

- **Шаблоны задач:** `task:template:show`, `task:template:fields:list`, `task:template:add/update/delete` через REST 1.0 с нативными полями, JSON/plain и dry-run. Добавлен JTBD PM-08; неоднозначное подтверждение удаления отражается как partial (exit 3), доступность после запроса видна в JSON/human/plain. [#72](https://github.com/mesilov/bitrix24-cli/issues/72)

- **Проверка прав вебхука:** требования выбранной команды сверяются с разрешениями подключения; отдельный защищённый `state.json` хранит снимок на сутки. Смена credentials/манифеста обновляет проверку, нехватка scope блокирует только затронутую команду, а `auth:status` принудительно обновляет права и показывает диагностику в human/plain/JSON. При сбое сохраняется последний успешный снимок и применяется backoff 300 секунд. [#149](https://github.com/mesilov/bitrix24-cli/issues/149)

### Изменено

- Архивирован OpenSpec change `add-unified-chat-access`: спецификация `chat-access` перенесена в `openspec/specs/chat-access/`, материалы приёмки — в `openspec/changes/archive/2026-11-12-add-unified-chat-access/`. [#180](https://github.com/mesilov/bitrix24-cli/issues/180)

- Архивирован OpenSpec change серверных фильтров `task:list` после merge MR #210 в `dev`: требования о серверном `REAL_STATUS`, окнах `--created-window`/`--changed-window` и сообщениях локального обхода в stderr перенесены в `openspec/specs/cli-experience/`, `task-deadline-windows/` и `task-console-runtime/`; change лежит в `openspec/changes/archive/2026-11-12-extend-task-list-server-filters/`. Перевод новых окон в skill задач остаётся открытой задачей 6.4 до выпуска флагов. [#186](https://github.com/mesilov/bitrix24-cli/issues/186)

- Архивирован OpenSpec change исправления окна непрочитанных в `task:chat:list` после merge MR #203 в `dev`: требование «Task chat history starts from the latest message» перенесено в `openspec/specs/task-console-runtime/`, change лежит в `openspec/changes/archive/2026-11-12-fix-task-chat-unread-window/`. [#202](https://github.com/mesilov/bitrix24-cli/issues/202)

- Архивирован OpenSpec change обязательной метки типа при назначении issue в milestone после merge MR #206 в `dev`; delta specs нет, актуальные спецификации не менялись. [#205](https://github.com/mesilov/bitrix24-cli/issues/205)

- **Правила мейнтейнера:** при назначении issue в milestone обязательно ставится метка типа (`bug`, `enhancement` или `documentation`) по анализу содержания issue; без метки milestone не назначается. Проверка метки добавлена в разбор issue и в проверки перед MR. [#205](https://github.com/mesilov/bitrix24-cli/issues/205)

- Архивирован OpenSpec change файлового логирования после merge MR #195 в `dev`: новая спецификация `cli-logging` и требования к `logging` в `connection-configuration` перенесены в `openspec/specs/`, change лежит в `openspec/changes/archive/2026-11-12-add-file-logging/`. [#189](https://github.com/mesilov/bitrix24-cli/issues/189)

- Архивирован OpenSpec change шага проверки сценариев issue сырыми запросами к REST API после merge MR #194 в `dev`; delta specs нет, актуальные спецификации не менялись. [#192](https://github.com/mesilov/bitrix24-cli/issues/192)

- Завершённый OpenSpec change обновления Symfony-пакетов архивирован после merge MR #197 в `dev` и 13 успешных CI checks на проверенном head; `composer audit` без advisories. [#196](https://github.com/mesilov/bitrix24-cli/issues/196)

- **Правила мейнтейнера:** добавлен шаг проверки сценариев issue сырыми запросами к REST API Битрикс24 до фиксации design/spec/tasks — условия релевантности, передача webhook без argv, только чтение по умолчанию, запись только в тестовой группе с cleanup, фиксация в `design.md` и повтор при verify. В `AGENTS.md` и скилл перенесено правило «только `gh` в неинтерактивном режиме». [#192](https://github.com/mesilov/bitrix24-cli/issues/192)

- Спецификации выборочной передачи EMP-09/PM-04 синхронизированы после merge MR #166; change расширения task:handover архивирован с evidence исправления P2 review и 15 успешных checks на проверенном head. [#165](https://github.com/mesilov/bitrix24-cli/issues/165)

- **Выборочная передача задач (EMP-09/PM-04):** `task:handover` поддерживает `--source-status`, повторяемый `--exclude-id` и `--target-status` для пяти достижимых состояний, включая завершение и контроль. Проверяются ответственный, проект и ожидаемый статус; результаты назначения и переходов отражаются отдельно, без автоматических повторов. Обновлены JTBD, справка и проверки. [#165](https://github.com/mesilov/bitrix24-cli/issues/165)

- Завершённый change передачи задач проекта архивирован после merge MR #163 в `dev`, исправления P2 review и 15 успешных CI checks на проверенном head. Актуальные EMP-09, PM-04 и task-project-handover сохранены в `openspec/specs/`; receipt и границы portal-приёмки находятся в архиве. [#162](https://github.com/mesilov/bitrix24-cli/issues/162)

- Требования пяти команд шаблонов задач и JTBD PM-08 синхронизированы в `task-templates`; завершённый change архивирован после merge MR #160 в `dev`, ссылки JTBD переведены на актуальную спецификацию. [#72](https://github.com/mesilov/bitrix24-cli/issues/72)

- Завершённый OpenSpec change правил мейнтейнера архивирован после merge MR #157 в `dev`, проверки changelog, успешного CI текущего head и снятия замечания review. [#156](https://github.com/mesilov/bitrix24-cli/issues/156)
- **Правила мейнтейнера:** каждый MR требует собственной содержательной записи changelog со ссылкой на issue. Через пять минут после открытия проверяются reviews, inline threads и обсуждение; перед merge все замечания должны быть сняты, активные запросы изменений отсутствовать, а обязательные GitHub CI checks — завершиться SUCCESS на текущем head SHA. [#156](https://github.com/mesilov/bitrix24-cli/issues/156)
- Требования сетевых повторов установщика и условных команд установки синхронизированы в `binary-distribution`; завершённый OpenSpec change архивирован после merge #155 и успешных post-merge проверок. [#151](https://github.com/mesilov/bitrix24-cli/issues/151)
- Требования проверки scope вебхука синхронизированы в актуальную спецификацию `connection-scope-validation`; завершённый OpenSpec change архивирован после доставки MR #150 в `dev` и устранения всех замечаний review. [#149](https://github.com/mesilov/bitrix24-cli/issues/149)
- Финальные receipts выпуска 0.2.0 и завершённый OpenSpec релиза архивированы после production/native/public-install проверки ([#109](https://github.com/mesilov/bitrix24-cli/issues/109)).

## [0.2.0] — 2026-10-14

В CLI теперь 56 публичных команд: 43 для задач, 4 для сотрудников, 5 для подключений, `doctor:problem-trajectory` и 3 общие команды.

### Добавлено

- **Жизненный цикл задачи:** `task:start`, `task:pause`, `task:defer`, `task:renew`, `task:complete`, `task:approve`, `task:disapprove`. Проверяются права действия и подтверждённый результат; частичное выполнение и неизвестный результат записи отражаются явно. [#60](https://github.com/mesilov/bitrix24-cli/issues/60)
- **Результаты задач:** `task:result:add`, `task:result:list`, `task:result:update`, `task:result:delete`. [#61](https://github.com/mesilov/bitrix24-cli/issues/61)
- **Мои задачи:** `task:my --user ID` с фильтром `--open`, границей `--due-before` и ограничением обхода `--max-scan`. ID исполнителя задаётся явно. [#118](https://github.com/mesilov/bitrix24-cli/issues/118)
- **Время задачи в статусах:** `task:status:durations` учитывает повторные открытия и границу `--as-of`. Суббота и воскресенье исключаются по серверному offset `created`; результаты каждого статуса представлены в `seconds`, `hours` и `days`. Часы и дни округляются независимо до двух знаков, день равен 24 часам. При недоказанной полноте возвращаются `complete=false`, неизвестные суммы `null` и exit code 3. Это календарное время, а не трудозатраты. [#121](https://github.com/mesilov/bitrix24-cli/issues/121), [#136](https://github.com/mesilov/bitrix24-cli/issues/136)
- **Сотрудники:** `users:current`, `users:find`, `users:colleagues`, `users:manager`. В профилях поддержаны `observerId`, `managerId`, `autoAddObserver`; наблюдатель может добавляться после создания задачи с сохранением подтверждённого ID при частичном выполнении. [#63](https://github.com/mesilov/bitrix24-cli/issues/63)
- **Фильтрация по роли:** `--role responsible|accomplice|creator|auditor` в `task:list` и `task:find`. Роль относится к пользователю подключения и сочетается с остальными критериями через AND. [#68](https://github.com/mesilov/bitrix24-cli/issues/68)
- **Календарные фильтры сроков:** `--deadline-window`, `--overdue`, `--timezone` в `task:list` и `task:find`; совместимы с фильтрами проекта, роли и названия. [#95](https://github.com/mesilov/bitrix24-cli/issues/95)
- **Теги:** повторяемый `--tag` в `task:add`/`task:update` и `--clear-tags` в `task:update`. Явный набор заменяет теги; отсутствие опции сохраняет их. [#71](https://github.com/mesilov/bitrix24-cli/issues/71)
- **Пользовательские поля:** `--user-fields`/`--user-fields-file` для создания и изменения задач; обязательные custom-поля отправляются при создании одним REST 1.0 вызовом. [#58](https://github.com/mesilov/bitrix24-cli/issues/58)
- **Локальные вложения:** `task:file:attach --file PATH --folder-id ID` загружает файл на Диск и прикрепляет к задаче. Поддержаны `--name`, потоковая передача, лимит по умолчанию 500 MB и сохранение Disk ID для восстановления после частичной привязки. [#62](https://github.com/mesilov/bitrix24-cli/issues/62)
- **Диагностика нехватки CLI:** `doctor:problem-trajectory` хранит обезличенные локальные карточки, показывает состояние и выполняет анализ снимков. Реальный endpoint отправки не включён. [#96](https://github.com/mesilov/bitrix24-cli/issues/96)
- **Общая справка и сведения о приложении:** `--help`/`-h` показывают назначение, полный каталог, глобальные опции и примеры задач; `--about` — версию, автора, лицензию и ссылки. Оба режима работают без подключения. [#100](https://github.com/mesilov/bitrix24-cli/issues/100)
- **Установка macOS/Linux:** POSIX installer проверяет SHA-256 и версию до замены бинарника, поддерживает свой каталог установки и `--no-modify-path`. [#28](https://github.com/mesilov/bitrix24-cli/issues/28)
- **Промежуточные сборки и RC:** ручной выбор снимков `dev` через ветку `builds`, теги `MAJOR.MINOR.PATCH-rc-N`, три native платформы и архивы с `SHA256SUMS`. RC не публикует Release и не меняет latest. [#109](https://github.com/mesilov/bitrix24-cli/issues/109)

### Изменено

- **Вся CLI-справка на русском:** заголовки, аргументы, опции, значения по умолчанию, примеры и ограничения. `completion`, `help`, `list` объединены в первый блок «Общие». Имена команд, флагов и API/JSON-полей сохранены. [#113](https://github.com/mesilov/bitrix24-cli/issues/113)
- **Читаемый вывод задач:** статусы, адаптация к ширине терминала, явные результаты полного и частичного обхода. Поиск совмещает название, ID, ответственного, статус, срок и JSON-фильтр через AND; JSON/TSV-контракты сохранены. [#12](https://github.com/mesilov/bitrix24-cli/issues/12)
- **README и руководства:** короткая входная страница, установка по платформам, подключение и конфигурация, 13 таблиц «Команда / Назначение / Пример». Детали вынесены в руководства установки, подключений, конфигурации, задач и сотрудников. Карта CLI актуализирована для 56 команд. [#134](https://github.com/mesilov/bitrix24-cli/issues/134)
- **Документация сценариев:** сохранены 22 JTBD с ролями, командами, статусами реализации, ссылками на тесты и границами покрытия; их актуализация обязательна при изменении связанных команд. [#80](https://github.com/mesilov/bitrix24-cli/issues/80), [#105](https://github.com/mesilov/bitrix24-cli/issues/105)
- **Сопровождение:** OpenSpec-трассировка и архивы завершённых изменений, обязательная запись CHANGELOG для PR по issue, ручные сборки и отдельная приёмка скачанных бинарников. [#65](https://github.com/mesilov/bitrix24-cli/issues/65), [#77](https://github.com/mesilov/bitrix24-cli/issues/77), [#78](https://github.com/mesilov/bitrix24-cli/issues/78), [#109](https://github.com/mesilov/bitrix24-cli/issues/109)

### Исправлено

- `task:list`/`task:find` обходят свежие задачи первыми (`id DESC`). В поиске доступен `--order`; неполный результат сообщает сортировку, объём обхода и необходимость увеличить `--max-scan`. [#64](https://github.com/mesilov/bitrix24-cli/issues/64)
- `connection:add` отклоняет существующий alias до ввода webhook и сообщает, что параметры не применены. Для изменения профиля документировано повторное создание. [#59](https://github.com/mesilov/bitrix24-cli/issues/59)
- Advanced-поля add/update проверяются по допустимости записи; `editable=false` не блокирует разрешённые поля создания. Обычный advanced dry-run работает без API. [#58](https://github.com/mesilov/bitrix24-cli/issues/58)
- Если `groupId=null` в REST 3.0 list, принадлежность проекту проверяется чтением карточки по заранее выбранному маршруту. Непроверенные данные дают partial result. [#60](https://github.com/mesilov/bitrix24-cli/issues/60)
- Обход истории `tasks.task.history.list` завершён при отсутствии `next`; `total` не обязателен. Уточнены границы текущей жизни задачи, повторные открытия и сохранение более ранней истории. [#121](https://github.com/mesilov/bitrix24-cli/issues/121)
- Устранены пять предупреждений strict-валидации OpenSpec без изменения CLI/API-контрактов. [#114](https://github.com/mesilov/bitrix24-cli/issues/114)

### Ограничения выпуска

- Полная portal-матрица прав, независимая проверка принадлежности вложений и полнота навигации учёта времени не подтверждены во всех случаях. #42 закрыто по решению пользователя после остановки проверок; это не означает полной приёмки. [#42](https://github.com/mesilov/bitrix24-cli/issues/42)
- По умолчанию CLI разрешает объявленные маршруты REST 3.0, REST 1.0 и IM. Только явно выбранный `--api-policy strict-rest3` запрещает non-v3 команды: `policy-denied`, exit code 4, без API-запросов.
- Архивы предназначены для Linux amd64, macOS arm64 и Windows amd64. macOS Developer ID/notarization и Windows Authenticode не заявляются. [#25](https://github.com/mesilov/bitrix24-cli/issues/25)
- Проверки RC, окончательной версии `0.2.0` и публикации Release фиксируются отдельно. Агентский скилл обновлён на все 56 команд: [PR #9](https://github.com/mesilov/bitrix24-cli-skill/pull/9) merged, [#6](https://github.com/mesilov/bitrix24-cli-skill/issues/6) закрыто.

### Предрелизная проверка

Кандидат `0.2.0-rc-2` (source `6931fd0440143878f6a19601bd87bbcfd51cbe70`) прошёл [сборку трёх платформ](https://github.com/mesilov/bitrix24-cli/actions/runs/38545765746) и [проверку скачанных бинарников](https://github.com/mesilov/bitrix24-cli/actions/runs/38548634484): 56 команд, 112 command-help вызовов, 125 CLI запусков и сверка 56 примеров на каждой ОС. Source CI: 825 тестов / 13 125 assertions. Это приёмка кандидата; опубликованная стабильная 0.2.0 получает собственные артефакты и проверку.

### Финальный выпуск

[Release 0.2.0](https://github.com/mesilov/bitrix24-cli/releases/tag/0.2.0) опубликован 14 октября 2026 и назначен latest. Source SHA: `6bba00c0599913a9f5cb0751bdf0d5dd7d7c489b`. [Production CI](https://github.com/mesilov/bitrix24-cli/actions/runs/38551708207): 6/6 jobs success. [Финальные бинарники](https://github.com/mesilov/bitrix24-cli/actions/runs/38554068826): 3/3 native платформы, 56 команд, 112 help-вызовов и 125 CLI запусков каждая. [Публичная установка Linux/macOS](https://github.com/mesilov/bitrix24-cli/actions/runs/38554073724) и все version/latest ссылки проверены.

## [0.1.0] — 2026-10-12

Первая версия CLI для работы с задачами Битрикс24.

### Добавлено

- **30 команд задач:** создание, карточка, список и поиск по заголовку; изменение полей,
  ответственного и срока; удаление, схема полей и права пользователя.
- Чат задачи: чтение, отправка, изменение и удаление сообщений; прикрепление
  существующих файлов Диска по ID.
- Учёт времени: контекст, список, добавление, изменение и удаление записей.
- Чек-листы и вложенные пункты: создание, чтение, изменение, выполнение,
  возобновление и удаление. Управление участниками и чтение истории изменений.
- Именованные подключения: `connection:add/list/show/use/remove`, выбор через
  `--profile`, явный dotenv через `--env-file` и process webhook для автоматизации.
  Секреты хранятся отдельно от metadata, с Unix permissions или Windows ACL.
- Defaults создания задачи в профиле: `groupId`, `creatorId`, `responsibleId`,
  `allowsTimeTracking`; явно заданные поля имеют приоритет.
- Поле группы `--group-id`, фильтрация списка и поиска, ограниченный обход данных
  и признаки неполного результата. Advanced JSON и файловый ввод.
- Обычный вывод, JSON envelope и plain/TSV, справка и shell completion,
  режим без диалогов, `--dry-run`, подтверждение удаления и явные коды ошибок.
- Политики `task-v3`/`strict-rest3`, проверки привязки связанных объектов,
  timeout и прерывание; учёт подтверждённых шагов и неизвестного результата записи.
- Сжатые standalone-пакеты Linux amd64, macOS arm64 и Windows amd64 с PHP runtime,
  production-зависимостями, metadata, license notices и `SHA256SUMS`.
  Конечный macOS executable проходит strict проверку ad-hoc подписи.
- Изолированное Docker/Make окружение для Git worktree, unit и per-command
  integration suites, четыре CI-линтера и native packaging/acceptance matrix.
- [bitrix24-cli-license](LICENSE) на основе BSD-3-Clause, Copyright © 2026
  Maksim Mesilov <mesilov.maxim@gmail.com> и уведомление о владельцах товарных знаков.
  Полный текст поставляется в каждом архиве как `BITRIX24-CLI-LICENSE.txt`;
  исходные лицензии сторонних компонентов сохранены отдельно.

### Область сборки

- Проверенные native системы: Debian 12 amd64, macOS 15 arm64 и Windows Server 2022 amd64.
  Архивы Linux arm64 и macOS Intel пока не предоставляются.
- Некоторые операции используют явно выбранные REST 1.0/IM маршруты;
  `strict-rest3` отклоняет их до обращения к API.
- Полная denied-role матрица, history/elapsedTime completeness, независимая проверка
  file membership, передача задачи второму пользователю и native REST3 auditors
  остаются в [#42](https://github.com/mesilov/bitrix24-cli/issues/42), milestone 0.2.0.
- Проверка CI через реальный внешний fork остаётся в
  [#41](https://github.com/mesilov/bitrix24-cli/issues/41), milestone 0.2.0.
- Lifecycle/result и остальные 29 post-MVP операций остаются вне этой сборки.
  Developer ID/notarization пока не выполняются.

[Подробные границы приёмки и evidence](docs/rc-0.1.0.md).

[Unreleased]: https://github.com/mesilov/bitrix24-cli/commits/dev
[0.1.0]: https://github.com/mesilov/bitrix24-cli/milestone/1

[0.2.0]: https://github.com/mesilov/bitrix24-cli/releases/tag/0.2.0
