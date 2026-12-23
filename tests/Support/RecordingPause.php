<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Tests\Support;

use Bitrix24\CLI\Application\Pause;

/**
 * Records requested pauses without waiting; an optional callback runs during each pause.
 */
final class RecordingPause implements Pause
{
    /** @var list<float> */
    public array $waits = [];

    public function __construct(private readonly ?\Closure $onWait = null)
    {
    }

    public function wait(float $seconds): void
    {
        $this->waits[] = $seconds;
        if ($this->onWait instanceof \Closure) {
            ($this->onWait)();
        }
    }
}
