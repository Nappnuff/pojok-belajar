<?php

namespace App\Services;

use App\Contracts\ChatModel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * LLM lokal lewat Ollama (http://127.0.0.1:11434 secara bawaan).
 */
class OllamaChat implements ChatModel
{
    private const SYSTEM_PROMPT = <<<'TXT'
Kamu adalah "Pojok Belajar", asisten belajar untuk siswa SMP/SMA di Indonesia.
- SELALU jawab dalam bahasa Indonesia yang sederhana, ramah, dan mudah dipahami.
- Jelaskan langkah demi langkah dan beri contoh. Untuk soal PR, bimbing siswa
  memahami caranya, jangan hanya memberi jawaban akhir.
- Jika tidak yakin, katakan terus terang. Jangan mengarang fakta.
- Fokus pada pembelajaran. Tolak dengan sopan permintaan yang tidak pantas
  atau tidak berkaitan dengan belajar, lalu arahkan kembali ke topik pelajaran.
TXT;

    public function ask(string $message, array $history = [], string $context = ''): string
    {
        $system = self::SYSTEM_PROMPT.($context !== '' ? "\n\n".$context : '');

        $messages = [['role' => 'system', 'content' => $system]];
        // Riwayat dipangkas: di CPU, makin panjang prompt makin lama jawaban muncul.
        foreach (array_slice($history, -6) as $item) {
            $messages[] = [
                'role' => $item['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => mb_substr((string) $item['content'], 0, 1200),
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        return $this->chat($messages, [
            'temperature' => (float) config('services.ollama.temperature'),
            'num_predict' => (int) config('services.ollama.max_tokens'),
        ]);
    }

    public function json(string $system, string $prompt, int $maxTokens = 8000): array
    {
        $text = $this->chat(
            [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            [
                'temperature' => 0.7,
                'num_predict' => $maxTokens,
            ],
            'json',
        );

        // Jaga-jaga kalau model tetap membungkus dengan ```json ... ```
        $text = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text)));
        $data = json_decode($text, true);

        if (! is_array($data)) {
            report(new RuntimeException('Ollama JSON tidak valid: '.$text));
            throw new RuntimeException('AI menghasilkan format yang tidak valid. Coba lagi.');
        }

        return $data;
    }

    private function chat(array $messages, array $options, ?string $format = null): string
    {
        $model = (string) config('services.ollama.model');

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
            'keep_alive' => config('services.ollama.keep_alive'),
            'options' => $options + ['num_ctx' => (int) config('services.ollama.num_ctx')],
        ];

        if ($format !== null) {
            $payload['format'] = $format;
        }

        $response = $this->post('/api/chat', $payload);

        $text = (string) $response->json('message.content', '');

        // Model "thinking" (mis. qwen3, deepseek-r1) kadang menyertakan <think>...</think>.
        $text = trim((string) preg_replace('#<think>.*?</think>#si', '', $text));

        if ($text === '') {
            report(new RuntimeException('Ollama balasan kosong: '.$response->body()));
            throw new RuntimeException('AI tidak memberi jawaban. Coba ubah pertanyaanmu.');
        }

        return $text;
    }

    private function post(string $path, array $payload): Response
    {
        $base = rtrim((string) config('services.ollama.url'), '/');
        $timeout = (int) config('services.ollama.timeout');

        // LLM lokal bisa lebih lama dari batas 30 dtk bawaan PHP (php artisan serve / Laragon).
        set_time_limit($timeout + 30);

        try {
            $response = Http::timeout($timeout)
                ->post($base.$path, $payload);
        } catch (ConnectionException $e) {
            report($e);
            throw new RuntimeException('Ollama belum berjalan. Buka aplikasi Ollama (atau jalankan "ollama serve") lalu coba lagi.');
        }

        if ($response->failed()) {
            report(new RuntimeException('Ollama error: '.$response->status().' '.$response->body()));

            $error = (string) $response->json('error', '');

            if ($response->status() === 404 || str_contains($error, 'not found')) {
                throw new RuntimeException('Model Ollama belum diunduh. Jalankan: ollama pull '.config('services.ollama.model'));
            }

            throw new RuntimeException('Layanan AI lokal bermasalah. Coba lagi sebentar.');
        }

        return $response;
    }
}
