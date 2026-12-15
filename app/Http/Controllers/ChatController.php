<?php

namespace App\Http\Controllers;

use App\Models\ChatLog;
use App\Services\RagChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class ChatController extends Controller
{
    public function index()
    {
        return view('chat');
    }

    public function send(Request $request, RagChat $rag): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'device_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
            'history' => ['array', 'max:10'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:4000'],
        ]);

        try {
            $result = $rag->answer($data['message'], $data['history'] ?? [], $data['device_id'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['error' => 'Terjadi kesalahan. Coba lagi sebentar.'], 500);
        }

        return response()->json($result);
    }

    /** Umpan balik siswa: 1 = membantu, -1 = kurang membantu, 0 = batalkan. */
    public function rate(Request $request, ChatLog $log): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'in:1,-1,0'],
            'device_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
        ]);

        // Hanya perangkat yang bertanya yang boleh menilai jawabannya.
        abort_unless($log->device_id === $data['device_id'], 403);

        $rating = (int) $data['rating'];
        $log->update(['rating' => $rating === 0 ? null : $rating]);

        return response()->json(['ok' => true]);
    }
}
