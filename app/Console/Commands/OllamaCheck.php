<?php

namespace App\Console\Commands;

use App\Contracts\ChatModel;
use App\Models\Chunk;
use App\Services\Embedder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class OllamaCheck extends Command
{
    protected $signature = 'ollama:check';

    protected $description = 'Periksa koneksi Ollama, model yang dibutuhkan, dan kecocokan indeks materi';

    public function handle(ChatModel $chat, Embedder $embedder): int
    {
        $url = rtrim((string) config('services.ollama.url'), '/');
        $model = (string) config('services.ollama.model');
        $embModel = (string) config('services.ollama.embedding_model');

        $this->line("Ollama URL         : {$url}");
        $this->line("Model chat         : {$model}");
        $this->line("Model embedding    : {$embModel}");
        $this->newLine();

        // 1. Server jalan?
        try {
            $tags = Http::timeout(5)->get($url.'/api/tags');
        } catch (Throwable) {
            $this->error('✗ Ollama tidak bisa dihubungi. Buka aplikasi Ollama (ikon di system tray) atau jalankan: ollama serve');

            return self::FAILURE;
        }

        $this->info('✓ Ollama berjalan');

        // 2. Model sudah di-pull?
        $installed = array_map(fn ($m) => (string) ($m['name'] ?? ''), (array) $tags->json('models', []));
        $has = fn (string $name) => in_array($name, $installed, true) || in_array($name.':latest', $installed, true);
        $ok = true;

        foreach ([$model, $embModel] as $name) {
            if ($has($name)) {
                $this->info("✓ Model {$name} tersedia");
            } else {
                $ok = false;
                $this->error("✗ Model {$name} belum diunduh → jalankan: ollama pull {$name}");
            }
        }

        if (! $ok) {
            return self::FAILURE;
        }

        // 3. Tes embedding & chat sungguhan
        try {
            $start = microtime(true);
            $vec = $embedder->embed(['Tes embedding Pojok Belajar'])[0] ?? [];
            $this->info(sprintf('✓ Embedding OK (%d dimensi, %.1f dtk)', count($vec), microtime(true) - $start));
        } catch (Throwable $e) {
            $this->error('✗ Embedding gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        try {
            $this->line('… Tes chat (pertama kali bisa lama karena model dimuat ke RAM)');
            $start = microtime(true);
            $reply = $chat->ask('Sebutkan 3 planet dalam satu kalimat singkat.');
            $this->info(sprintf('✓ Chat OK (%.1f dtk)', microtime(true) - $start));
            $this->line('  Jawaban: '.str($reply)->squish()->limit(200));
        } catch (Throwable $e) {
            $this->error('✗ Chat gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        // 4. Indeks lama cocok dengan model embedding sekarang?
        $sample = Chunk::query()->first();
        if ($sample) {
            $storedDims = count(json_decode($sample->embedding, true) ?: []);
            if ($storedDims !== count($vec)) {
                $this->newLine();
                $this->warn("⚠ Materi di database diindeks dengan {$storedDims} dimensi, model sekarang ".count($vec).' dimensi.');
                $this->warn('  Jalankan: php artisan rag:reindex');
            } else {
                $this->newLine();
                $this->comment('Catatan: jika kamu baru ganti model embedding, jalankan php artisan rag:reindex');
                $this->comment('(dimensi bisa sama walau modelnya beda, dan itu tidak terdeteksi otomatis).');
            }
        }

        return self::SUCCESS;
    }
}
