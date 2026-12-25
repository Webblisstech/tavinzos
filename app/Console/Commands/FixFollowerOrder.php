<?php

namespace App\Console\Commands;

use App\Support\GrowShop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * For orders in "review": the provider gave no clear answer.
 *
 *   php artisan followers:fix                       list them
 *   php artisan followers:fix GRXXXX --order=12345  it IS in the provider's order list
 *   php artisan followers:fix GRXXXX --refund       it is NOT there: refund the customer
 */
class FixFollowerOrder extends Command
{
    protected $signature = 'followers:fix {ref?} {--order=} {--refund}';

    protected $description = 'Finish follower orders that need a person to check them';

    public function handle(): int
    {
        if (! $this->argument('ref')) {
            $rows = DB::table('follower_orders')->where('status', 'review')->orderBy('id')
                ->get(['reference', 'service', 'link', 'quantity', 'total', 'created_at'])->map(fn ($r) => (array) $r)->all();

            $rows ? $this->table(['Reference', 'Service', 'Link', 'Quantity', 'Total', 'Date'], $rows) : $this->info('Nothing to check.');

            return self::SUCCESS;
        }

        $order = GrowShop::find((string) $this->argument('ref'));

        if (! $order || $order->status !== 'review') {
            $this->error('No order in review with that reference.');

            return self::FAILURE;
        }

        $number = trim((string) $this->option('order'));

        if (($number !== '') === (bool) $this->option('refund')) {
            $this->error('Use one of: --order=NUMBER or --refund');

            return self::FAILURE;
        }

        $done = $number !== '' ? GrowShop::attach($order, $number) : GrowShop::refundReview($order);
        $done ? $this->info($number !== '' ? 'Linked. It will update by itself.' : 'Refunded.') : $this->error('Nothing changed.');

        return $done ? self::SUCCESS : self::FAILURE;
    }
}