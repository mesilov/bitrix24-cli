<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Tests\Unit;

use Bitrix24\CLI\Application\Clock;
use Bitrix24\CLI\Application\Failure;
use Bitrix24\CLI\Tests\Support\RecordingPause;
use Bitrix24\CLI\Bootstrap\ApplicationFactory;
use Bitrix24\CLI\Infrastructure\Bitrix24\ApiResponse;
use Bitrix24\CLI\Tests\Support\ConsoleHarness;
use Bitrix24\CLI\Tests\Support\FakeApiTransport;
use PHPUnit\Framework\TestCase;

/**
 * Issue #240: a lost tasks.task.add response is reconciled with read-only lookups instead of a second creation.
 */
final class TaskCreationReconciliationTest extends TestCase
{
    private const NOW = '2026-12-23T10:00:00+00:00';
    private const CREATE = ['task:add', '--title', 'Отчёт', '--creator', '1', '--responsible', '2'];

    private RecordingPause $pause;

    protected function setUp(): void
    {
        $this->pause = new RecordingPause();
    }

    private function clock(): Clock
    {
        return new readonly class (new \DateTimeImmutable(self::NOW)) implements Clock {
            public function __construct(private \DateTimeImmutable $now)
            {
            }

            public function now(): \DateTimeImmutable
            {
                return $this->now;
            }
        };
    }

    private static function task(int $id, string $title = 'Отчёт', string $created = '2026-12-23T13:00:05+03:00', array $overrides = []): array
    {
        return [...['id' => $id, 'title' => $title, 'creatorId' => 1, 'responsibleId' => 2, 'groupId' => 0, 'created' => $created], ...$overrides];
    }

    private static function lost(): Failure
    {
        return new Failure('transport-error', 'Request failed; inspect the resource before retrying a write.', 1, [], true);
    }

    /**
     * @param list<list<array<string, mixed>>|Failure> $pages lookup responses in order
     */
    private function api(array $pages, ?Failure $create = null, ?\Closure $other = null): FakeApiTransport
    {
        return new FakeApiTransport(static function (string $method, int $version, array $params) use (&$pages, $create, $other): ApiResponse {
            if ($method === 'tasks.task.add') {
                throw $create ?? self::lost();
            }

            if ($method === 'tasks.task.list' && $version === 3) {
                $page = array_shift($pages);
                if ($page instanceof Failure) {
                    throw $page;
                }

                return new ApiResponse(['items' => $page ?? []]);
            }

            if ($other instanceof \Closure) {
                return $other($method, $version, $params);
            }

            throw new \LogicException('Unexpected route ' . $method . ' ' . $version . '.');
        });
    }

    private function execute(FakeApiTransport $api, array $argv = self::CREATE): array
    {
        $app = (new ApplicationFactory())->create(dirname(__DIR__, 2), $api, clock: $this->clock(), pause: $this->pause);
        $run = ConsoleHarness::run($app, ['--json', ...$argv]);
        return [$run->status, $run->json()];
    }

    public function testLostCreationFoundOnFirstLookupIsReturnedWithoutSecondCreate(): void
    {
        $api = $this->api([[self::task(130, 'Другая'), self::task(129), self::task(90, created: '2026-12-22T09:00:00+00:00')]]);
        [$status, $json] = $this->execute($api);

        self::assertSame(0, $status, json_encode($json, JSON_UNESCAPED_UNICODE));
        self::assertSame(129, $json['data']['operation']['taskId']);
        self::assertSame(['status' => 'found', 'lookups' => 1, 'createdFrom' => '2026-12-23T09:58:00+00:00', 'taskIds' => [129]], $json['meta']['reconciliation']);
        self::assertSame('reconciled', $json['meta']['ledger'][0]['status']);
        self::assertSame(['tasks.task.add', 'tasks.task.list'], array_column($api->calls, 'method'));
        self::assertSame([2.0], $this->pause->waits);
        self::assertSame(['id' => 'DESC'], (array) $api->calls[1]['parameters']['order']);
        self::assertSame(['offset' => 0, 'limit' => 50], $api->calls[1]['parameters']['pagination']);
        self::assertSame('read', $api->calls[1]['effect']);
    }

    public function testSecondLookupFindsTheTaskAfterBothPauses(): void
    {
        $api = $this->api([[], [self::task(129)]]);
        [$status, $json] = $this->execute($api);

        self::assertSame(0, $status);
        self::assertSame(2, $json['meta']['reconciliation']['lookups']);
        self::assertSame([2.0, 3.0], $this->pause->waits);
        self::assertSame(['tasks.task.add', 'tasks.task.list', 'tasks.task.list'], array_column($api->calls, 'method'));
    }

    public function testFoundTaskReceivesTagsWithTheSameId(): void
    {
        $api = $this->api([[self::task(129)]], other: static fn (string $method, int $version, array $params): ApiResponse => $method === 'tasks.task.update' && $params['taskId'] === 129
            ? new ApiResponse(['task' => ['id' => '129']])
            : throw new \LogicException('Unexpected route.'));
        [$status, $json] = $this->execute($api, [...self::CREATE, '--tag', 'срочно']);

        self::assertSame(0, $status, json_encode($json, JSON_UNESCAPED_UNICODE));
        self::assertSame(['tasks.task.add', 'tasks.task.list', 'tasks.task.update'], array_column($api->calls, 'method'));
        self::assertSame('reconciled', $json['meta']['ledger'][0]['status']);
        self::assertSame('confirmed', $json['meta']['ledger'][1]['status']);
        self::assertSame('found', $json['meta']['reconciliation']['status']);
    }

    public function testNoMatchKeepsUnknownOutcomeAfterTwoLookups(): void
    {
        $api = $this->api([[self::task(5, created: '2026-12-01T00:00:00+00:00')], [self::task(129, 'Отчёт ')]]);
        [$status, $json] = $this->execute($api);

        self::assertSame(1, $status);
        self::assertSame('transport-error', $json['error']['code']);
        self::assertTrue($json['meta']['outcomeUnknown']);
        self::assertSame(['status' => 'not-found', 'lookups' => 2, 'createdFrom' => '2026-12-23T09:58:00+00:00', 'taskIds' => []], $json['error']['details']['reconciliation']);
        self::assertStringContainsString('task:find --title', $json['error']['message']);
        self::assertSame(['tasks.task.add', 'tasks.task.list', 'tasks.task.list'], array_column($api->calls, 'method'));
    }

    public function testParticipantsAndGroupMustMatch(): void
    {
        $api = $this->api([
            [self::task(131, overrides: ['responsibleId' => 3]), self::task(130, overrides: ['creatorId' => 4]), self::task(129, overrides: ['groupId' => 0])],
            [self::task(129, overrides: ['groupId' => '42'])],
        ]);
        [$status, $json] = $this->execute($api, [...self::CREATE, '--group-id', '42']);

        self::assertSame(0, $status, json_encode($json, JSON_UNESCAPED_UNICODE));
        self::assertSame(129, $json['data']['operation']['taskId']);
        self::assertSame(2, $json['meta']['reconciliation']['lookups']);
    }

    public function testSeveralMatchesAreReportedWithoutFurtherStepsOrDeletion(): void
    {
        $api = $this->api([[self::task(130), self::task(129)]]);
        [$status, $json] = $this->execute($api, [...self::CREATE, '--tag', 'срочно']);

        self::assertSame(1, $status);
        self::assertTrue($json['meta']['outcomeUnknown']);
        self::assertSame('ambiguous', $json['error']['details']['reconciliation']['status']);
        self::assertSame([130, 129], $json['error']['details']['reconciliation']['taskIds']);
        self::assertSame(['tasks.task.add', 'tasks.task.list'], array_column($api->calls, 'method'));
    }

    public function testFullPageInsideTheWindowIsIncomplete(): void
    {
        $page = array_map(static fn (int $id): array => self::task($id, 'Чужая'), range(200, 151));
        $api = $this->api([$page, $page]);
        [$status, $json] = $this->execute($api);

        self::assertSame(1, $status);
        self::assertSame('incomplete', $json['error']['details']['reconciliation']['status'] ?? json_encode($json, JSON_UNESCAPED_UNICODE));
    }

    public function testFailedLookupKeepsTheOriginalError(): void
    {
        $api = $this->api([new Failure('transport-error', 'Request failed.', 1)]);
        [$status, $json] = $this->execute($api);

        self::assertSame(1, $status);
        self::assertSame('transport-error', $json['error']['code']);
        self::assertTrue($json['meta']['outcomeUnknown']);
        self::assertSame(['status' => 'failed', 'lookups' => 1], array_intersect_key($json['error']['details']['reconciliation'], ['status' => true, 'lookups' => true]));
        self::assertSame(['tasks.task.add', 'tasks.task.list'], array_column($api->calls, 'method'));
    }

    public function testDefiniteRejectionIsNotReconciled(): void
    {
        $api = $this->api([[self::task(129)]], new Failure('api-error', 'Bitrix24 rejected the request; verify the target, fields and permissions.'));
        [$status, $json] = $this->execute($api);

        self::assertSame(1, $status);
        self::assertFalse($json['meta']['outcomeUnknown']);
        self::assertArrayNotHasKey('reconciliation', $json['error']['details']);
        self::assertSame(['tasks.task.add'], array_column($api->calls, 'method'));
        self::assertSame([], $this->pause->waits);
    }

    public function testInterruptedCreationIsNotReconciled(): void
    {
        $api = $this->api([[self::task(129)]], new Failure('interrupted', 'Interrupted while awaiting the API response; inspect a sent write before retrying.', 130, [], true));
        [$status, $json] = $this->execute($api);

        self::assertSame(130, $status);
        self::assertSame(['tasks.task.add'], array_column($api->calls, 'method'));
        self::assertSame([], $this->pause->waits);
    }

    public function testCancellationDuringThePauseStopsTheLookup(): void
    {
        $runtimeState = new \Bitrix24\CLI\Application\RuntimeState();
        $api = $this->api([[self::task(129)]]);
        $taskCreationReconciler = new \Bitrix24\CLI\Application\Task\TaskCreationReconciler(new \Bitrix24\CLI\Infrastructure\Bitrix24\Rest3TaskAdapter($api), $this->pause = new RecordingPause(static function () use ($runtimeState): void {
            $runtimeState->cancelled = true;
        }), $runtimeState);
        try {
            $taskCreationReconciler->reconcile(['title' => 'Отчёт', 'creatorId' => 1, 'responsibleId' => 2, 'groupId' => null], new \DateTimeImmutable(self::NOW), self::lost());
            self::fail('Expected the interruption.');
        } catch (Failure $failure) {
            self::assertSame(130, $failure->exitStatus);
            self::assertSame('interrupted', $failure->errorCode);
            self::assertTrue($failure->outcomeUnknown);
            self::assertSame('interrupted', $failure->details['reconciliation']['status']);
            self::assertSame(0, $failure->details['reconciliation']['lookups']);
        }

        self::assertSame([], $api->calls);
        self::assertSame([2.0], $this->pause->waits);
    }

    public function testCustomFieldCreationIsReconciledByNativeFields(): void
    {
        $api = $this->api([[self::task(129, overrides: ['groupId' => 42])]], other: static fn (string $method): ApiResponse => $method === 'tasks.task.getFields'
            ? new ApiResponse(['fields' => ['UF_QUERY' => ['type' => 'string']]])
            : throw new \LogicException('Unexpected route.'));
        [$status, $json] = $this->execute($api, [...self::CREATE, '--group-id', '42', '--user-fields', '{"UF_QUERY":"5"}']);

        self::assertSame(0, $status, json_encode($json, JSON_UNESCAPED_UNICODE));
        self::assertSame(129, $json['data']['operation']['taskId']);
        self::assertSame(['tasks.task.getFields', 'tasks.task.add', 'tasks.task.list'], array_column($api->calls, 'method'));
        self::assertSame(1, $api->calls[1]['version']);
    }

    public function testDryRunPlanHasNoLookupStep(): void
    {
        $api = $this->api([]);
        [$status, $json] = $this->execute($api, [...self::CREATE, '--dry-run']);

        self::assertSame(0, $status);
        self::assertSame(['tasks.task.add'], array_column($json['data']['plan']['steps'], 'method'));
        self::assertSame([], $api->calls);
    }
}
