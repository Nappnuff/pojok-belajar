<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Pojok Belajar: asisten belajar AI untuk siswa.">
    <title>Pojok Belajar · Asisten Belajar AI</title>

    {{-- Terapkan tema gelap sebelum halaman tampil, supaya tidak berkedip --}}
    <script>
        try {
            if (localStorage.theme === 'dark' || (!('theme' in localStorage) && matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-linear-to-br from-indigo-50 via-white to-sky-50 font-sans text-slate-800 antialiased md:p-6 dark:from-slate-950 dark:via-slate-900 dark:to-indigo-950 dark:text-slate-100">

<div x-data="chat" x-cloak
     @keydown.escape.window="confirmReset = false"
     class="relative mx-auto flex h-dvh w-full max-w-3xl flex-col overflow-hidden bg-white md:h-[calc(100dvh-3rem)] md:rounded-3xl md:border md:border-slate-200 md:shadow-xl dark:bg-slate-900 dark:md:border-slate-800">

    {{-- Header --}}
    <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
        <div class="flex items-center gap-3">
            <div class="flex size-10 items-center justify-center rounded-xl bg-linear-to-br from-indigo-600 to-violet-600 text-white shadow-sm">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3L2 8l10 5 10-5-10-5z"/><path d="M6 10.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-5.5"/></svg>
            </div>
            <div>
                <h1 class="text-base font-semibold leading-tight">Pojok Belajar</h1>
                <p class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                    <span class="relative flex size-2">
                        <span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                    </span>
                    Asisten belajar AI
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1">
            <button type="button" @click="quizOpen()" :disabled="busy"
                    class="flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50 disabled:opacity-40 focus-visible:outline-2 focus-visible:outline-indigo-500 dark:text-indigo-300 dark:hover:bg-slate-800">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v6a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9"/></svg>
                <span class="hidden sm:inline">Latihan soal</span>
            </button>
            <button type="button" @click="toggleDark()" :aria-label="dark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap'"
                    class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                <svg x-show="!dark" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>
                <svg x-show="dark" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
            <button type="button" @click="confirmReset = true" x-show="messages.length" :disabled="busy"
                    class="flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 disabled:opacity-40 focus-visible:outline-2 focus-visible:outline-indigo-500 dark:text-slate-300 dark:hover:bg-slate-800">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span class="hidden sm:inline">Percakapan baru</span>
            </button>
        </div>
    </header>

    {{-- Daftar pesan --}}
    <main x-ref="scroller" role="log" aria-live="polite" class="thin-scroll flex-1 space-y-5 overflow-y-auto px-4 py-6">

        {{-- Tampilan awal --}}
        <div x-show="!messages.length && !loading" class="mx-auto flex h-full max-w-xl flex-col items-center justify-center text-center">
            <div class="mb-4 flex size-16 items-center justify-center rounded-2xl bg-linear-to-br from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-500/30">
                <svg class="size-8" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2 5.6 5.6 2-5.6 2-2 5.6-2-5.6-5.6-2 5.6-2 2-5.6z"/><path d="M19 15l.8 2.2 2.2.8-2.2.8L19 21l-.8-2.2-2.2-.8 2.2-.8L19 15z" opacity=".7"/></svg>
            </div>
            <h2 class="text-2xl font-semibold">Halo! Mau belajar apa hari ini?</h2>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Tanyakan pelajaran atau soal yang belum kamu pahami. Aku akan menjelaskannya langkah demi langkah.</p>

            <div class="mt-6 grid w-full gap-2.5 sm:grid-cols-2">
                <template x-for="s in suggestions" :key="s.text">
                    <button type="button" @click="send(s.text)"
                            class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 text-left text-sm transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-indigo-500 dark:border-slate-700 dark:bg-slate-800/60 dark:hover:border-indigo-500">
                        <span class="text-xl leading-none" x-text="s.icon"></span>
                        <span class="text-slate-700 dark:text-slate-200" x-text="s.text"></span>
                    </button>
                </template>
            </div>

            <button type="button" @click="quizOpen()"
                    class="mt-5 inline-flex items-center gap-2 rounded-full bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100 focus-visible:outline-2 focus-visible:outline-indigo-500 dark:bg-indigo-950/50 dark:text-indigo-300 dark:hover:bg-indigo-950">
                📝 Uji pemahamanku
            </button>
            <p class="mt-4 max-w-sm text-xs text-slate-400">Pertanyaan dan hasil latihanmu dicatat tanpa nama agar guru bisa melihat bagian yang sulit. Jangan menulis data pribadi (nama lengkap, alamat, nomor telepon).</p>
        </div>

        {{-- Pesan --}}
        <template x-for="m in messages" :key="m.id">
            <div class="msg-in group flex items-end gap-2.5" :class="m.role === 'user' && 'flex-row-reverse'">
                <div x-show="m.role === 'assistant'" class="mb-5 flex size-8 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-indigo-600 to-violet-600 text-white">
                    <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2 5.6 5.6 2-5.6 2-2 5.6-2-5.6-5.6-2 5.6-2 2-5.6z"/></svg>
                </div>

                <div class="flex min-w-0 max-w-[85%] flex-col gap-1" :class="m.role === 'user' ? 'items-end' : 'items-start'">
                    <template x-if="m.role === 'user'">
                        <div class="rounded-2xl rounded-br-md bg-indigo-600 px-4 py-2.5 text-[15px] leading-relaxed break-words whitespace-pre-wrap text-white shadow-sm" x-text="m.content"></div>
                    </template>
                    <template x-if="m.role === 'assistant'">
                        <div class="md min-w-0 rounded-2xl rounded-bl-md bg-slate-100 px-4 py-2.5 text-[15px] leading-relaxed break-words text-slate-800 dark:bg-slate-800 dark:text-slate-100" x-html="render(m.content)"></div>
                    </template>

                    <template x-if="m.role === 'assistant' && m.grounded === true && m.sources?.length">
                        <details class="w-full rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs text-emerald-900 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-100">
                            <summary class="cursor-pointer font-medium select-none">📚 Bersumber dari materi guru (<span x-text="m.sources.length"></span>)</summary>
                            <ul class="mt-2 space-y-2">
                                <template x-for="s in m.sources" :key="s.n">
                                    <li>
                                        <span class="font-semibold" x-text="'[' + s.n + '] ' + s.module"></span>
                                        <p class="mt-0.5 opacity-80" x-text="s.snippet"></p>
                                    </li>
                                </template>
                            </ul>
                        </details>
                    </template>
                    <p x-show="m.role === 'assistant' && m.grounded === false" class="px-1 text-[11px] text-amber-600 dark:text-amber-400">Jawaban ini di luar materi yang diunggah guru.</p>

                    <div class="flex items-center gap-2 px-1 text-[11px] text-slate-400">
                        <span x-text="formatTime(m.at)"></span>
                        <button type="button" x-show="m.role === 'assistant' && typingId !== m.id" @click="copy(m)"
                                class="flex items-center gap-1 rounded px-1 py-0.5 transition hover:text-indigo-600 focus-visible:opacity-100 sm:opacity-0 sm:group-hover:opacity-100 dark:hover:text-indigo-400">
                            <svg x-show="copiedId !== m.id" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/></svg>
                            <svg x-show="copiedId === m.id" class="size-3.5 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                            <span x-text="copiedId === m.id ? 'Tersalin' : 'Salin'"></span>
                        </button>
                        <template x-if="m.role === 'assistant' && m.logId && typingId !== m.id">
                            <span class="flex items-center gap-0.5">
                                <button type="button" @click="rate(m, 1)" aria-label="Jawaban ini membantu" :class="m.rating === 1 ? '' : 'opacity-40 hover:opacity-100'" class="rounded p-1 text-sm transition">👍</button>
                                <button type="button" @click="rate(m, -1)" aria-label="Jawaban ini kurang membantu" :class="m.rating === -1 ? '' : 'opacity-40 hover:opacity-100'" class="rounded p-1 text-sm transition">👎</button>
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        {{-- Ajakan latihan setelah AI menjawab --}}
        <div x-show="canOfferQuiz" x-transition.opacity class="flex justify-center">
            <button type="button" @click="quizOpenFromChat()"
                    class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-white px-4 py-2 text-sm font-medium text-indigo-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-indigo-50 hover:shadow-md focus-visible:outline-2 focus-visible:outline-indigo-500 dark:border-indigo-900 dark:bg-slate-800 dark:text-indigo-300 dark:hover:bg-slate-700">
                📝 Uji pemahamanku tentang ini
            </button>
        </div>

        {{-- Indikator "sedang berpikir" --}}
        <div x-show="loading" x-transition.opacity class="flex items-end gap-2.5">
            <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-indigo-600 to-violet-600 text-white">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2 5.6 5.6 2-5.6 2-2 5.6-2-5.6-5.6-2 5.6-2 2-5.6z"/></svg>
            </div>
            <div class="flex items-center gap-1.5 rounded-2xl rounded-bl-md bg-slate-100 px-4 py-3.5 dark:bg-slate-800" aria-label="AI sedang menulis jawaban">
                <span class="size-2 animate-bounce rounded-full bg-slate-400 [animation-delay:-0.3s]"></span>
                <span class="size-2 animate-bounce rounded-full bg-slate-400 [animation-delay:-0.15s]"></span>
                <span class="size-2 animate-bounce rounded-full bg-slate-400"></span>
            </div>
        </div>

        {{-- Pesan error --}}
        <div x-show="error" x-transition class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
            <div class="flex-1">
                <p x-text="error"></p>
                <button type="button" @click="retry()" class="mt-2 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-red-500">Coba lagi</button>
            </div>
        </div>
    </main>

    {{-- Kolom input --}}
    <footer class="border-t border-slate-200 bg-white/80 px-4 pt-3 pb-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
        <form @submit.prevent="send()" class="flex items-end gap-2 rounded-2xl border border-slate-300 bg-white p-2 shadow-sm transition focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800">
            <textarea x-ref="input" x-model="input" rows="1" :maxlength="maxLength"
                      @input="resize()" @keydown.enter="onEnter($event)"
                      placeholder="Ketik pertanyaanmu di sini..." aria-label="Pertanyaan"
                      class="max-h-40 min-h-10 flex-1 resize-none bg-transparent px-2 py-2 text-[15px] leading-relaxed outline-none placeholder:text-slate-400"></textarea>
            <button type="submit" :disabled="!canSend" aria-label="Kirim pesan"
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white transition hover:bg-indigo-700 active:scale-95 disabled:cursor-not-allowed disabled:bg-slate-300 dark:disabled:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </form>
        <div class="mt-2 flex items-center justify-between px-1 text-[11px] text-slate-400">
            <span>AI bisa keliru. Periksa kembali jawaban yang penting. <a href="/guru" class="underline hover:text-indigo-600">Area guru</a></span>
            <span x-show="input.length > 800" :class="input.length >= maxLength && 'font-medium text-red-500'" x-text="input.length + '/' + maxLength"></span>
            <span x-show="input.length <= 800" class="hidden sm:inline">Enter kirim · Shift+Enter baris baru</span>
        </div>
    </footer>

    {{-- Panel latihan soal --}}
    <section x-show="quiz.open" x-transition.opacity class="absolute inset-0 z-40 flex flex-col bg-white dark:bg-slate-900" role="dialog" aria-modal="true" aria-label="Latihan soal">
        <header class="flex items-center gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
            <button type="button" @click="quizClose()" aria-label="Kembali ke chat"
                    class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
            </button>
            <div class="min-w-0">
                <h2 class="text-base font-semibold leading-tight">Uji Pemahaman</h2>
                <p x-show="quiz.topic && quiz.stage !== 'setup'" class="truncate text-xs text-slate-500 dark:text-slate-400" x-text="quiz.topic"></p>
            </div>
        </header>

        <div x-ref="quizScroller" class="thin-scroll flex-1 overflow-y-auto px-4 py-6">
            <div class="mx-auto max-w-xl">

                {{-- Pilih topik --}}
                <div x-show="quiz.stage === 'setup'">
                    <div class="text-center">
                        <div class="mx-auto mb-4 flex size-16 items-center justify-center rounded-2xl bg-linear-to-br from-indigo-600 to-violet-600 text-3xl shadow-lg shadow-indigo-500/30">📝</div>
                        <h2 class="text-2xl font-semibold">Seberapa paham kamu?</h2>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Kerjakan 5 soal singkat. Soalnya dibuat sesuai topik yang kamu tanyakan, lalu kamu dapat tingkat pemahaman dan saran apa yang perlu dipelajari lagi. Tanpa login; hasilnya dicatat tanpa nama agar guru bisa memantau.</p>
                    </div>

                    <div x-show="quiz.error" x-transition class="mt-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200">
                        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                        <p x-text="quiz.error"></p>
                    </div>

                    <div class="mt-6 space-y-4">
                        <template x-if="messages.length">
                            <div>
                                <button type="button" @click="quizStart()"
                                        class="w-full rounded-xl bg-indigo-600 px-4 py-3.5 text-left text-white shadow-sm transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                                    <span class="block font-semibold">Dari percakapan tadi</span>
                                    <span class="mt-0.5 block text-sm text-indigo-100">Soal dibuat dari topik yang barusan kamu tanyakan.</span>
                                </button>
                                <div class="mt-4 flex items-center gap-3 text-xs text-slate-400">
                                    <span class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></span>atau<span class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></span>
                                </div>
                            </div>
                        </template>

                        <form @submit.prevent="quizStart({ topic: quiz.topicInput })" class="space-y-2.5">
                            <label for="quiz-topic" class="text-sm font-medium">Tulis topik yang ingin dilatih</label>
                            <input id="quiz-topic" type="text" x-model="quiz.topicInput" maxlength="100" autocomplete="off"
                                   placeholder="Contoh: pecahan, fotosintesis, teks eksposisi"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 dark:border-slate-700 dark:bg-slate-800">
                            <button type="submit" :disabled="!quiz.topicInput.trim()"
                                    class="w-full rounded-xl border border-indigo-600 px-4 py-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50 disabled:cursor-not-allowed disabled:border-slate-300 disabled:text-slate-400 disabled:hover:bg-transparent dark:text-indigo-300 dark:hover:bg-slate-800 dark:disabled:border-slate-700">
                                Mulai dengan topik ini
                            </button>
                        </form>
                    </div>

                    <div x-show="quizProgress.length" class="mt-8">
                        <h3 class="mb-2 text-sm font-semibold">Riwayat latihanmu</h3>
                        <ul class="space-y-2">
                            <template x-for="(h, i) in quizProgress.slice(-5).reverse()" :key="h.at + i">
                                <li class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm dark:border-slate-700">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium" x-text="h.topic"></p>
                                        <p class="text-xs text-slate-500" x-text="quizDate(h.at) + ' · ' + h.score + '/' + h.total + ' benar'"></p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold" :class="quizLevel(h.pct).badge" x-text="quizLevel(h.pct).label"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                {{-- Menyusun soal --}}
                <div x-show="quiz.stage === 'loading'" class="flex flex-col items-center py-20 text-center">
                    <div class="size-12 animate-spin rounded-full border-4 border-indigo-200 border-t-indigo-600"></div>
                    <p class="mt-5 font-medium">Menyusun soal untukmu...</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" x-text="quiz.loadingTopic ? 'Topik: ' + quiz.loadingTopic : 'Berdasarkan apa yang kamu tanyakan tadi'"></p>
                    <p class="mt-3 text-xs text-slate-400">Biasanya 5-15 detik</p>
                </div>

                {{-- Soal --}}
                <template x-if="quiz.stage === 'question' && quiz.questions.length">
                    <div class="msg-in">
                        <div class="mb-5">
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
                                <span x-text="'Soal ' + (quiz.index + 1) + ' dari ' + quiz.questions.length"></span>
                                <span class="truncate rounded-full bg-indigo-50 px-2.5 py-0.5 font-medium text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300" x-text="quizCur().concept"></span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                <div class="h-full rounded-full bg-indigo-600 transition-all duration-500"
                                     :style="`width:${((quiz.index + (quiz.selected !== null ? 1 : 0)) / quiz.questions.length) * 100}%`"></div>
                            </div>
                        </div>

                        <p x-show="quiz.grounded && quiz.sources.length" class="mb-2 text-xs text-emerald-700 dark:text-emerald-400" x-text="'📚 Berdasarkan materi guru: ' + quiz.sources.join(', ')"></p>
                        <h3 class="text-lg leading-snug font-semibold" x-text="quizCur().question"></h3>

                        <div class="mt-5 space-y-2.5">
                            <template x-for="(opt, i) in quizCur().options" :key="quiz.index + '-' + i">
                                <button type="button" @click="quizSelect(i)" :disabled="quiz.selected !== null" :class="quizOptionClass(i)"
                                        class="flex w-full items-start gap-3 rounded-xl border p-3.5 text-left text-[15px] transition disabled:cursor-default">
                                    <span :class="quizBadgeClass(i)" class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold" x-text="'ABCD'[i]"></span>
                                    <span class="pt-0.5" x-text="opt"></span>
                                </button>
                            </template>
                        </div>

                        <div x-show="quiz.selected !== null" x-transition class="mt-4 rounded-xl p-4 text-sm"
                             :class="quiz.selected === quizCur().answer ? 'bg-emerald-50 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100' : 'bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:text-amber-100'">
                            <p class="font-semibold" x-text="quiz.selected === quizCur().answer ? 'Benar! 🎉' : 'Belum tepat'"></p>
                            <p class="mt-1 leading-relaxed" x-text="quizCur().explanation"></p>
                        </div>

                        <button type="button" x-show="quiz.selected !== null" @click="quizNext()"
                                class="mt-4 w-full rounded-xl bg-indigo-600 py-3 font-semibold text-white transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500"
                                x-text="quiz.index + 1 < quiz.questions.length ? 'Soal berikutnya' : 'Lihat hasil'"></button>
                    </div>
                </template>

                {{-- Hasil --}}
                <template x-if="quiz.stage === 'result' && quiz.result">
                    <div class="msg-in space-y-7">
                        <div class="text-center">
                            <div class="relative mx-auto size-36">
                                <svg viewBox="0 0 100 100" class="size-36 -rotate-90" aria-hidden="true">
                                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="9" class="stroke-slate-200 dark:stroke-slate-700"/>
                                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="9" stroke-linecap="round" :class="quiz.result.level.stroke" :stroke-dasharray="(quiz.result.pct * 2.64) + ' 264'"/>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center">
                                    <span class="text-3xl font-bold" x-text="quiz.result.pct + '%'"></span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400" x-text="quiz.result.score + ' dari ' + quiz.result.total + ' benar'"></span>
                                </div>
                            </div>
                            <span class="mt-4 inline-block rounded-full px-4 py-1.5 text-sm font-semibold" :class="quiz.result.level.badge" x-text="quiz.result.level.label"></span>
                            <p class="mx-auto mt-3 max-w-sm text-sm text-slate-600 dark:text-slate-300" x-text="quiz.result.level.text"></p>
                        </div>

                        <div>
                            <h3 class="mb-3 text-sm font-semibold">Pemahaman per konsep</h3>
                            <div class="space-y-3">
                                <template x-for="c in quiz.result.concepts" :key="c.concept">
                                    <div>
                                        <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                                            <span x-text="c.concept"></span>
                                            <span class="shrink-0 text-slate-500 dark:text-slate-400" x-text="c.correct + '/' + c.total"></span>
                                        </div>
                                        <div class="h-2 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                            <div class="h-full rounded-full" :class="c.correct === c.total ? 'bg-emerald-500' : (c.correct === 0 ? 'bg-red-500' : 'bg-amber-500')" :style="`width:${(c.correct / c.total) * 100}%`"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div x-show="quiz.result.weak.length">
                            <h3 class="mb-2 text-sm font-semibold">Perlu dipelajari lagi</h3>
                            <ul class="space-y-2">
                                <template x-for="w in quiz.result.weak" :key="w">
                                    <li class="flex items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm dark:border-amber-900/50 dark:bg-amber-950/30">
                                        <span class="font-medium" x-text="w"></span>
                                        <button type="button" @click="quizExplain(w)" class="shrink-0 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50 dark:bg-slate-800 dark:text-indigo-300 dark:hover:bg-slate-700">Jelaskan lagi</button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <p x-show="!quiz.result.weak.length" class="rounded-xl bg-emerald-50 p-3.5 text-sm text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">Semua konsep sudah kamu kuasai. Coba soal yang lebih menantang!</p>

                        <div x-show="quiz.result.recommendations.length">
                            <h3 class="mb-2 text-sm font-semibold">Baca lagi di materi guru</h3>
                            <ul class="space-y-2">
                                <template x-for="r in quiz.result.recommendations" :key="r.concept">
                                    <li class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm dark:border-emerald-900/50 dark:bg-emerald-950/30">
                                        <p class="font-medium" x-text="r.concept + ' → ' + r.module"></p>
                                        <p class="mt-0.5 text-xs opacity-80" x-text="r.snippet"></p>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div x-show="quiz.result.history.length > 1">
                            <h3 class="mb-2 text-sm font-semibold">Perkembanganmu di topik ini</h3>
                            <div class="flex h-24 items-end gap-2">
                                <template x-for="(p, i) in quiz.result.history" :key="i">
                                    <div class="flex flex-1 flex-col items-center gap-1">
                                        <span class="text-[10px] text-slate-500" x-text="p + '%'"></span>
                                        <div class="w-full rounded-t bg-indigo-500/80" :style="`height:${Math.max(p, 6) * 0.6}px`"></div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="space-y-2.5 pt-1">
                            <button type="button" @click="quizRetry()"
                                    class="w-full rounded-xl bg-indigo-600 py-3 font-semibold text-white transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500"
                                    x-text="quiz.result.weak.length ? 'Latihan lagi (fokus yang belum paham)' : 'Coba soal yang lebih menantang'"></button>
                            <button type="button" @click="quizClose()"
                                    class="w-full rounded-xl border border-slate-300 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Kembali ke chat</button>
                        </div>
                    </div>
                </template>

            </div>
        </div>
    </section>

    {{-- Konfirmasi percakapan baru --}}
    <div x-show="confirmReset" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="confirmReset = false">
        <div x-show="confirmReset" x-transition class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl dark:bg-slate-800" role="dialog" aria-modal="true" aria-labelledby="reset-title">
            <h3 id="reset-title" class="text-base font-semibold">Mulai percakapan baru?</h3>
            <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">Riwayat percakapan saat ini akan dihapus dari perangkat ini.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="confirmReset = false" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">Batal</button>
                <button type="button" @click="reset()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">Ya, mulai baru</button>
            </div>
        </div>
    </div>
</div>

</body>
</html>
