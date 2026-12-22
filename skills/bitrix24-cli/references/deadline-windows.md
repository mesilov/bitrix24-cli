# Сроки и периоды

Даты рассчитывает CLI. Скилл передаёт мнемонику и IANA timezone пользователя
и не вычисляет даты сам. Если нужного флага нет в справке установленного CLI,
следуй разделу «Если возможностей CLI недостаточно» в [SKILL.md](../SKILL.md).

## Назначить или перенести срок

| Запрос пользователя | Аргументы CLI |
| --- | --- |
| Создай задачу со сроком завтра в 18:00 | `task:add` + `--deadline-day tomorrow --deadline-time 18:00 --timezone TIMEZONE` |
| Поставь срок на понедельник следующей недели, 10:00 | `task:update TASK_ID` + `--deadline-day next-week-monday --deadline-time 10:00 --timezone TIMEZONE` |
| Перенеси дедлайн на пятницу в 17:00 | `task:deadline:set TASK_ID` + `--day friday --time 17:00 --timezone TIMEZONE` |
| Точный момент с часовым поясом | `--deadline ISO8601` либо `--at ISO8601` |

```sh
b24cli task:deadline:set 123 --day friday --time 17:00 --timezone Asia/Bishkek --dry-run --json
```

День: `today`, `tomorrow`, `day-after-tomorrow`, `monday` … `sunday` (ближайший
строго после сегодняшнего), `next-week-monday` … `next-week-sunday`, `YYYY-MM-DD`.
Время обязательно, часа по умолчанию нет: если пользователь его не назвал, спроси.
CLI отклоняет срок не позже текущего момента и время, которого нет или которое
повторяется при переходе DST. Вычисленный срок — в `meta.deadlineResolution`;
назови его пользователю.

## Выбрать задачи за период

| Запрос пользователя | Аргументы CLI |
| --- | --- |
| Дедлайн сегодня / завтра / вчера / позавчера | `--deadline-window today` / `tomorrow` / `yesterday` / `day-before-yesterday` |
| Дедлайн на этой / прошлой / следующей неделе | `--deadline-window this-week` / `last-week` / `next-week` |
| То же для месяца или квартала | `this-month`, `last-month`, `next-month`, `this-quarter`, `last-quarter`, `next-quarter` |
| Дедлайн в ближайшие 7 дней | `--deadline-window next-7-days` |
| Созданы вчера / в прошлом месяце | `--created-window yesterday` / `last-month` |
| Изменялись на этой неделе / за последние 7 дней | `--changed-window this-week` / `last-7-days` |
| Фактически завершены на этой неделе | `--closed-window this-week` |
| Завершены на прошлой неделе и сейчас закрыты | `--closed-window last-week --status completed` |
| Просроченные задачи | `--overdue` |
| Должны были закрыть вчера / на этой неделе | `--overdue` + `--deadline-window yesterday` / `this-week` |

```sh
b24cli task:list --group-id 42 --overdue --deadline-window this-week --timezone Asia/Bishkek --json
b24cli task:list --group-id 42 --closed-window this-week --timezone Asia/Bishkek --json
b24cli task:find --title "отчёт" --group-id 42 --created-window last-month --timezone Asia/Bishkek --json
```

Окна принимают `task:list` и `task:find`; у `task:my` есть только `--due-before`.
Подставляй известный ID проекта и timezone пользователя; 42 и Asia/Bishkek —
примеры, а не defaults. Если timezone неизвестен и влияет на смысл «сегодня»,
уточни его; без флага CLI использует TZ или timezone PHP окружения и сообщает
выбранный пояс в `meta`.

Неделя начинается в понедельник, месяц и квартал охватываются целиком, интервал —
`[from, to)`. `this-week` — календарная неделя, `next-7-days` — сегодня и ещё
шесть дней.

`--overdue` означает непустой deadline раньше текущего момента, исключает
completed/declined и включает deferred/supposedly_completed. Без `--overdue` окно
не ограничивает статус. «Должны были закрыть» относится к дедлайну, «закрыли» —
к `--closed-window`: не подменяй одно другим.

Разные окна, проект, роль, название и статус пересекаются через AND; каждое окно
задаётся один раз. Временные флаги нельзя смешивать с `--where`/`--where-file`
и `--due-before`; `--api-policy strict-rest3` их отклоняет с exit 4.
`--limit` ограничивает вывод, `--max-scan` — обход; `--all` не снимает бюджет.
При exit 3 или `complete=false` не заявляй полноту. Границы и timezone — в
`meta.deadlineFilter`, `meta.createdFilter`, `meta.changedFilter`, `meta.closedFilter`.
