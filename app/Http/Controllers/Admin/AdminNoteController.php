<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Notepad shared by every admin. The words are encrypted before they are saved,
 * so a copy of the database alone does not show them. The key is APP_KEY:
 * if that is ever changed, old notes can no longer be opened.
 */
class AdminNoteController extends Controller
{
    private const COLORS = ['none', 'orange', 'green', 'blue', 'yellow', 'red'];
    private const MAX_NOTES = 500;

    public function index()
    {
        $notes = DB::table('admin_notes')
            ->orderByDesc('pinned')->orderByDesc('updated_at')->orderByDesc('id')
            ->limit(self::MAX_NOTES * 2)->get()
            ->map(fn ($row) => $this->present($row))->all();

        // Private words: the browser must not keep a copy of this page.
        return response()
            ->view('admin.notes.index', ['notes' => $notes, 'colors' => self::COLORS])
            ->header('Cache-Control', 'no-store, private');
    }

    /** Create or update. Safe to send twice. */
    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'uid'     => ['required', 'string', 'regex:/^[a-z0-9-]{10,40}$/'],
            'editor'  => ['required', 'string', 'regex:/^[a-z0-9-]{10,40}$/'],
            'version' => ['required', 'integer', 'min:0'],
            'title'   => ['nullable', 'string', 'max:150'],
            'body'    => ['nullable', 'string', 'max:50000'],
            'color'   => ['required', 'in:' . implode(',', self::COLORS)],
            'pinned'  => ['required', 'boolean'],
        ]);

        try {
            return $this->store($data);
        } catch (UniqueConstraintViolationException) {
            // The same new note arrived twice at the same moment: it exists now.
            return $this->store($data);
        }
    }

    private function store(array $data): JsonResponse
    {
        return DB::transaction(function () use ($data) {
            $row   = DB::table('admin_notes')->where('uid', $data['uid'])->lockForUpdate()->first();
            $title = (string) ($data['title'] ?? '');
            $body  = (string) ($data['body'] ?? '');

            $values = [
                'content'    => Crypt::encryptString(json_encode(['title' => $title, 'body' => $body], JSON_THROW_ON_ERROR)),
                'color'      => $data['color'],
                'pinned'     => (int) $data['pinned'],
                'editor'     => $data['editor'],
                'updated_by' => $this->adminName(),
                'updated_at' => now(),
            ];

            if (! $row) {
                if ((int) $data['version'] > 0) {
                    return $this->fail('GONE', __('This note was deleted for good by an admin.'), 410);
                }
                if (DB::table('admin_notes')->whereNull('deleted_at')->count() >= self::MAX_NOTES) {
                    return $this->fail('FULL', __('You have 500 notes, which is the limit. Delete some old ones first.'), 422);
                }

                DB::table('admin_notes')->insert($values + ['uid' => $data['uid'], 'version' => 1, 'created_at' => now()]);

                return $this->done($data['uid']);
            }

            if ($row->deleted_at !== null) {
                return $this->fail('GONE', __('This note is in Deleted. Restore it first.'), 410);
            }

            $old = $this->open($row);
            if ($old === null) {
                return $this->fail('LOCKED', __('This note cannot be opened, so it was not changed.'), 409);
            }

            // Someone else saved it after this screen loaded it: never write over their words silently.
            if ((int) $row->version !== (int) $data['version'] && $row->editor !== $data['editor']
                && ($old['title'] !== $title || $old['body'] !== $body)) {
                return $this->fail('CHANGED', __('Someone else changed this note.'), 409, ['note' => $this->present($row)]);
            }

            DB::table('admin_notes')->where('id', $row->id)->update($values + ['version' => (int) $row->version + 1]);

            return $this->done($data['uid']);
        }, 5); // two saves at the same moment can clash: the database asks us to try again
    }

    /** Move to Deleted. It can be restored. */
    public function remove(Request $request): JsonResponse
    {
        DB::table('admin_notes')->where('uid', $this->uid($request))->whereNull('deleted_at')
            ->update(['deleted_at' => now(), 'updated_by' => $this->adminName()]);

        return response()->json(['success' => true]);
    }

    public function restore(Request $request): JsonResponse
    {
        $uid = $this->uid($request);
        DB::table('admin_notes')->where('uid', $uid)->update(['deleted_at' => null, 'updated_by' => $this->adminName()]);

        return DB::table('admin_notes')->where('uid', $uid)->exists()
            ? $this->done($uid)
            : $this->fail('GONE', __('This note was deleted for good by an admin.'), 410);
    }

    /** Delete for good. Only a note that is already in Deleted. */
    public function erase(Request $request): JsonResponse
    {
        DB::table('admin_notes')->where('uid', $this->uid($request))->whereNotNull('deleted_at')->delete();

        return response()->json(['success' => true]);
    }

    // ═════════════════════════ Helpers ═════════════════════════

    private function uid(Request $request): string
    {
        return $request->validate(['uid' => ['required', 'string', 'regex:/^[a-z0-9-]{10,40}$/']])['uid'];
    }

    private function open(object $row): ?array
    {
        try {
            $c = json_decode(Crypt::decryptString($row->content), true, 4, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        return ['title' => (string) ($c['title'] ?? ''), 'body' => (string) ($c['body'] ?? '')];
    }

    private function present(object $row): array
    {
        $words = $this->open($row);

        return [
            'uid'     => $row->uid,
            'title'   => $words['title'] ?? __('This note cannot be opened'),
            'body'    => $words['body'] ?? '',
            'locked'  => $words === null,
            'color'   => in_array($row->color, self::COLORS, true) ? $row->color : 'none',
            'pinned'  => (bool) $row->pinned,
            'version' => (int) $row->version,
            'by'      => $row->updated_by,
            'at'      => $row->updated_at ? Carbon::parse($row->updated_at)->getTimestamp() : null,
            'deleted' => $row->deleted_at !== null,
        ];
    }

    private function adminName(): ?string
    {
        $name = config('auth.guards.admin') ? auth('admin')->user()?->name : null;

        return $name ? mb_substr((string) $name, 0, 120) : null;
    }

    private function done(string $uid): JsonResponse
    {
        return response()->json(['success' => true, 'note' => $this->present(DB::table('admin_notes')->where('uid', $uid)->first())]);
    }

    private function fail(string $code, string $message, int $http, array $more = []): JsonResponse
    {
        return response()->json(['success' => false, 'code' => $code, 'message' => $message] + $more, $http);
    }
}