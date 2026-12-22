<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Tests\Unit;

use Bitrix24\CLI\Bootstrap\ApplicationFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;

/** Keeps the packaged agent skill in step with the public command catalog. */
final class AgentSkillTest extends TestCase
{
    private const SKILL = __DIR__ . '/../../skills/bitrix24-cli';

    public function testCommandMapListsExactlyThePublicCommands(): void
    {
        preg_match_all('/^\| `([a-z][a-z:-]*)/m', $this->read('references/commands.md'), $matches);
        $documented = array_values(array_unique($matches[1]));
        $public = array_keys($this->publicOptions($this->application()));
        sort($documented);
        sort($public);

        self::assertSame($public, $documented);
    }

    public function testEveryMentionedCommandExists(): void
    {
        $public = array_keys($this->publicOptions($this->application()));
        $namespaces = array_unique(array_map(static fn (string $name): string => explode(':', $name)[0], array_filter($public, static fn (string $name): bool => str_contains($name, ':'))));
        // Removed before 0.3.0: a stale mention must fail instead of being skipped as an unknown word.
        $namespaces[] = 'connection';
        $pattern = '/(?<![\w:-])((?:' . implode('|', $namespaces) . ')(?::[a-z][a-z-]*)*)(:\*)?(?![\w:])/';

        foreach ($this->documents() as $path => $text) {
            preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if (isset($match[2])) {
                    self::assertNotSame([], array_filter($public, static fn (string $name): bool => str_starts_with($name, $match[1] . ':')), $path . ': ' . $match[0]);
                } elseif (str_contains($match[1], ':')) {
                    self::assertContains($match[1], $public, $path);
                }
            }
        }
    }

    public function testDocumentedOptionsExist(): void
    {
        $options = $this->publicOptions($this->application());
        $checked = 0;
        foreach ($this->documents() as $path => $text) {
            $text = str_replace("\\\n", ' ', $text);
            preg_match_all('/^\| `([a-z][a-z:-]*).*$/m', $text, $rows, PREG_SET_ORDER);
            preg_match_all('/^b24cli (?:.*? )?((?:[a-z]+:)[a-z:-]+)(?= |$).*$/m', $text, $examples, PREG_SET_ORDER);
            foreach ([...$rows, ...$examples] as $line) {
                if (!isset($options[$line[1]])) {
                    continue;
                }

                preg_match_all('/(?<![\w-])--([a-z][a-z-]*)/', $line[0], $used);
                foreach ($used[1] as $option) {
                    self::assertContains($option, $options[$line[1]], $path . ': ' . $line[0]);
                    ++$checked;
                }
            }
        }

        self::assertGreaterThan(100, $checked);
    }

    public function testPackageIsSelfContained(): void
    {
        self::assertMatchesRegularExpression('/\A---\nname: bitrix24-cli\ndescription: \S.*\nlicense: MIT\n---\n/', $this->read('SKILL.md'));
        self::assertStringContainsString('MIT License', $this->read('LICENSE'));
        $root = realpath(self::SKILL);
        self::assertIsString($root);
        foreach ($this->documents() as $path => $text) {
            preg_match_all('/\]\((?!https?:|#)([^)#]+)/', $text, $links);
            foreach ($links[1] as $link) {
                $target = realpath(dirname($root . '/' . $path) . '/' . $link);
                self::assertIsString($target, $path . ': ' . $link);
                self::assertStringStartsWith($root . '/', $target, $path . ': ' . $link);
            }
        }
    }

    private function application(): Application
    {
        return (new ApplicationFactory())->create(dirname(__DIR__, 2));
    }

    /** @return array<string, list<string>> */
    private function publicOptions(Application $application): array
    {
        $options = [];
        foreach ($application->all() as $name => $command) {
            if ($command->isHidden()) {
                continue;
            }

            $command->mergeApplicationDefinition();
            $options[$name] = array_map(strval(...), array_keys($command->getDefinition()->getOptions()));
        }

        return $options;
    }

    /** @return array<string, string> */
    private function documents(): array
    {
        $documents = ['SKILL.md' => $this->read('SKILL.md')];
        $references = glob(self::SKILL . '/references/*.md');
        self::assertIsArray($references);
        self::assertNotSame([], $references);
        foreach ($references as $reference) {
            $path = 'references/' . basename($reference);
            $documents[$path] = $this->read($path);
        }

        return $documents;
    }

    private function read(string $path): string
    {
        $text = file_get_contents(self::SKILL . '/' . $path);
        self::assertIsString($text);

        return $text;
    }
}
