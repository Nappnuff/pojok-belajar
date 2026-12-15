<?php

namespace App\Console\Commands;

use App\Models\Module;
use App\Services\ModuleIndexer;
use Illuminate\Console\Command;
use Throwable;

class RagReindex extends Command
{
    protected $signature = 'rag:reindex {--module= : ID modul tertentu (kosong = semua)}';

    protected $description = 'Indeks ulang semua materi guru dengan model embedding yang sedang aktif';

    public function handle(ModuleIndexer $indexer): int
    {
        set_time_limit(0);

        $modules = Module::query()
            ->when($this->option('module'), fn ($q, $id) => $q->whereKey($id))
            ->orderBy('id')
            ->get();

        if ($modules->isEmpty()) {
            $this->warn('Belum ada modul untuk diindeks.');

            return self::SUCCESS;
        }

        $this->info('Model embedding: '.config('services.ollama.embedding_model'));

        $failed = 0;
        $bar = $this->output->createProgressBar($modules->count());
        $bar->start();

        foreach ($modules as $module) {
            try {
                $indexer->index($module, $module->body);
            } catch (Throwable $e) {
                $failed++;
                $this->newLine();
                $this->error("Modul #{$module->id} \"{$module->title}\" gagal: ".$e->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info(($modules->count() - $failed).' modul berhasil, '.$failed.' gagal.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
