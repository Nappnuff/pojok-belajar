@extends('teacher.layout')
@section('title', 'Materi')

@section('content')
<div class="grid gap-6 lg:grid-cols-5">

    {{-- Form tambah materi --}}
    <section class="lg:col-span-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Tambah materi</h2>
            <p class="mt-1 text-sm text-slate-500">AI akan menjawab dan membuat soal berdasarkan materi yang kamu setujui.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="/guru/materi" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="title" class="text-sm font-medium">Judul modul</label>
                    <input id="title" name="title" value="{{ old('title') }}" required maxlength="150" placeholder="Contoh: Pengantar Komputer"
                           class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-2.5 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15">
                </div>
                <div>
                    <label for="subject" class="text-sm font-medium">Mata pelajaran <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="subject" name="subject" value="{{ old('subject') }}" maxlength="80"
                           class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-2.5 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15">
                </div>
                <div>
                    <label for="file" class="text-sm font-medium">Unggah file <span class="font-normal text-slate-400">(txt, md, docx, pdf · maks. 5 MB · materi panjang dipecah otomatis)</span></label>
                    <input id="file" name="file" type="file" accept=".txt,.md,.docx,.pdf"
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                </div>
                <p class="text-center text-xs text-slate-400">atau</p>
                <div>
                    <label for="text" class="text-sm font-medium">Tempel teks materi</label>
                    <textarea id="text" name="text" rows="6" placeholder="Tempel isi modul di sini..."
                              class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15">{{ old('text') }}</textarea>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="approved" value="1" checked class="size-4 rounded border-slate-300 text-indigo-600">
                    Langsung setujui (AI boleh memakai materi ini)
                </label>
                <button class="w-full rounded-xl bg-indigo-600 py-2.5 font-semibold text-white hover:bg-indigo-700">Simpan &amp; indeks materi</button>
                <p class="text-xs text-slate-400">Proses pengindeksan memanggil model embedding dan bisa memakan waktu (lebih lama jika AI berjalan lokal di Ollama).</p>
            </form>
        </div>
    </section>

    {{-- Daftar materi --}}
    <section class="lg:col-span-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Daftar materi</h2>

            @forelse ($modules as $m)
                <div class="mt-4 rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $m->title }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{ $m->subject ?: 'Tanpa mapel' }} · {{ $m->chunks_count }} potongan
                                @if ($m->source_name) · {{ $m->source_name }} @endif
                                · {{ $m->created_at->format('d M Y') }}
                            </p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $m->approved ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $m->approved ? 'Disetujui' : 'Draf' }}
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2 text-sm">
                        <form method="POST" action="/guru/materi/{{ $m->id }}/setuju">
                            @csrf
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-50">
                                {{ $m->approved ? 'Batalkan persetujuan' : 'Setujui' }}
                            </button>
                        </form>
                        <form method="POST" action="/guru/materi/{{ $m->id }}/indeks-ulang">
                            @csrf
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium hover:bg-slate-50">Indeks ulang</button>
                        </form>
                        <form method="POST" action="/guru/materi/{{ $m->id }}" onsubmit="return confirm('Hapus materi ini beserta potongannya?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-lg border border-red-200 px-3 py-1.5 font-medium text-red-600 hover:bg-red-50">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Belum ada materi. Tambahkan modul pertamamu di sebelah kiri.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
