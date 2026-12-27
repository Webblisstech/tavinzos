<?php

namespace App\Console\Commands;

use App\Support\Broadcast;
use Illuminate\Console\Command;

/** Sends the next few broadcast emails. The scheduler runs it every minute. */
class SendBroadcasts extends Command
{
    protected $signature = 'broadcast:send {--worker=1 : Its number, when several run together}';

    protected $description = 'Send the next broadcast emails';

    public function handle(): int
    {
        Broadcast::run(max(1, (int) $this->option('worker')));

        return self::SUCCESS;
    }
}