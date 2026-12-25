<?php

namespace App\Console\Commands;

use App\Support\TelegramShop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Finishes or refunds open Telegram orders, even when the customer has left the page. */
class SyncTelegramOrders extends Command
{
    protected $signature = 'telegram:sync';

    protected $description = 'Update open Telegram Stars and Premium orders';

    public function handle(): int
    {
        // Least recently checked first, so one stuck order never blocks the rest.
        $orders = DB::table('telegram_orders')
            ->whereIn('status', TelegramShop::OPEN)
            ->where('updated_at', '<', now()->subSeconds(45))
            ->orderBy('updated_at')->limit(30)->get();

        foreach ($orders as $order) {
            try {
                $after = TelegramShop::advance($order);
                $this->line($order->reference . ': ' . $after->status);
            } catch (\Throwable $e) {
                Log::error('Telegram: sync failed', ['ref' => $order->reference, 'error' => $e->getMessage()]);
            }
        }

        return self::SUCCESS;
    }
}