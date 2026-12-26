<?php

namespace App\Console\Commands;

use App\Support\PlayShop;
use Illuminate\Console\Command;

/** Finishes jobs whose customer left the page, refunds stuck ones, removes files after 30 days. */
class SyncPlayground extends Command
{
    protected $signature = 'playground:sync';

    protected $description = 'Finish, refund and clean up Playground jobs';

    public function handle(): int
    {
        PlayShop::tidy();

        return self::SUCCESS;
    }
}