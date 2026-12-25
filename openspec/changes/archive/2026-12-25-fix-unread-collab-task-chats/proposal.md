## Why

`task:list --unread` не находит задачи коллаб с непрочитанными сообщениями, но возвращает exit 0 и `meta.complete=true`. Автоматизация делает неверный вывод, что непрочитанных нет. Дефект найден при приёмке `0.3.0-rc-3`.

## What Changes

- Читать счётчики вложенных чатов из раздела `CHANNEL_COMMENT` того же ответа `im.counters.get`. Новых запросов нет.
- Считать отсутствующий или нераспознанный `CHANNEL_COMMENT` неполным результатом (exit 3), как остальные разделы счётчиков.
- Возвращать `manuallyMarkedUnread=null`, если портал не позволяет подтвердить отсутствие ручной метки: для чатов задач коллаб и чатов без звука. `manualMarksComplete` в этом случае `false`, код выхода не меняется.

## Capabilities

### New Capabilities
Нет.

### Modified Capabilities
- `task-chat-state`: источник счётчиков дополнен вложенными чатами; уточнено, когда ручная метка неизвестна.

## Impact

`Rest1ImCounterAdapter`, `UnreadCounterSnapshot`, `TaskListScanner`, unit-тесты, `docs/task-usage.md`, `docs/task-jtbd.md`, агентский скилл, CHANGELOG. Команды, флаги, маршруты и права вебхука не меняются.

## GitHub issues

- [#254](https://github.com/mesilov/bitrix24-cli/issues/254) — весь объём change; milestone `0.3.0`, label `bug`.
- [#148](https://github.com/mesilov/bitrix24-cli/issues/148) — исходная функция; этот change исправляет найденный при её приёмке дефект.
