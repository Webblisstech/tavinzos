<?php

namespace App\Console\Commands;

use App\Support\Broadcast;
use Illuminate\Console\Command;

/** Sends the next few broadcast emails. The scheduler runs it every minute. */
class SendBroadcasts extends Command
{
    protected $signature = 'broadcast:send';

    protected $description = 'Send the next broadcast emails';

    public function handle(): int
    {
        Broadcast::run();

        return self::SUCCESS;
    }
}