<?php

namespace App\Services;

use App\Models\Chunk;
use App\Models\Module;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Memotong materi, membuat embedding, lalu menyimpannya.
 */
class ModuleIndexer
{
    private const MAX_CHARS = 200000;
    private const MAX_CHUNKS = 300;

    public function __construct(private TextChunker $chunker, private Embedder $embedder) {}

    public function index(Module $module, string $text): void
    {
        if (mb_strlen($text) > self::MAX_CHARS) {
            throw new RuntimeException('Materi terlalu panjang. Pecah menjadi beberapa modul (maks. 200.000 karakter).');
        }

        $parts = $this->chunker->split($text);

        if (count($parts) === 0) {
            throw new RuntimeException('Teks materi terlalu pendek atau kosong.');
        }

        if (count($parts) > self::MAX_CHUNKS) {
            throw new RuntimeException('Materi menghasilkan terlalu banyak potongan. Pecah menjadi beberapa modul.');
        }

        // Embedding dulu; kalau gagal, data lama tidak tersentuh.
        $vectors = $this->embedder->embed($parts, 'RETRIEVAL_DOCUMENT');

        DB::transaction(function () use ($module, $parts, $vectors) {
            $module->chunks()->delete();

            foreach ($parts as $i => $content) {
                Chunk::create([
                    'module_id' => $module->id,
                    'position' => $i + 1,
                    'content' => $content,
                    'embedding' => json_encode($vectors[$i]),
                ]);
            }

            $module->update(['chunks_count' => count($parts)]);
        });
    }
}
