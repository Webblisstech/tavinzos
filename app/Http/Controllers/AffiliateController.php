<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Refer and earn: the customer's link, what it has brought in, and who joined.
 *
 * The reward shown here is read from the Referral settings in the admin panel,
 * so the page never promises something the site does not pay.
 */
class AffiliateController extends Controller
{
    /** How many friends and rewards the page loads. */
    private const LIMIT = 50;

    public function index(Request $request)
    {
        $user = $request->user();

        // Give the user a referral code on first visit.
        if (! $user->ref_code) {
            $code = $this->makeCode();
            DB::table('users')->where('id', $user->id)->update(['ref_code' => $code]);
            $user->ref_code = $code;
        }

        $uid = (int) $user->id;

        // If one of these tables is missing, show zeros instead of an error page.
        $schema = DB::getSchemaBuilder();
        $visits = $schema->hasTable('affiliate_visits') ? DB::table('affiliate_visits')->where('user_id', $uid) : null;
        $convs  = $schema->hasTable('affiliate_conversions') ? DB::table('affiliate_conversions')->where('user_id', $uid) : null;
        $friends = DB::table('users')->where('referred_by', $uid);

        $window = function ($since) use ($visits, $convs, $friends) {
            $count = fn ($q) => $q ? (clone $q)->when($since, fn ($w) => $w->where('created_at', '>=', $since)) : null;

            return [
                'visits'  => $count($visits)?->count() ?? 0,
                'people'  => $count($visits)?->distinct()->count('visitor') ?? 0,
                'joined'  => $count($friends)->count(),
                'rewards' => $count($convs)?->count() ?? 0,
                'earned'  => $this->money((float) ($count($convs)?->sum('commission') ?? 0))['formatted'],
            ];
        };

        $earned  = $this->money((float) $user->affiliate_earned)['formatted'];
        $periods = [
            'today' => $window(now()->startOfDay()),
            '7'     => $window(now()->subDays(7)),
            '30'    => $window(now()->subDays(30)),
            'all'   => ['earned' => $earned] + $window(null),
        ];

        return view('affiliates.index', [
            'refLink' => rtrim(config('app.url'), '/') . '/?ref=' . $user->ref_code,
            'refCode' => $user->ref_code,
            'earned'  => $earned,
            'periods' => $periods,
            'reward'  => $this->reward(),
            'rewards' => $convs ? $this->rewards($uid) : collect(),
            'friends' => $this->friends($uid),
        ]);
    }

    /** What the admin panel says we pay. Amounts are null when they are not set yet. */
    private function reward(): array
    {
        $spend = (float) $this->setting('referral.threshold', 0);
        $value = (float) $this->setting('referral.value', 0);
        $earn  = $this->setting('referral.mode', 'percent') === 'flat' ? $value : $spend * $value / 100;
        $ready = $spend > 0 && $earn > 0;

        return [
            'on'    => (bool) $this->setting('referral.enabled', true),
            'spend' => $ready ? $this->short($spend) : null,
            'earn'  => $ready ? $this->short($earn) : null,
        ];
    }

    private function rewards(int $uid)
    {
        return DB::table('affiliate_conversions')
            ->leftJoin('users', 'users.id', '=', 'affiliate_conversions.referred_user_id')
            ->where('affiliate_conversions.user_id', $uid)
            ->orderByDesc('affiliate_conversions.id')
            ->limit(self::LIMIT)
            ->get(['affiliate_conversions.created_at', 'affiliate_conversions.commission', 'users.name AS user_name'])
            ->map(fn ($c) => [
                'name'   => $this->shortName($c->user_name),
                'amount' => $this->money((float) $c->commission)['formatted'],
                'at'     => $this->ago($c->created_at),
            ]);
    }

    private function friends(int $uid)
    {
        return DB::table('users')
            ->where('referred_by', $uid)
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['name', 'created_at'])
            ->map(fn ($u) => ['name' => $this->shortName($u->name), 'at' => $this->ago($u->created_at)]);
    }

    /** Privacy: first name and the first letter of the last name, never more. */
    private function shortName(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);

        // Some people sign up with an email or a phone number as their name.
        if (! $parts || preg_match('/@|\d{5,}/', $parts[0])) {
            return __('A friend');
        }

        return Str::limit($parts[0], 18) . (count($parts) > 1 ? ' ' . Str::upper(Str::substr(end($parts), 0, 1)) . '.' : '');
    }

    private function ago(?string $at): string
    {
        return $at ? \Illuminate\Support\Carbon::parse($at)->diffForHumans() : '';
    }

    /** 10000 becomes "10,000", 12.5 stays "12.50". */
    private function short(float $amount): string
    {
        return $this->setting('numbers.currency.symbol') . number_format($amount, floor($amount) === $amount ? 0 : 2);
    }

    private function makeCode(): string
    {
        do {
            $code = Str::upper(Str::random(6));
        } while (DB::table('users')->where('ref_code', $code)->exists());
        return $code;
    }

    // ── money helpers (same pattern as other controllers) ────────────
    private ?array $settingsCache = null;
    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            $this->settingsCache = Cache::remember('settings', 300, function () {
                try {
                    return DB::table('settings')->get(['key', 'value', 'type'])
                        ->mapWithKeys(fn ($r) => [$r->key => match ($r->type) {
                            'int' => (int) $r->value, 'float' => (float) $r->value,
                            'bool' => filter_var($r->value, FILTER_VALIDATE_BOOL), default => $r->value,
                        }])->all();
                } catch (\Throwable) { return []; }
            });
        }
        return $this->settingsCache[$key] ?? $default ?? config('services.' . $key);
    }
    private function money(float $a): array
    {
        return ['amount' => $a, 'formatted' => $this->setting('numbers.currency.symbol')
            . number_format($a, (int) $this->setting('numbers.currency.decimals'))];
    }
}