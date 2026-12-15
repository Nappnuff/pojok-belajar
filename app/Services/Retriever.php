<?php

namespace App\Services;

use App\Models\Chunk;

/**
 * Semantic search: mencari potongan materi yang paling mirip dengan pertanyaan.
 * Hanya materi yang sudah disetujui guru yang dipakai.
 */
class Retriever
{
    public function __construct(private Embedder $embedder) {}

    /** @return array<int, array{score: float, module: string, module_id: int, position: int, content: string}> */
    public function search(string $query, int $k = 4): array
    {
        return $this->searchMany([$query], $k)[0] ?? [];
    }

    /**
     * @param  array<int, string>  $queries
     * @return array<int, array<int, array{score: float, module: string, module_id: int, position: int, content: string}>>
     */
    public function searchMany(array $queries, int $k = 4): array
    {
        $queries = array_values(array_filter(array_map('trim', $queries), fn ($q) => $q !== ''));
        if (! $queries) {
            return [];
        }

        $chunks = Chunk::query()
            ->whereHas('module', fn ($q) => $q->where('approved', true))
            ->with('module:id,title')
            ->get();

        if ($chunks->isEmpty()) {
            return array_fill(0, count($queries), []);
        }

        $queryVectors = $this->embedder->embed($queries, 'RETRIEVAL_QUERY');

        $decoded = [];
        foreach ($chunks as $i => $chunk) {
            $decoded[$i] = json_decode($chunk->embedding, true) ?: [];
        }

        $results = [];
        foreach ($queryVectors as $qi => $qv) {
            $scored = [];

            foreach ($chunks as $ci => $chunk) {
                $dv = $decoded[$ci];

                // Vektor sudah ternormalisasi, jadi dot product = cosine similarity.
                if (! $dv || count($dv) !== count($qv)) {
                    continue;
                }

                $dot = 0.0;
                foreach ($qv as $i => $x) {
                    $dot += $x * $dv[$i];
                }

                $scored[] = [
                    'score' => $dot,
                    'module' => $chunk->module->title,
                    'module_id' => $chunk->module_id,
                    'position' => $chunk->position,
                    'content' => $chunk->content,
                ];
            }

            usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
            $results[$qi] = array_slice($scored, 0, $k);
        }

        return $results;
    }
}
