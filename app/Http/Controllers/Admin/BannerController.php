<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Admin management of the sliding banners customers see. */
class BannerController extends Controller
{
    public function index()
    {
        return view('admin.banners.index', ['banners' => $this->ordered()->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],   // up to 4MB
        ] + $this->words());

        $path = $request->file('image')->store('banners', 'public');
        if (! $path) {
            return back()->withErrors(['image' => __('The picture could not be saved. Please try again.')])->withInput();
        }

        // A new banner goes last. The arrows on the page change the order.
        DB::table('banners')->insert([
            'image'      => $path,
            'link'       => $data['link'] ?? null,
            'title'      => $data['title'] ?? null,
            'sort'       => (int) DB::table('banners')->max('sort') + 1,
            'active'     => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', __('Banner added. Customers can see it now.'));
    }

    /** Change the name and link, or move it one place with move=up or move=down. */
    public function update(Request $request, int $id)
    {
        $data = $request->validate(['move' => ['nullable', 'in:up,down']] + $this->words());
        abort_unless(DB::table('banners')->where('id', $id)->exists(), 404);

        if (! empty($data['move'])) {
            $this->move($id, $data['move'] === 'up' ? -1 : 1);

            return $request->expectsJson() ? response()->json(['ok' => true]) : back();
        }

        DB::table('banners')->where('id', $id)->update([
            'title' => $data['title'] ?? null, 'link' => $data['link'] ?? null, 'updated_at' => now(),
        ]);

        return back()->with('status', __('Banner saved.'));
    }

    /** Show or hide. The page says which it wants, so two fast taps cannot leave it wrong. */
    public function toggle(Request $request, int $id)
    {
        $data = $request->validate(['show' => ['nullable', 'boolean']]);
        $b    = DB::table('banners')->where('id', $id)->first();
        abort_unless($b, 404);

        $show = isset($data['show']) ? (bool) $data['show'] : ! $b->active;
        DB::table('banners')->where('id', $id)->update(['active' => $show, 'updated_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'show' => $show])
            : back()->with('status', $show ? __('Customers can see it now.') : __('Banner hidden.'));
    }

    public function destroy(int $id)
    {
        $b = DB::table('banners')->where('id', $id)->first();
        abort_unless($b, 404);

        DB::table('banners')->where('id', $id)->delete();

        // Remove the picture too, unless another banner uses the same one.
        if ($b->image && ! DB::table('banners')->where('image', $b->image)->exists()) {
            try {
                Storage::disk('public')->delete($b->image);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('status', __('Banner deleted.'));
    }

    private function words(): array
    {
        return [
            'link'  => ['nullable', 'url:http,https', 'max:500'],
            'title' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** The same order customers see. */
    private function ordered()
    {
        return DB::table('banners')->orderBy('sort')->orderByDesc('id');
    }

    /** Swap with its neighbour, then number them all 1, 2, 3 so the order is always clear. */
    private function move(int $id, int $by): void
    {
        DB::transaction(function () use ($id, $by) {
            $ids  = $this->ordered()->lockForUpdate()->pluck('id')->map(fn ($i) => (int) $i)->all();
            $from = array_search($id, $ids, true);
            $to   = $from === false ? -1 : $from + $by;

            if (isset($ids[$to])) {
                [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            }
            foreach ($ids as $i => $one) {
                DB::table('banners')->where('id', $one)->update(['sort' => $i + 1]);
            }
        }, 3);
    }
}