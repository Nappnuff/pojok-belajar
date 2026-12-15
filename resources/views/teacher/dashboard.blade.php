@extends('teacher.layout')
@section('title', 'Dasbor')

@section('content')
@php
    $levelColors = ['Belum paham' => 'bg-red-500', 'Mulai paham' => 'bg-amber-500', 'Paham' => 'bg-sky-500', 'Sangat paham' => 'bg-emerald-500'];
    $levelTotal = max(array_sum($levels), 1);
@endphp

{{-- Ringkasan --}}
@php
    $cards = [
        ['Siswa aktif', $stats['students'], 'kode perangkat tanpa nama'],
        ['Pertanyaan', $stats['questions'], $stats['grounded'].' bersumber materi guru'],
        ['Latihan soal', $stats['attempts'], $stats['avg'] !== null ? 'rata-rata skor '.$stats['avg'].'%' : 'belum ada'],
        ['Jawaban membantu', $stats['helpfulPct'] !== null ? $stats['helpfulPct'].'%' : '-', $stats['rated'].' penilaian siswa'],
    ];
@endphp
<div class="grid grid-cols-2 gap-3 md:grid-cols-4">
    @foreach ($cards as $card)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">{{ $card[0] }}</p>
            <p class="mt-1 text-3xl font-bold">{{ $card[1] }}</p>
            <p class="mt-0.5 text-xs text-slate-400">{{ $card[2] }}</p>
        </div>
    @endforeach
</div>

<p class="mt-3 text-sm text-slate-500">
    Materi aktif: <strong>{{ $stats['modules'] }}</strong> dari {{ $stats['modulesAll'] }} modul ({{ $stats['chunks'] }} potongan).
    @if ($stats['modules'] === 0)
        <a href="/guru/materi" class="font-medium text-indigo-600 underline">Tambahkan dan setujui materi</a> agar AI menjawab sesuai modulmu.
    @endif
</p>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    {{-- Tingkat pemahaman --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Tingkat pemahaman siswa</h2>
        <p class="text-xs text-slate-500">Dari semua hasil latihan soal.</p>
        <div class="mt-4 space-y-3">
            @foreach ($levels as $label => $count)
                <div>
                    <div class="mb-1 flex justify-between text-sm"><span>{{ $label }}</span><span class="text-slate-500">{{ $count }}</span></div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-200">
                        <div class="h-full rounded-full {{ $levelColors[$label] }}" style="width: {{ round($count / $levelTotal * 100) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Konsep yang sering salah --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Konsep yang paling sering salah</h2>
        <p class="text-xs text-slate-500">Bagian materi yang mungkin perlu dijelaskan ulang di kelas.</p>
        @forelse ($weakConcepts as $concept => $count)
            <div class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-amber-50 px-3.5 py-2.5 text-sm">
                <span class="font-medium">{{ $concept }}</span>
                <span class="shrink-0 text-xs text-amber-700">{{ $count }}× salah</span>
            </div>
        @empty
            <p class="mt-3 rounded-xl bg-slate-50 p-3.5 text-sm text-slate-500">Belum ada data latihan.</p>
        @endforelse
    </section>

    {{-- Per topik --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Skor rata-rata per topik</h2>
        @forelse ($topics as $t)
            <div class="mt-3">
                <div class="mb-1 flex justify-between gap-3 text-sm"><span class="truncate">{{ $t['topic'] }}</span><span class="shrink-0 text-slate-500">{{ $t['avg'] }}% · {{ $t['n'] }}×</span></div>
                <div class="h-2.5 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full bg-indigo-500" style="width: {{ $t['avg'] }}%"></div></div>
            </div>
        @empty
            <p class="mt-3 rounded-xl bg-slate-50 p-3.5 text-sm text-slate-500">Belum ada data latihan.</p>
        @endforelse
    </section>

    {{-- Per siswa (anonim) --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Progres per siswa (anonim)</h2>
        <p class="text-xs text-slate-500">Siswa dikenali dari kode acak perangkat, bukan nama.</p>
        @forelse ($students as $s)
            <div class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                <span class="font-mono font-semibold">#{{ $s['code'] }}</span>
                <span class="text-slate-500">{{ $s['n'] }} latihan · rata-rata {{ $s['avg'] }}%</span>
                <span class="text-xs text-slate-400">{{ $s['last']->format('d M H:i') }}</span>
            </div>
        @empty
            <p class="mt-3 rounded-xl bg-slate-50 p-3.5 text-sm text-slate-500">Belum ada data latihan.</p>
        @endforelse
    </section>
</div>

{{-- Pertanyaan di luar materi --}}
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="font-semibold">Pertanyaan yang belum ada di materi</h2>
    <p class="text-xs text-slate-500">Siswa menanyakan ini tetapi AI tidak menemukan bagian materi yang cocok. Pertimbangkan menambah modul.</p>
    @forelse ($gaps as $g)
        <div class="mt-3 flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm">
            <span>{{ $g->question }}</span>
            <span class="shrink-0 text-xs text-slate-400">{{ $g->created_at->format('d M H:i') }}</span>
        </div>
    @empty
        <p class="mt-3 rounded-xl bg-slate-50 p-3.5 text-sm text-slate-500">Tidak ada.</p>
    @endforelse
</section>

{{-- Log tanya-jawab + verifikasi --}}
<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="font-semibold">Tanya-jawab terbaru</h2>
    <p class="text-xs text-slate-500">Periksa jawaban AI. Tandai yang benar atau perlu diperbaiki sebagai bentuk pengawasan guru.</p>

    @forelse ($logs as $log)
        <div class="mt-4 rounded-xl border border-slate-200 p-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                <span>{{ $log->created_at->format('d M Y H:i') }} · #{{ $log->device_id ? strtoupper(substr($log->device_id, -4)) : '----' }}</span>
                <span class="flex items-center gap-2">
                    <span class="rounded-full px-2 py-0.5 font-medium {{ $log->grounded ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                        {{ $log->grounded ? 'Bersumber materi' : 'Di luar materi' }}
                    </span>
                    @if ($log->top_score !== null)
                        <span>skor {{ number_format($log->top_score, 2) }}</span>
                    @endif
                    @if ($log->rating === 1) <span title="Siswa menilai membantu">👍</span> @elseif ($log->rating === -1) <span title="Siswa menilai kurang membantu">👎</span> @endif
                </span>
            </div>

            <p class="mt-2 font-semibold">{{ $log->question }}</p>
            <p class="mt-1 whitespace-pre-line text-slate-600">{{ \Illuminate\Support\Str::limit($log->answer, 500) }}</p>

            @if ($log->sources)
                <p class="mt-2 text-xs text-slate-500">Sumber: {{ collect($log->sources)->pluck('module')->unique()->implode(', ') }}</p>
            @endif

            <div class="mt-3 flex flex-wrap items-center gap-2">
                @foreach (['benar' => 'Benar', 'perlu_diperbaiki' => 'Perlu diperbaiki'] as $value => $label)
                    <form method="POST" action="/guru/log/{{ $log->id }}/review">
                        @csrf
                        <input type="hidden" name="review" value="{{ $log->teacher_review === $value ? '' : $value }}">
                        <button class="rounded-lg border px-3 py-1.5 text-xs font-medium
                            {{ $log->teacher_review === $value
                                ? ($value === 'benar' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-red-500 bg-red-50 text-red-700')
                                : 'border-slate-300 hover:bg-slate-50' }}">
                            {{ $label }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @empty
        <p class="mt-3 rounded-xl bg-slate-50 p-3.5 text-sm text-slate-500">Belum ada pertanyaan dari siswa.</p>
    @endforelse
</section>
@endsection
