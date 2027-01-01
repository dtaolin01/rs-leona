<?php

namespace App\Http\Controllers;

use App\Services\LeonaAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LeonaChatController extends Controller
{
    public function __invoke(Request $request, LeonaAiService $leona)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'doctor_id' => ['nullable', 'integer'],
        ]);

        // ID acak sendiri, supaya ID sesi login tidak ikut tersimpan di riwayat chat.
        $sessionId = $request->session()->get('leona_session') ?? tap((string) Str::uuid(), fn ($id) => $request->session()->put('leona_session', $id));

        return response()->json($leona->reply($data['message'], $sessionId, $request->user('patient'), $data['doctor_id'] ?? null));
    }
}
