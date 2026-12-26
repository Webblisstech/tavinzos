<?php

namespace App\Console\Commands;

use App\Support\ProxyShop;
use Illuminate\Console\Command;

/** Finishes proxy orders whose answer never arrived, and refunds the ones that were not placed. */
class SyncProxies extends Command
{
    protected $signature = 'proxies:sync';

    protected $description = 'Finish or refund proxy orders that are still open';

    public function handle(): int
    {
        ProxyShop::tidy();

        return self::SUCCESS;
    }
}