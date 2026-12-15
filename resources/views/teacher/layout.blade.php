<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Area Guru') · Pojok Belajar</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-100 font-sans text-slate-800 antialiased">
<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
        <div class="flex items-center gap-3">
            <div class="flex size-9 items-center justify-center rounded-xl bg-linear-to-br from-indigo-600 to-violet-600 text-white">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3L2 8l10 5 10-5-10-5z"/><path d="M6 10.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-5.5"/></svg>
            </div>
            <span class="font-semibold">Pojok Belajar <span class="font-normal text-slate-500">· Area Guru</span></span>
        </div>
        @if (session('teacher'))
            <nav class="flex items-center gap-1 text-sm">
                <a href="/guru" class="rounded-lg px-3 py-2 font-medium hover:bg-slate-100">Dasbor</a>
                <a href="/guru/materi" class="rounded-lg px-3 py-2 font-medium hover:bg-slate-100">Materi</a>
                <a href="/" target="_blank" class="rounded-lg px-3 py-2 font-medium hover:bg-slate-100">Halaman siswa</a>
                <form method="POST" action="/guru/keluar">
                    @csrf
                    <button class="rounded-lg px-3 py-2 font-medium text-slate-500 hover:bg-slate-100">Keluar</button>
                </form>
            </nav>
        @endif
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 py-6">
    @if (session('status'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
