<?php

namespace App\Console\Commands;

use App\Support\GrowShop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Updates running orders, even when the customer has left the page. */
class SyncFollowerOrders extends Command
{
    protected $signature = 'followers:sync';

    protected $description = 'Update running followers, likes and views orders';

    public function handle(): int
    {
        GrowShop::rescue();

        // Least recently checked first, so every order gets its turn.
        $orders = DB::table('follower_orders')->where('status', 'processing')
            ->where('updated_at', '<', now()->subMinutes(4))
            ->orderBy('updated_at')->limit(500)->get();

        GrowShop::sync($orders);
        $this->line($orders->count() . ' checked');

        return self::SUCCESS;
    }
}