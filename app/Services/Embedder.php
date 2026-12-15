<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Membuat embedding teks lewat Ollama (lokal, endpoint /api/embed).
 */
class Embedder
{
    /**
     * @param  array<int, string>  $texts
     * @param  string  $task  RETRIEVAL_DOCUMENT (materi) atau RETRIEVAL_QUERY (pertanyaan)
     * @return array<int, array<int, float>> vektor ternormalisasi, urutan sama dengan $texts
     */
    public function embed(array $texts, string $task = 'RETRIEVAL_DOCUMENT'): array
    {
        $vectors = [];

        foreach (array_chunk(array_values($texts), 20) as $batch) {
            foreach ($this->batch($batch, $task) as $vector) {
                $vectors[] = $vector;
            }
        }

        return $vectors;
    }

    /**
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     */
    private function batch(array $texts, string $task): array
    {
        $base = rtrim((string) config('services.ollama.url'), '/');
        $model = (string) config('services.ollama.embedding_model');
        $timeout = (int) config('services.ollama.timeout');

        // Sebagian model (mis. nomic-embed-text) butuh awalan berbeda untuk query vs dokumen.
        $prefix = (string) config($task === 'RETRIEVAL_QUERY'
            ? 'services.ollama.query_prefix'
            : 'services.ollama.document_prefix');

        // Proses lokal bisa lebih lama dari batas 30 dtk bawaan PHP.
        set_time_limit($timeout + 30);

        try {
            $response = Http::timeout($timeout)->post($base.'/api/embed', [
                'model' => $model,
                'input' => array_map(fn ($t) => $prefix.$t, $texts),
                'keep_alive' => config('services.ollama.keep_alive'),
            ]);
        } catch (ConnectionException $e) {
            report($e);
            throw new RuntimeException('Ollama belum berjalan. Buka aplikasi Ollama (atau jalankan "ollama serve") lalu coba lagi.');
        }

        if ($response->failed()) {
            report(new RuntimeException('Ollama embedding error: '.$response->status().' '.$response->body()));

            if ($response->status() === 404 || str_contains((string) $response->json('error', ''), 'not found')) {
                throw new RuntimeException("Model embedding belum diunduh. Jalankan: ollama pull {$model}");
            }

            throw new RuntimeException('Layanan embedding lokal bermasalah. Coba lagi sebentar.');
        }

        $out = [];
        foreach ((array) $response->json('embeddings', []) as $values) {
            $out[] = $this->normalize((array) $values);
        }

        if (count($out) !== count($texts)) {
            throw new RuntimeException('Hasil embedding tidak lengkap. Coba lagi.');
        }

        return $out;
    }

    private function normalize(array $vector): array
    {
        $sum = 0.0;
        foreach ($vector as $x) {
            $sum += $x * $x;
        }
        $norm = sqrt($sum);

        if ($norm <= 0.0) {
            return $vector;
        }

        return array_map(fn ($x) => $x / $norm, $vector);
    }
}
