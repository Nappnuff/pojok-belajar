<?php

namespace App\Console\Commands;

use App\Services\Retriever;
use Illuminate\Console\Command;
use Throwable;

class RagTest extends Command
{
    protected $signature = 'rag:test {question : Pertanyaan uji} {--k=5}';

    protected $description = 'Lihat potongan materi yang ditemukan RAG beserta skornya (untuk menyetel RAG_MIN_SCORE)';

    public function handle(Retriever $retriever): int
    {
        try {
            $hits = $retriever->search((string) $this->argument('question'), (int) $this->option('k'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $hits) {
            $this->warn('Tidak ada hasil. Pastikan ada modul yang DISETUJUI dan sudah diindeks (php artisan rag:reindex).');

            return self::SUCCESS;
        }

        $min = (float) config('services.rag.min_score');
        $this->line("RAG_MIN_SCORE saat ini: {$min} (hasil di bawah ini tidak dipakai AI)");
        $this->newLine();

        foreach ($hits as $i => $h) {
            $mark = $h['score'] >= $min ? '✓ dipakai ' : '✗ dibuang ';
            $this->line(sprintf('%d. [%s skor %.3f] %s (bagian %d)', $i + 1, $mark, $h['score'], $h['module'], $h['position']));
            $this->line('   '.str($h['content'])->squish()->limit(160));
        }

        return self::SUCCESS;
    }
}
