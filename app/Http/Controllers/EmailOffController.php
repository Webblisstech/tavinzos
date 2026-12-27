<?php

namespace App\Http\Controllers;

use App\Support\Broadcast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stop (or start again) news emails, from the link in every broadcast.
 * Opening the link changes nothing, because mail apps open links by themselves.
 */
class EmailOffController extends Controller
{
    public function __invoke(Request $request, string $id, string $token)
    {
        abort_unless(ctype_digit($id) && hash_equals(Broadcast::token((int) $id), $token), 404);

        if ($request->isMethod('post')) {
            if ($request->input('again')) {
                DB::table('email_unsubscribes')->where('user_id', (int) $id)->delete();
            } else {
                DB::table('email_unsubscribes')->insertOrIgnore(['user_id' => (int) $id, 'created_at' => now()]);
            }
        }

        return view('emails.off', [
            'off' => DB::table('email_unsubscribes')->where('user_id', (int) $id)->exists(),
            'app' => config('app.name', 'Tavinzos'),
        ]);
    }
}