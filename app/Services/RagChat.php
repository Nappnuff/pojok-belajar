<?php

namespace App\Services;

use App\Contracts\ChatModel;
use App\Models\ChatLog;
use Illuminate\Support\Str;
use Throwable;

/**
 * Chat tutor dengan RAG: cari materi guru yang relevan, lalu minta LLM menjawab berdasarkan materi itu.
 */
class RagChat
{
    public function __construct(
        private ChatModel $ai,
        private Retriever $retriever,
        private SafetyFilter $safety,
    ) {}

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{reply: string, sources: array, grounded: ?bool, log_id: ?int}
     */
    public function answer(string $question, array $history, ?string $deviceId): array
    {
        // Filter keamanan tahap input
        $blocked = $this->safety->selfHarmMessage($question) ?? $this->safety->blockedMessage($question);
        if ($blocked !== null) {
            return ['reply' => $blocked, 'sources' => [], 'grounded' => null, 'log_id' => null];
        }

        // Cari materi guru yang relevan (kalau gagal, tetap menjawab tanpa materi)
        $hits = [];
        try {
            $hits = $this->retriever->search(
                $this->retrievalQuery($question, $history),
                (int) config('services.rag.top_k'),
            );
        } catch (Throwable $e) {
            report($e);
        }

        $topScore = $hits ? $hits[0]['score'] : null;
        $min = (float) config('services.rag.min_score');
        $hits = array_values(array_filter($hits, fn ($h) => $h['score'] >= $min));
        $grounded = count($hits) > 0;

        $reply = $this->ai->ask($question, $history, $this->contextBlock($hits));

        $sources = [];
        foreach ($hits as $i => $h) {
            $sources[] = [
                'n' => $i + 1,
                'module' => $h['module'],
                'snippet' => Str::limit(Str::squish($h['content']), 160),
            ];
        }

        // Catat tanpa identitas, data pribadi disamarkan
        $logId = null;
        try {
            $log = ChatLog::create([
                'device_id' => $deviceId,
                'question' => $this->safety->mask($question),
                'answer' => $this->safety->mask($reply),
                'sources' => $sources ?: null,
                'grounded' => $grounded,
                'top_score' => $topScore,
            ]);
            $logId = $log->id;
        } catch (Throwable $e) {
            report($e);
        }

        return ['reply' => $reply, 'sources' => $sources, 'grounded' => $grounded, 'log_id' => $logId];
    }

    private function retrievalQuery(string $question, array $history): string
    {
        $query = $question;

        // Pertanyaan lanjutan pendek ("jelaskan lagi") dilengkapi pertanyaan sebelumnya.
        if (mb_strlen($question) < 40) {
            foreach (array_reverse($history) as $message) {
                if ($message['role'] === 'user') {
                    $query = $message['content'].' '.$question;
                    break;
                }
            }
        }

        return Str::limit($query, 500, '');
    }

    private function contextBlock(array $hits): string
    {
        if (! $hits) {
            return 'Tidak ada materi guru yang relevan dengan pertanyaan ini. '
                .'Jawab dengan pengetahuan umum yang akurat dan mudah dipahami.';
        }

        $lines = ['MATERI DARI GURU (sumber utama jawabanmu):'];
        foreach ($hits as $i => $h) {
            $lines[] = '['.($i + 1).'] (Modul: '.$h['module'].")\n".$h['content'];
        }
        $lines[] = 'ATURAN: Jawab berdasarkan materi di atas dan tandai rujukannya dengan [1], [2], dan seterusnya. '
            .'Jika materi belum cukup untuk menjawab, katakan bagian mana yang tidak ada di materi, '
            .'lalu boleh melengkapi dengan pengetahuan umum sambil menyebutnya "di luar materi guru". '
            .'Jangan menyebut nomor rujukan yang tidak ada.';

        return implode("\n\n", $lines);
    }
}
