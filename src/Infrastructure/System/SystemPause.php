<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Infrastructure\System;

use Bitrix24\CLI\Application\Pause;

/**
 * A SIGINT delivered through pcntl async signals interrupts usleep; the caller checks the cancellation flag afterwards.
 */
final class SystemPause implements Pause
{
    public function wait(float $seconds): void
    {
        if ($seconds > 0) {
            usleep((int) round($seconds * 1_000_000));
        }
    }
}
