<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Tests\Unit;

use Bitrix24\CLI\Bootstrap\ApplicationFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;

/**
 * Packaging runs only for builds and RC tags, so ordinary CI must notice stale command expectations.
 */
final class PackagingCatalogTest extends TestCase
{
    private function read(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $path);
    }

    /**
     * @return list<string>
     */
    private function publicCommands(): array
    {
        $commands = (new ApplicationFactory())->create(dirname(__DIR__, 2))->all();
        $names = array_keys(array_filter($commands, static fn (Command $command): bool => !$command->isHidden()));
        sort($names);

        return $names;
    }

    public function testReadmeListsEveryPublicCommandOnce(): void
    {
        preg_match_all('/^\| (?:\[)?`([^`]+)`[^\n]*\| `b24cli /m', $this->read('README.md'), $matches);
        $documented = $matches[1];
        sort($documented);

        self::assertSame($this->publicCommands(), $documented);
    }

    public function testSmokeExpectsTheCurrentTaskCommandCount(): void
    {
        $tasks = array_filter($this->publicCommands(), static fn (string $name): bool => str_starts_with($name, 'task:'));

        self::assertStringContainsString(
            sprintf('check(len(commands) == %d and', count($tasks)),
            $this->read('build/tests/smoke.py'),
        );
    }

    public function testRcAcceptanceDefaultsToTheCurrentCommandCount(): void
    {
        self::assertStringContainsString(
            sprintf('default: %d', count($this->publicCommands())),
            $this->read('.github/workflows/rc-artifact-acceptance.yml'),
        );
    }
}
