<?php

namespace App\Http\Controllers;

use App\Models\QuizAttempt;
use App\Services\QuizGenerator;
use App\Services\Retriever;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class QuizController extends Controller
{
    public function generate(Request $request, QuizGenerator $quiz): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['nullable', 'string', 'max:120'],
            'level' => ['nullable', 'in:dasar,menengah,lanjut'],
            'history' => ['array', 'max:10'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:4000'],
            'weak_concepts' => ['array', 'max:5'],
            'weak_concepts.*' => ['string', 'max:120'],
            'previous' => ['array', 'max:15'],
            'previous.*' => ['string', 'max:500'],
        ]);

        if (blank($data['topic'] ?? null) && empty($data['history'])) {
            return response()->json(['error' => 'Tulis topiknya atau mulai bertanya dulu di chat.'], 422);
        }

        try {
            return response()->json($quiz->make($data));
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['error' => 'Terjadi kesalahan saat membuat soal. Coba lagi.'], 500);
        }
    }

    /**
     * Simpan hasil latihan (tanpa identitas) dan kembalikan rekomendasi materi guru
     * untuk konsep yang belum dipahami.
     */
    public function result(Request $request, Retriever $retriever): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
            'topic' => ['required', 'string', 'max:120'],
            'level' => ['nullable', 'in:dasar,menengah,lanjut'],
            'score' => ['required', 'integer', 'min:0', 'max:10'],
            'total' => ['required', 'integer', 'min:1', 'max:10'],
            'weak' => ['array', 'max:5'],
            'weak.*' => ['string', 'max:120'],
        ]);

        abort_if($data['score'] > $data['total'], 422);

        $weak = array_values($data['weak'] ?? []);

        try {
            QuizAttempt::create([
                'device_id' => $data['device_id'] ?? null,
                'topic' => $data['topic'],
                'level' => $data['level'] ?? null,
                'score' => $data['score'],
                'total' => $data['total'],
                'pct' => (int) round($data['score'] / $data['total'] * 100),
                'weak' => $weak ?: null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }

        // Rekomendasi: bagian materi guru yang paling cocok untuk tiap konsep yang salah
        $recommendations = [];
        if ($weak) {
            try {
                $queries = array_map(fn ($w) => $data['topic'].' '.$w, $weak);
                $found = $retriever->searchMany($queries, 1);
                $min = (float) config('services.rag.min_score');

                foreach ($weak as $i => $concept) {
                    $hit = $found[$i][0] ?? null;
                    if ($hit && $hit['score'] >= $min) {
                        $recommendations[] = [
                            'concept' => $concept,
                            'module' => $hit['module'],
                            'snippet' => Str::limit(Str::squish($hit['content']), 220),
                        ];
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->json(['recommendations' => $recommendations]);
    }
}
