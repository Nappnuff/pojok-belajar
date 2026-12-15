@extends('teacher.layout')
@section('title', 'Masuk')

@section('content')
<div class="mx-auto mt-10 max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="text-xl font-semibold">Masuk sebagai guru</h1>
    <p class="mt-1 text-sm text-slate-500">Kelola materi dan pantau belajar siswa.</p>

    <form method="POST" action="/guru/masuk" class="mt-5 space-y-3">
        @csrf
        <div>
            <label for="password" class="text-sm font-medium">Kata sandi</label>
            <input id="password" name="password" type="password" required autofocus
                   class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-2.5 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15">
            @error('password')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <button class="w-full rounded-xl bg-indigo-600 py-2.5 font-semibold text-white hover:bg-indigo-700">Masuk</button>
    </form>
</div>
@endsection
