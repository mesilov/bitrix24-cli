<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Infrastructure\Bitrix24;

use Bitrix24\CLI\Application\Clock;
use Bitrix24\CLI\Application\Task\Port\UnreadCounterGateway;
use Bitrix24\CLI\Application\Task\UnreadCounterSnapshot;

/**
 * REST 1.0 im.counters.get (scope im). CHAT_MUTED and the *_UNREAD id lists are documented; the task
 * sections TASKS_TASK (chat ID => counter) and TASKS_TASK_UNREAD (chat ID list) were observed on two
 * portals and are accepted only in exactly those forms. Chats nested in another chat, such as task chats
 * of a collab, are counted only in CHANNEL_COMMENT (parent chat ID => chat ID => counter).
 * See openspec changes add-task-unread-state and fix-unread-collab-task-chats.
 */
final readonly class Rest1ImCounterAdapter implements UnreadCounterGateway
{
    private const TASK_SECTION = 'TASKS_TASK';

    private const MUTED_SECTION = 'CHAT_MUTED';

    private const NESTED_SECTION = 'CHANNEL_COMMENT';

    private const MANUAL_SECTION = 'TASKS_TASK_UNREAD';

    public function __construct(private ApiTransport $api, private Clock $clock)
    {
    }

    public function snapshot(): UnreadCounterSnapshot
    {
        $result = $this->api->call('im.counters.get', 1, [])->result;
        $observedAt = $this->clock->now()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        $reasons = [];
        $counters = [];
        $conflicts = [];
        $markable = [];
        $processed = 0;
        $countersComplete = true;
        $budgetExhausted = false;
        foreach ($this->entries($result) as $entry) {
            if ($entry !== null && $processed >= UnreadCounterSnapshot::ENTRY_LIMIT) {
                $budgetExhausted = true;
                break;
            }

            [$section, $key, $value] = $entry ?? [null, null, null];
            $processed += $entry === null ? 0 : 1;
            $chatId = $this->id($key);
            if ($chatId === null || !is_int($value) || $value < 0) {
                $countersComplete = false;
                $reasons[] = 'unread-counter-schema-unsupported';
                continue;
            }

            if ($section === self::TASK_SECTION) {
                $markable[$chatId] = true;
            }

            if (isset($counters[$chatId]) && $counters[$chatId] !== $value) {
                $conflicts[$chatId] = true;
                continue;
            }

            $counters[$chatId] = $value;
        }

        $manual = null;
        $list = $result[self::MANUAL_SECTION] ?? null;
        if (!$budgetExhausted && is_array($list) && array_is_list($list)) {
            $manual = [];
            foreach ($list as $value) {
                if ($processed >= UnreadCounterSnapshot::ENTRY_LIMIT) {
                    $budgetExhausted = true;
                    $manual = null;
                    break;
                }

                $processed++;
                $chatId = $this->id($value);
                if ($chatId === null) {
                    $manual = null;
                    break;
                }

                $manual[$chatId] = true;
            }
        }

        if ($budgetExhausted) {
            $countersComplete = false;
            $reasons[] = 'unread-counter-budget-exhausted';
        }

        if ($manual === null) {
            $reasons[] = 'manual-unread-state-unavailable';
        }

        return new UnreadCounterSnapshot($counters, $conflicts, $manual, $markable, $countersComplete, $processed, $observedAt, array_values(array_unique($reasons)));
    }

    /**
     * Counter entries of all sections as [section, chat ID, counter]; null stands for an unsupported (part of a) section.
     *
     * @return iterable<array{0: string, 1: int|string, 2: mixed}|null>
     */
    private function entries(array $result): iterable
    {
        foreach ([self::TASK_SECTION, self::MUTED_SECTION] as $section) {
            yield from $this->section($section, $result[$section] ?? null);
        }

        $nested = $result[self::NESTED_SECTION] ?? null;
        if (!$this->isMap($nested)) {
            yield null;
            return;
        }

        foreach ($nested as $parentId => $map) {
            yield from $this->section(self::NESTED_SECTION, $this->id($parentId) === null ? null : $map);
        }
    }

    /**
     * @return iterable<array{0: string, 1: int|string, 2: mixed}|null>
     */
    private function section(string $section, mixed $map): iterable
    {
        if (!$this->isMap($map)) {
            yield null;
            return;
        }

        foreach ($map as $key => $value) {
            yield [$section, $key, $value];
        }
    }

    /**
     * An empty section arrives as []; a non-empty list is not an ID => value map.
     *
     * @phpstan-assert-if-true array<int|string, mixed> $value
     */
    private function isMap(mixed $value): bool
    {
        return is_array($value) && ($value === [] || !array_is_list($value));
    }

    private function id(mixed $value): ?int
    {
        if (is_string($value) && preg_match('/^[1-9]\d{0,17}$/', $value) === 1) {
            $value = (int) $value;
        }

        return is_int($value) && $value >= 1 ? $value : null;
    }
}
