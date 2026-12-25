<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Application\Task;

/**
 * One im.counters.get observation for the connection user (#148).
 *
 * Counters merge the TASKS_TASK, CHAT_MUTED and nested CHANNEL_COMMENT sections (#254) by chat ID; a chat
 * whose sections disagree is a conflict and stays unknown. A chat absent from complete sections has zero unread messages; once a
 * section is missing, malformed or cut by the entry limit, absence proves nothing. TASKS_TASK_UNREAD is
 * the separate manual "unread" marker set: it never adds to a counter. The portal does not list marks of
 * nested chats there, so a missing mark is a confirmed "no" only for a chat counted in TASKS_TASK.
 */
final readonly class UnreadCounterSnapshot
{
    public const ENTRY_LIMIT = 10000;

    public const SOURCE = 'im.counters.get';

    /**
     * @param array<int, int>       $counters    chat ID => non-negative unread counter
     * @param array<int, true>      $conflicts   chat IDs with disagreeing counters
     * @param array<int, true>|null $manualMarks chat IDs marked unread by hand; null when the section is unavailable
     * @param array<int, true>      $markable    chat IDs counted in TASKS_TASK, whose missing mark proves "not marked"
     * @param list<string>          $reasons     snapshot-wide incompleteness reasons
     */
    public function __construct(
        public array $counters,
        public array $conflicts,
        public ?array $manualMarks,
        public array $markable,
        public bool $countersComplete,
        public int $processedEntries,
        public string $observedAt,
        public array $reasons,
    ) {
    }

    /**
     * Unread counter of the chat, or null when the snapshot cannot prove it.
     */
    public function counter(int $chatId): ?int
    {
        if (isset($this->conflicts[$chatId])) {
            return null;
        }

        return $this->counters[$chatId] ?? ($this->countersComplete ? 0 : null);
    }

    public function conflict(int $chatId): bool
    {
        return isset($this->conflicts[$chatId]);
    }

    public function manuallyMarkedUnread(int $chatId): ?bool
    {
        if ($this->manualMarks === null) {
            return null;
        }

        return isset($this->manualMarks[$chatId]) ? true : (isset($this->markable[$chatId]) ? false : null);
    }

    /**
     * @param list<string> $reasons all unread reasons of the run, snapshot-wide and per task
     * @param bool         $marksKnown whether every returned task has a confirmed manual mark state
     */
    public function metadata(array $reasons, bool $marksKnown = true): array
    {
        return [
            'source' => self::SOURCE,
            'observedAt' => $this->observedAt,
            'countersComplete' => $this->countersComplete,
            'manualMarksComplete' => $this->manualMarks !== null && $marksKnown,
            'processedEntries' => $this->processedEntries,
            'entryLimit' => self::ENTRY_LIMIT,
            'reasons' => $reasons,
        ];
    }
}
