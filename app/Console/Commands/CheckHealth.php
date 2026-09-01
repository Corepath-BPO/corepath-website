<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * The CLI half of the /up route.
 *
 * `queue` and `scheduler` serve no HTTP, so they cannot be probed the way the
 * web containers are. Dispatching the same event keeps one definition of what
 * "healthy" means rather than letting the worker check drift from the web one.
 */
#[Signature('app:health')]
#[Description('Run the same diagnosis /up runs, for containers that serve no HTTP.')]
class CheckHealth extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            Event::dispatch(new DiagnosingHealth);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Healthy.');

        return self::SUCCESS;
    }
}
