<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiChat
{
    private const SYSTEM_PROMPT = <<<'TXT'
Kamu adalah "Pojok Belajar", asisten belajar untuk siswa SMP/SMA di Indonesia.
- Jawab dalam bahasa Indonesia yang sederhana, ramah, dan mudah dipahami.
- Jelaskan langkah demi langkah dan beri contoh. Untuk soal PR, bimbing siswa
  memahami caranya, jangan hanya memberi jawaban akhir.
- Jika tidak yakin, katakan terus terang. Jangan mengarang fakta.
- Fokus pada pembelajaran. Tolak dengan sopan permintaan yang tidak pantas
  atau tidak berkaitan dengan belajar, lalu arahkan kembali ke topik pelajaran.
TXT;

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    public function ask(string $message, array $history = []): string
    {
        $key = config('services.openai.key');

        if (! $key) {
            throw new RuntimeException('OPENAI_API_KEY belum diatur di file .env');
        }

        $messages = [
            ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
            ...$history,
            ['role' => 'user', 'content' => $message],
        ];

        $response = Http::withToken($key)
            ->timeout(60)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.openai.model'),
                'messages' => $messages,
                'max_tokens' => 800,
            ]);

        if ($response->failed()) {
            report(new RuntimeException('OpenAI error: '.$response->status().' '.$response->body()));

            if ($response->json('error.code') === 'credit_balance_exhausted'
                || $response->json('error.type') === 'insufficient_quota') {
                throw new RuntimeException('Kredit API OpenAI habis. Hubungi admin untuk isi saldo.');
            }

            throw new RuntimeException('Layanan AI sedang bermasalah. Coba lagi sebentar.');
        }

        return trim((string) $response->json('choices.0.message.content', ''));
    }
}
