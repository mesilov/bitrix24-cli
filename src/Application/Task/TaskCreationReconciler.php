<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Application\Task;

use Bitrix24\CLI\Application\Failure;
use Bitrix24\CLI\Application\Pause;
use Bitrix24\CLI\Application\RuntimeState;
use Bitrix24\CLI\Application\Task\Port\TaskGateway;

/**
 * Looks for a task whose creation response was lost, with read-only REST 3.0 tasks.task.list requests.
 * It never repeats the write and never deletes a task: one match is returned, anything else keeps the unknown outcome.
 */
final readonly class TaskCreationReconciler
{
    /** Seconds waited before each lookup. */
    public const PAUSES = [2.0, 3.0];
    /** Newest tasks read by one lookup. */
    public const LIMIT = 50;
    /** Allowance for a portal clock that runs behind the local one. */
    public const CLOCK_SKEW = 120;
    private const SELECT = ['id', 'title', 'creatorId', 'responsibleId', 'groupId', 'created'];

    public function __construct(private TaskGateway $tasks, private Pause $pause, private RuntimeState $state)
    {
    }

    /**
     * @param array{title: string, creatorId: int, responsibleId: int, groupId: ?int} $expected
     * @return array{taskId: int, reconciliation: array<string, mixed>}
     */
    public function reconcile(array $expected, \DateTimeImmutable $startedAt, Failure $failure): array
    {
        $createdFrom = $startedAt->modify('-' . self::CLOCK_SKEW . ' seconds');
        $lookups = 0;
        $status = 'not-found';
        foreach (self::PAUSES as $seconds) {
            try {
                $this->state->checkCancellation();
                $this->pause->wait($seconds);
                $this->state->checkCancellation();
                $lookups++;
                $page = $this->tasks->page([], self::SELECT, ['id' => 'DESC'], 0, self::LIMIT);
            } catch (Failure $lookupFailure) {
                if ($lookupFailure->exitStatus === 130) {
                    throw $this->unresolved($failure, 'interrupted', $lookups, $createdFrom, [], $lookupFailure);
                }

                throw $this->unresolved($failure, 'failed', $lookups, $createdFrom, []);
            }

            $matches = [];
            foreach ($page->items as $row) {
                if ($this->matches($row, $expected, $createdFrom)) {
                    $matches[] = (int) $row['id'];
                }
            }

            if (count($matches) === 1) {
                return ['taskId' => $matches[0], 'reconciliation' => $this->summary('found', $lookups, $createdFrom, $matches)];
            }

            if (count($matches) > 1) {
                throw $this->unresolved($failure, 'ambiguous', $lookups, $createdFrom, $matches);
            }

            $status = count($page->items) >= self::LIMIT && !$this->olderThanWindow($page->items[array_key_last($page->items)], $createdFrom) ? 'incomplete' : 'not-found';
        }

        throw $this->unresolved($failure, $status, $lookups, $createdFrom, []);
    }

    private function matches(mixed $row, array $expected, \DateTimeImmutable $createdFrom): bool
    {
        if (!is_array($row) || !is_int($row['id'] ?? null) || $row['id'] < 1 || ($row['title'] ?? null) !== $expected['title']) {
            return false;
        }

        foreach (['creatorId', 'responsibleId'] as $field) {
            if ($this->id($row[$field] ?? null) !== $expected[$field]) {
                return false;
            }
        }

        if ($this->id($row['groupId'] ?? null) !== $expected['groupId']) {
            return false;
        }

        $created = $this->date($row['created'] ?? null);
        return $created instanceof \DateTimeImmutable && $created >= $createdFrom;
    }

    /**
     * The window is covered when the oldest row of a full page was created before it started; an unreadable date is not proof.
     */
    private function olderThanWindow(mixed $row, \DateTimeImmutable $createdFrom): bool
    {
        $created = is_array($row) ? $this->date($row['created'] ?? null) : null;
        return $created instanceof \DateTimeImmutable && $created < $createdFrom;
    }

    /** A missing group is sent as no field and read back as null or 0. */
    private function id(mixed $value): ?int
    {
        $id = is_int($value) ? $value : (is_string($value) && ctype_digit($value) ? (int) $value : null);
        return $id === 0 ? null : $id;
    }

    private function date(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * @param list<int> $taskIds
     */
    private function summary(string $status, int $lookups, \DateTimeImmutable $createdFrom, array $taskIds): array
    {
        return ['status' => $status, 'lookups' => $lookups, 'createdFrom' => $createdFrom->format(DATE_ATOM), 'taskIds' => $taskIds];
    }

    /**
     * @param list<int> $taskIds
     */
    private function unresolved(Failure $failure, string $status, int $lookups, \DateTimeImmutable $createdFrom, array $taskIds, ?Failure $interruption = null): Failure
    {
        $hint = match ($status) {
            'ambiguous' => 'Several matching tasks were created (' . implode(', ', $taskIds) . '); inspect them with task:show and delete a duplicate explicitly. Do not create the task again.',
            'incomplete' => 'The newest ' . self::LIMIT . ' tasks did not cover the creation window; check task:find --title before creating the task again.',
            'failed' => 'The check for a created task failed; check task:find --title before creating the task again.',
            'interrupted' => 'The check for a created task was interrupted; check task:find --title before creating the task again.',
            default => 'No matching task was found after ' . $lookups . ' checks; check task:find --title before creating the task again.',
        };

        $source = $interruption ?? $failure;
        return new Failure($source->errorCode, $failure->getMessage() . ' ' . $hint, $source->exitStatus, [...$failure->details, 'reconciliation' => $this->summary($status, $lookups, $createdFrom, $taskIds)], true);
    }
}
