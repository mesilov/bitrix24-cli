# Контракт транспорта b24cli

## Версия и установка

Скилл лежит в репозитории CLI рядом с кодом и описывает команды той же версии.
Возьми скилл из тега, который совпадает с `b24cli --version`. Возможности
установленного бинаря подтверждает его справка, а не номер версии.

Бинарь включает runtime; PHP, Composer и Docker для запуска не нужны. Архивы для
Linux amd64, macOS arm64 и Windows amd64 — в
[последнем релизе](https://github.com/mesilov/bitrix24-cli/releases/latest),
установка и проверка SHA-256 — в
[инструкции](https://github.com/mesilov/bitrix24-cli/blob/main/docs/install.md).
Не устанавливай и не обновляй бинарь без поручения пользователя.

## Учётные данные

Для разового вызова выбери один источник явно:
`--env-file PATH` для dotenv или `--profile NAME` для сохранённого профиля.
Эти selectors сильнее credentials из окружения и взаимоисключающие.
Ошибка выбранного источника не переключает CLI на другое подключение.

```sh
b24cli --env-file "/absolute/path/to/.env.local" \
  task:list --max-scan 100 --limit 10 --json
b24cli --profile NAME task:list --max-scan 100 --limit 10 --json
```

В PowerShell:

```powershell
b24cli.exe --env-file 'C:\Private Config\.env.local' task:list --max-scan 100 --limit 10 --json
```

Файл содержит `BITRIX24_WEBHOOK=…`, без shell-команд. Его разбирает CLI;
выполнять `source .env.local` не требуется. Не выводи файл или переменную с
webhook и не вставляй webhook в аргументы команды. `--config` предназначен
для несекретного JSON с ключами `timeout`, `apiPolicy`, `profile`, `maxUploadBytes`.

`profile` внутри `--config` также выбирает сохранённый профиль;
`--profile` переопределяет его, а `--env-file` конфликтует с ним.
Для разового выбора файла не добавляй profile в runtime config.

Без явного selector CLI выбирает: process `BITRIX24_WEBHOOK`, затем alias
`BITRIX24_PHP_SDK_PLAYGROUND_WEBHOOK`, затем `B24CLI_ENV_FILE`,
`B24CLI_PROFILE`, сохранённый `defaultProfile`.
Одновременно непустые `B24CLI_ENV_FILE` и `B24CLI_PROFILE` без явного selector
дают configuration-error. Standalone-бинарь не ищет dotenv в cwd,
рядом с executable или внутри пакета. Рекомендуемый способ — явный selector.

`--profile default` означает профиль с alias `default`;
это не специальное имя для подключения из окружения.

## Сохранённые подключения

`auth:*` отвечают за вебхук и выбор портала, `config:*` — за несекретные
настройки. К порталу обращаются только `auth:login` и `auth:status`.
Для разового чтения с `--env-file` создавать или переключать сохранённый
профиль не требуется. Меняй локальные профили, когда это входит в запрос.
Полная карта этих команд — в [commands.md](commands.md).

Каталог выбирается через `--config-dir PATH`, затем `B24CLI_CONFIG_DIR`.
По умолчанию Linux/macOS используют абсолютный `$XDG_CONFIG_HOME/b24cli`
либо `$HOME/.config/b24cli`; Windows — `%APPDATA%\b24cli`.
CLI хранит metadata в `config.json`, а webhook — отдельно в credential file.
Webhook хранится plaintext с ограниченными правами доступа.

`auth:login NAME` принимает скрытый ввод в TTY; для automation:

```sh
b24cli auth:login NAME --webhook-stdin -n < /secure/webhook.txt
```

Этот stdin содержит только webhook URL, без `BITRIX24_WEBHOOK=`.
Команда проверяет вебхук на портале до сохранения; неверный не сохраняется.
`--skip-check` сохраняет без сети. Существующий профиль отклоняется без
`--replace`; с ним меняется только вебхук, настройки профиля остаются.
Первый профиль становится профилем по умолчанию, дальше его меняет только
`auth:switch NAME`; для разового выбора служит `--profile NAME`.
`auth:logout NAME` удаляет локальный профиль с настройками и credential file.
Отзыв webhook на портале не выполняется.

Если у пользователя нет вебхука, дай ссылку на
[инструкцию по созданию](https://github.com/mesilov/bitrix24-cli/blob/main/docs/auth.md#incoming-webhook).
Не проси прислать вебхук в чат: пользователь вводит его в `auth:login` сам.

## Права вебхука

CLI сверяет права вебхука с требованиями команды до запроса. `scope-missing`
(exit 4) называет недостающее право и блокирует только затронутую команду.

| Право | Для чего |
| --- | --- |
| `task` | Задачи, шаблоны, чаты задач |
| `user` | Поиск сотрудников, имена участников |
| `im` | `task:chat:*`, `chats:*`, `users:presence`, `task:list --unread` |
| `disk` | Загрузка локального файла в `task:file:attach` |
| `department` | `users:manager` |
| `sonet_group` | `task:handover`, `chats:find`, отправка по названию чата |
| `note` | `kb:*` |
| `call` | Необязательно: фактические участники созвона из AI Follow-up |

После изменения прав на портале выполни `b24cli auth:status --json`. Точное
соответствие — в [матрице разрешений](https://github.com/mesilov/bitrix24-cli/blob/main/docs/auth-scopes.md).
Нехватка прав — ошибка подключения, а не отсутствие возможности CLI.

## Defaults профиля

Выбранный профиль может иметь `default.task` с `groupId`, `creatorId`,
`responsibleId`, `allowsTimeTracking`. Defaults применяются только к
`task:add`; явные значения полей имеют приоритет. Через process credentials
или `--env-file` профильные defaults не применяются.
CLI не определяет автора/исполнителя по webhook. Скилл использует только
уже заданные пользователем значения; собственные defaults не вводит.

Профиль также может иметь `default.users.observerId`, `managerId`,
`autoAddObserver`. Только `autoAddObserver=true` добавляет default наблюдателя
после task:add, сохраняя существующих; требуется observerId. Ошибка после
создания даёт partial и TASK_ID: проверь задачу вместо повторения task:add.
Manager ID выбирается явно через `users:manager --source config`;
без этой опции команда использует оргструктуру. Env/process подключения
не наследуют default.users. Настройка — `config:set KEY VALUE`;
не редактируй служебный config вручную.

Команды используют права настроенного пользователя. При отказе доступа
сообщи ошибку CLI. Наличие команды не гарантирует доступ к данным
конкретного портала.

## Основные глобальные опции

| Опция | Контракт |
| --- | --- |
| `--json` | Один JSON envelope в stdout; диагностика в stderr. |
| `-h`, `--help` | Обзор без имени команды; с именем — её справка, без подключения. |
| `--about` | Назначение, версия, автор, лицензия, ссылки, без подключения. |
| `-V`, `--version` | Версия сборки. |
| `--plain` | TSV без заголовков; специальные символы экранируются. Взаимоисключается с `--json`. |
| `--timeout SECONDS` | HTTP timeout, по умолчанию 30 секунд, максимум 300. |
| `--api-policy task-v3\|strict-rest3` | Default task-v3 допускает объявленные дополнительные маршруты. Strict-rest3 отклоняет несовместимый план до подключения, exit 4. |
| `--config PATH` | Runtime JSON; `-` читает stdin. Credentials сюда не входят. |
| `--profile NAME` | Выбрать сохранённый профиль, сильнее credentials окружения. |
| `--env-file PATH` | Выбрать credential dotenv; нельзя смешивать с `--profile`. |
| `--config-dir PATH` | Указать каталог локальной конфигурации CLI. |
| `-n`, `--no-interaction` | Отключает интерактивные вопросы. |

Глобальные опции допустимы до и после имени команды.
Полный набор доступных опций уточняй через `b24cli help ИМЯ_КОМАНДЫ`.
`--` завершает разбор опций. `-q` скрывает полезный результат;
`--silent` скрывает также диагностику — не используй их для проверки результата.

## Текст, JSON и изменения

`--description-file`, `--text-file`, `--fields-file`, `--where-file`,
`--params-file`, `--user-fields-file` читают файл либо stdin (`-`). Используй файл для сложного
текста и JSON, чтобы кавычки, переводы строк и shell-подстановки не меняли ввод.
Один stdin нельзя одновременно использовать для нескольких источников.

`task:add` требует title; `creatorId` и `responsibleId` передаются явно либо
берутся из `default.task` выбранного профиля. Без них создание не проходит
валидацию. Basic flags
`--title`, `--creator`, `--responsible` и другие нельзя смешивать с advanced
режимом `--fields`/`--fields-file`. JSON использует имена полей, принимаемые
CLI, например `creatorId`. Допустимость полей проверяет CLI.
Если `allowsTimeTracking` не задан явно и отсутствует в выбранном профиле,
используется встроенный default `false`.

`task:update` отправляет только явно заданные поля; `--description=""`
очищает описание. Изменение статуса и произвольных полей в таком патче
не поддержано. Для статуса, участников, результатов, тегов и custom полей
есть явные команды/опции; контракты — в [рабочих сценариях](task-workflows.md).
Сроки передаются в ISO8601 с часовым поясом либо относительным днём и временем:
[сроки и периоды](deadline-windows.md).

`--dry-run` доступен у команд записи и удаления данных портала. Dry-run возвращает
`data.plan.steps` без записей, но может делать проверочные чтения с портала.

```sh
b24cli task:update 123 --title "Новое название" --dry-run --json
b24cli task:add --title "Пример задачи" --creator 1 --responsible 2 --dry-run --json
```

Удаление задач/их ресурсов в automation требует `--force`; на TTY CLI запрашивает подтверждение.
Этот флаг не отключает проверку привязки сообщения, записи времени или пункта
к задаче. Удаление пункта чек-листа затрагивает его subtree; план показывает IDs.

## Результат и exit code

JSON имеет структуру `{"data":…, "meta":…, "error":…}`,
`meta.schemaVersion=1`.

| Данные | Расположение |
| --- | --- |
| Списки | `data.items` |
| Сообщения чата / звонки | `data.items`, `data.calls` |
| Недельный отчёт | `data.closedTasks`, `data.awaitingControlTasks`, `data.newTasks`, `data.inProgressTasks` |
| Статья / базы знаний | `data.article`; `data.items` |
| Настройки | `data.settings` |
| Поиск пользователей / коллеги | `data.items` (исходные имена `ID`, `NAME` и другие) |
| Текущий пользователь / руководитель | `data.user`; у manager допустим null |
| Карточка | `data.task` |
| Поля метаданных | `data.items` |
| Права | `data.access` |
| Контекст времени | `data.time` |
| Одна мутация | `data.operation` |
| Lifecycle | `data.operation` и фактический `data.task.status` |
| Длительности статусов | `data.intervals`, `data.totals`, semantics в `meta` |
| Doctor | Зависит от action: см. [problem-trajectories.md](problem-trajectories.md). |
| Несколько шагов | `data.items`, подтверждённые/частичные результаты |
| Dry-run | `data.plan.steps` |

Успешный полный ответ имеет `error=null`. Ошибки могут возвращать `data=null`;
неполный результат может содержать полезные данные и `error.code=partial-result`.
Для операции с несколькими шагами проверяй результат каждого шага.

| Exit code | Значение |
| --- | --- |
| `0` | Подтверждённый результат в заявленной области выборки/операции. |
| `1` | Ошибка подключения, прав или выполнения. |
| `2` | Ошибка аргументов или локального ввода. |
| `3` | Неполная выборка или частично выполненные шаги. |
| `4` | Отказ проверки CLI или недоказанная привязка ресурса. |
| `130` | Прерывание или отказ подтверждения. |

Сохраняй exit code отдельно от JSON, включая ответы с полезными данными при
exit `3`. При `meta.outcomeUnknown=true` ответ на запись потерян; транспорт
не повторяет её автоматически.

## Полнота и пагинация

- `task:list`/`task:find`: `--id`, `--group-id`, `--responsible`, `--status`
  (кроме `declined`), `--role responsible|creator` и календарные окна сужают
  выборку на сервере. Поиск title, `--due-before` и роли `accomplice`/`auditor`
  проверяются локально при обходе: добавляй к ним `--group-id`. Маршрут и серверные
  условия показывает `meta.listRoute`. Default порядок id DESC.
  `--limit` режет вывод; `--all` снимает только этот лимит.
  `--max-scan` ограничивает обход, по умолчанию 10000.
  Проверяй `complete`, `scanned`, `matched`, `returned`, `limitApplied`, `reason`.
  Даже запрос с `--limit 1` может прочитать много страниц.
- `task:chat:list`: без `--all` возвращает окно сообщений; для обхода доступной
  истории используй `--all`, с бюджетом `--max-messages` (по умолчанию 10000).
  Проверяй `scope`, `complete`, `hasMore`, `reason`.
- `chats:messages:list`, `chats:calls:list`, `task:legacy:comment:list`,
  `task:report`, `task:handover`: свой бюджет обхода; exit 3 означает неполноту.
- `task:time:list`: обходит страницы в пределах бюджета 10000;
  явный `params.NAV_PARAMS.iNumPage` ограничивает scope выбранной страницей.
- `task:history:list`: при недоказанной навигации (`next`/`total`) выдаёт
  partial/exit `3`. История изменений не содержит переписку.
- `task:time:show`: поле `elapsedTime` — контекст задачи; оно не доказывает
  сумму всех записей времени. Отсутствующее поле может дать partial/exit `3`.
- Участники в `task:show`: недоступные users/поля сохраняют известные ID,
  возвращая null и partial/exit `3`. Запрашивай только нужные projections.
- `users:find`/`users:colleagues`: limit 50, max-scan 1000 по умолчанию;
  `--all` снимает только limit. Пустой полный список — exit 0; неполный — exit 3.
- `task:result:list`: limit/all/max-scan; результат остаётся в границах прав.
- `task:my`: явный user ID, limit 50, budget 10000; доступен только max-scan.

## Источники и недостаток возможностей

Источники команд и параметров — `b24cli list --raw` и
`b24cli ИМЯ_КОМАНДЫ --help` установленного бинаря.
Работай в пределах интерфейса CLI. При неподдержанном запросе следуй
правилу остановки из [SKILL.md](../SKILL.md) и
[регистрации карточки через doctor](problem-trajectories.md), если он доступен.
Без doctor предложи обычный [issue в bitrix24-cli](https://github.com/mesilov/bitrix24-cli/issues).
Служебные карточки/config и feedback transport доступны скиллу только через CLI.
