# Агентский скилл b24cli

[Обзор CLI](../README.md) · [Карта команд](cli-command-map.md) · [Вход и профили](auth.md)

Скилл `bitrix24-cli` учит AI-агента работать с Битрикс24 через публичные команды
`b24cli`: задачи и комментарии, чаты и созвоны, сотрудники, База знаний 2.0. Один пакет
подходит для Claude Code, Codex и OpenCode. Он лежит в
[`skills/bitrix24-cli`](../skills/bitrix24-cli/SKILL.md) и описывает команды той же версии CLI.

В скилле нет порталов, ID, ролей и собственных значений по умолчанию. Если команды
для запроса нет, агент останавливается и сообщает об этом, а не обходит CLI.

## Установка

Сначала [установите b24cli](install.md) и выполните [вход](auth.md#первый-запуск).
Затем скопируйте **весь каталог** скилла туда, где его ищет ваш агент:

| Агент | Для пользователя | Для проекта |
| --- | --- | --- |
| Claude Code | `~/.claude/skills/bitrix24-cli/` | `.claude/skills/bitrix24-cli/` |
| Codex | `~/.agents/skills/bitrix24-cli/` | `.agents/skills/bitrix24-cli/` |
| OpenCode | `~/.config/opencode/skills/bitrix24-cli/` | `.opencode/skills/bitrix24-cli/` |

Пример для Claude Code на Linux и macOS. Ветка `main` соответствует последнему релизу:

```sh
git clone --depth 1 https://github.com/mesilov/bitrix24-cli.git b24cli-source
mkdir -p "$HOME/.claude/skills"
cp -R b24cli-source/skills/bitrix24-cli "$HOME/.claude/skills/"
```

Для другого агента замените каталог назначения. Чтобы взять скилл определённой
версии, добавьте к `git clone` опцию `--branch` с тегом из `b24cli --version`.

Вызов: `/bitrix24-cli` в Claude Code, `$bitrix24-cli` в Codex или обычный запрос
о задачах Битрикс24.

## Обновление

Обновляйте скилл вместе с CLI. Удалите прежний каталог `bitrix24-cli` и скопируйте
новый: копирование поверх оставит справочники, которых в новой версии уже нет.

## Лицензия

Скилл распространяется по лицензии [MIT](../skills/bitrix24-cli/LICENSE), отдельно
от лицензии CLI.
