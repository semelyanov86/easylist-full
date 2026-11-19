<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

#[Description('Need for debug purposes')]
#[Signature('debug')]
final class DebugCommand extends Command
{
    public function handle(): void
    {
        $this->info('Command executed successfully');
    }
}
