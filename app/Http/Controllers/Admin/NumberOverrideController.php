<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\NumberController;
use App\Support\NumberOverrides;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin rules for the numbers shop: hide a service, a country or one price,
 * and add extra profit (everywhere, for one service, or for one country).
 */
class NumberOverrideController extends Controller
{
    public function index(NumberController $numbers)
    {
        $rows = DB::table('number_overrides')->orderByDesc('id')->get();

        $hidden = fn (string $type) => $rows->where('type', $type)->where('active', true)
            ->mapWithKeys(fn ($r) => [mb_strtolower(trim((string) $r->target)) => true])->all();
        $hiddenServices  = $hidden('block_service');
        $hiddenCountries = $hidden('block_country');

        // One entry per code: the same name repeats across pools and prices.
        $services = collect($numbers->catalogServiceNames())->map(fn ($s) => [
            'code'    => (string) $s['code'],
            'name'    => (string) $s['name'],
            'price'   => (float) $s['price'],
            'blocked' => isset($hiddenServices[mb_strtolower(trim((string) $s['code']))]),
        ]);
        // Server 2 and 3 codes carry their own word in front, so hiding one never touches another server.
        $extra = fn (string $server) => collect($numbers->catalogServiceNames($server))->map(fn ($s) => [
            'code'    => $server . ':' . $s['code'],
            'name'    => (string) $s['name'],
            'price'   => (float) $s['price'],
            'blocked' => isset($hiddenServices[mb_strtolower($server . ':' . $s['code'])]),
        ]);
        $countries = collect($numbers->catalogCountryNames())->map(fn ($name) => [
            'name'    => (string) $name,
            'blocked' => isset($hiddenCountries[mb_strtolower(trim((string) $name))]),
        ]);

        return view('admin.numbers.index', [
            'services'    => $services,
            'services2'   => $extra('usa2'),
            'services3'   => $extra('usa3'),
            'countries'   => $countries,
            'countryList' => $numbers->catalogCountries(),
            'hiddenTiers' => count($hidden('block_tier')),
            'priceRules'  => $rows->whereIn('type', ['price_service', 'price_country', 'price_all'])->values(),
        ]);
    }

    /** JSON: the services of one country. */
    public function countryServices(Request $request, NumberController $numbers, int $country)
    {
        return response()->json(['services' => $numbers->catalogCountryServices($country)]);
    }

    /** JSON: the prices of one service in one country, each marked hidden or not. */
    public function serviceTiers(Request $request, NumberController $numbers, int $country, string $service)
    {
        $blocked = DB::table('number_overrides')->where('type', 'block_tier')->where('active', true)
            ->pluck('target')->map(fn ($t) => mb_strtolower((string) $t))->all();

        // A price is hidden when a rule matches country:service:route.
        $tiers = collect($numbers->catalogTiers($country, $service))->map(function ($t) use ($blocked, $country, $service) {
            $t['key']     = mb_strtolower($country . ':' . $service . ':' . ($t['route'] ?? $t['index']));
            $t['blocked'] = in_array($t['key'], $blocked, true);

            return $t;
        })->values()->all();

        return response()->json(['tiers' => $tiers]);
    }

    /** Hide or show one price. */
    public function toggleTier(Request $request)
    {
        $data = $request->validate([
            'target' => ['required', 'string', 'max:255'],
            'hide'   => ['nullable', 'boolean'],
        ]);
        $hide = $this->hide('block_tier', $data['target'], $data['hide'] ?? null);

        return response()->json(['ok' => true, 'hidden' => $hide, 'state' => $hide ? 'disabled' : 'enabled']);
    }

    /** Hide or show a service or a country. */
    public function toggleBlock(Request $request)
    {
        $data = $request->validate([
            'type'   => ['required', 'in:block_service,block_country'],
            'target' => ['required', 'string', 'max:255'],
            'hide'   => ['nullable', 'boolean'],
        ]);
        $hide = $this->hide($data['type'], $data['target'], $data['hide'] ?? null);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'hidden' => $hide])
            : back()->with('status', $hide ? __(':t is now hidden.', ['t' => $data['target']]) : __(':t is now visible.', ['t' => $data['target']]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'        => ['required', 'in:price_service,price_country,price_all'],
            'target'      => ['nullable', 'string', 'max:255'],
            'price_mode'  => ['required', 'in:percent,flat'],
            'price_value' => ['required', 'numeric', 'between:-1000000,1000000'],
        ]);

        $target = $data['type'] === 'price_all' ? null : trim((string) ($data['target'] ?? ''));
        $value  = (float) $data['price_value'];

        if ($target === '') {
            return back()->with('error', __('Choose the service or country first.'));
        }
        if ($value == 0) {
            return back()->with('error', __('The amount cannot be 0.'));
        }
        if ($data['price_mode'] === 'percent' && ($value <= -100 || $value > 1000)) {
            return back()->with('error', __('A percent must be more than -100 and not above 1000.'));
        }

        $added = DB::transaction(function () use ($data, $target, $value) {
            // Rules add up. A double tap must not add the same one twice.
            $same = DB::table('number_overrides')->where('type', $data['type'])->where('price_mode', $data['price_mode'])->lockForUpdate()->get()
                ->contains(fn ($r) => mb_strtolower(trim((string) $r->target)) === mb_strtolower((string) $target) && (float) $r->price_value === $value);
            if ($same) {
                return false;
            }

            return DB::table('number_overrides')->insert([
                'type'        => $data['type'],
                'target'      => $target,
                'price_mode'  => $data['price_mode'],
                'price_value' => $value,
                'active'      => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }, 3);

        if (! $added) {
            return back()->with('error', __('That rule is already in the list.'));
        }
        NumberOverrides::flush();

        return back()->with('status', __('Rule added. New prices show at once.'));
    }

    /** Turn a price rule on or off. */
    public function toggle(Request $request, int $id)
    {
        $row = DB::table('number_overrides')->where('id', $id)->first();
        abort_unless($row, 404);

        DB::table('number_overrides')->where('id', $id)->update(['active' => ! $row->active, 'updated_at' => now()]);
        NumberOverrides::flush();

        return back()->with('status', $row->active ? __('Rule turned off.') : __('Rule turned on.'));
    }

    public function destroy(Request $request, int $id)
    {
        DB::table('number_overrides')->where('id', $id)->delete();
        NumberOverrides::flush();

        return back()->with('status', __('Rule removed.'));
    }

    /**
     * Hide or show one thing. The page says which it wants, so two fast taps can
     * never leave it the wrong way round. Without that, it simply flips.
     */
    private function hide(string $type, string $target, mixed $want): bool
    {
        $target = trim($target);

        $hide = DB::transaction(function () use ($type, $target, $want) {
            $rules = DB::table('number_overrides')->where('type', $type)
                ->whereRaw('LOWER(target) = ?', [mb_strtolower($target)])->lockForUpdate()->get(['id', 'active']);
            $on   = $rules->contains(fn ($r) => (bool) $r->active);
            $hide = $want === null ? ! $on : (bool) $want;

            if ($hide !== $on) {
                DB::table('number_overrides')->whereIn('id', $rules->pluck('id')->all())->delete();
                if ($hide) {
                    DB::table('number_overrides')->insert([
                        'type' => $type, 'target' => $target, 'active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            return $hide;
        }, 3);

        NumberOverrides::flush();

        return $hide;
    }
}