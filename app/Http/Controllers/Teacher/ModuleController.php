<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\DocumentReader;
use App\Services\ModuleIndexer;
use App\Services\ModuleSplitter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ModuleController extends Controller
{
    public function index(): View
    {
        return view('teacher.modules', [
            'modules' => Module::latest()->get(),
        ]);
    }

    public function store(Request $request, DocumentReader $reader, ModuleIndexer $indexer, ModuleSplitter $splitter): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subject' => ['nullable', 'string', 'max:80'],
            'file' => ['nullable', 'file', 'max:5120', 'extensions:txt,md,docx,pdf'],
            'text' => ['nullable', 'string', 'max:200000'],
        ]);

        if (! $request->hasFile('file') && blank($data['text'] ?? null)) {
            return back()->withInput()->withErrors(['text' => 'Unggah file atau tempel teks materinya.']);
        }

        set_time_limit(0);

        $created = [];

        try {
            $text = $request->hasFile('file')
                ? $reader->read($request->file('file'))
                : (string) $data['text'];

            // Materi panjang otomatis dipecah jadi beberapa modul agar muat di batas indeks.
            $parts = $splitter->split($text);

            if (count($parts) === 0) {
                throw new RuntimeException('Teks materi kosong atau tidak terbaca.');
            }

            foreach ($parts as $i => $part) {
                $title = count($parts) > 1
                    ? $data['title'].' – '.$part['label'].' ('.($i + 1).'/'.count($parts).')'
                    : $data['title'];

                $module = Module::create([
                    'title' => $title,
                    'subject' => $data['subject'] ?? null,
                    'source_name' => $request->hasFile('file') ? $request->file('file')->getClientOriginalName() : null,
                    'body' => $part['text'],
                    'approved' => $request->boolean('approved'),
                ]);
                $created[] = $module;

                $indexer->index($module, $part['text']);
            }
        } catch (RuntimeException $e) {
            return $this->failed($created, $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return $this->failed($created, 'Materi gagal diproses. Periksa file dan coba lagi.');
        }

        $n = count($created);

        return redirect('/guru/materi')->with('status', $n > 1
            ? "Materi dipecah menjadi {$n} modul dan berhasil diindeks."
            : 'Materi berhasil ditambahkan dan diindeks.');
    }

    /**
     * Modul yang sudah berhasil diindeks dipertahankan; yang gagal dihapus,
     * supaya guru tinggal mengunggah ulang atau memakai "Indeks ulang".
     *
     * @param  array<int, Module>  $created
     */
    private function failed(array $created, string $message): RedirectResponse
    {
        $kept = 0;

        foreach ($created as $module) {
            if ($module->chunks_count > 0) {
                $kept++;
            } else {
                $module->delete();
            }
        }

        if ($kept > 0) {
            $message .= " ({$kept} bagian sebelumnya sudah tersimpan; hapus dulu dari daftar jika ingin mengunggah ulang dari awal.)";

            return redirect('/guru/materi')->withErrors(['text' => $message]);
        }

        return back()->withInput()->withErrors(['text' => $message]);
    }

    public function toggle(Module $module): RedirectResponse
    {
        $module->update(['approved' => ! $module->approved]);

        return back()->with('status', $module->approved ? 'Materi disetujui dan dipakai AI.' : 'Materi tidak lagi dipakai AI.');
    }

    public function reindex(Module $module, ModuleIndexer $indexer): RedirectResponse
    {
        set_time_limit(300);

        try {
            $indexer->index($module, $module->body);
        } catch (RuntimeException $e) {
            return back()->withErrors(['text' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['text' => 'Indeks ulang gagal. Coba lagi.']);
        }

        return back()->with('status', 'Materi berhasil diindeks ulang.');
    }

    public function destroy(Module $module): RedirectResponse
    {
        $module->delete();

        return back()->with('status', 'Materi dihapus.');
    }
}
