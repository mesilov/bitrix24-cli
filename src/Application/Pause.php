<?php

declare(strict_types=1);

namespace Bitrix24\CLI\Application;

/**
 * Waits between bounded read-only checks; tests replace it to avoid real delays.
 */
interface Pause
{
    public function wait(float $seconds): void;
}
