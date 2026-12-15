import { getDeviceId } from './device';

const PROGRESS_KEY = 'pojok-belajar:progress:v1';

// Tingkat pemahaman berdasarkan persentase benar.
const LEVELS = [
    {
        min: 90,
        label: 'Sangat paham',
        badge: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
        stroke: 'stroke-emerald-500',
        text: 'Hebat! Kamu menguasai topik ini dengan sangat baik.',
    },
    {
        min: 70,
        label: 'Paham',
        badge: 'bg-sky-100 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300',
        stroke: 'stroke-sky-500',
        text: 'Bagus! Tinggal sedikit lagi. Perhatikan bagian yang masih keliru.',
    },
    {
        min: 40,
        label: 'Mulai paham',
        badge: 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
        stroke: 'stroke-amber-500',
        text: 'Kamu sudah punya dasarnya. Pelajari lagi bagian yang salah, lalu coba latihan lagi.',
    },
    {
        min: 0,
        label: 'Belum paham',
        badge: 'bg-red-100 text-red-700 dark:bg-red-950/50 dark:text-red-300',
        stroke: 'stroke-red-500',
        text: 'Tidak apa-apa, belajar itu bertahap. Minta penjelasan ulang dulu, lalu coba lagi.',
    },
];

export const levelInfo = (pct) => LEVELS.find((l) => pct >= l.min) ?? LEVELS[LEVELS.length - 1];

// Tingkat kesulitan soal berikutnya menyesuaikan hasil sebelumnya.
export const nextLevel = (pct) => (pct < 50 ? 'dasar' : pct < 85 ? 'menengah' : 'lanjut');

const freshQuiz = () => ({
    open: false,
    stage: 'setup', // setup | loading | question | result
    topicInput: '',
    loadingTopic: '',
    topic: '',
    level: 'menengah',
    questions: [],
    index: 0,
    selected: null,
    answers: [],
    result: null,
    previous: [], // teks soal yang sudah muncul, supaya tidak diulang
    sources: [], // modul guru yang dipakai sebagai dasar soal
    grounded: false,
    error: null,
    rid: 0, // penanda permintaan, untuk mengabaikan respons yang sudah dibatalkan
});

export default () => ({
    quiz: freshQuiz(),
    quizProgress: [],

    quizInit() {
        try {
            const saved = JSON.parse(localStorage.getItem(PROGRESS_KEY) || '[]');
            this.quizProgress = Array.isArray(saved) ? saved.filter((h) => h && typeof h.key === 'string') : [];
        } catch {
            this.quizProgress = [];
        }
    },

    quizLevel(pct) {
        return levelInfo(pct);
    },

    quizDate(iso) {
        return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    },

    quizCur() {
        return this.quiz.questions[this.quiz.index] ?? { question: '', options: [], answer: -1, explanation: '', concept: '' };
    },

    quizScrollTop() {
        this.$nextTick(() => this.$refs.quizScroller?.scrollTo({ top: 0 }));
    },

    // Buka panel latihan (layar pilihan topik)
    quizOpen() {
        const rid = this.quiz.rid + 1;
        this.quiz = { ...freshQuiz(), rid, open: true };
    },

    // Buka panel dan langsung buat soal dari percakapan
    quizOpenFromChat() {
        this.quizOpen();
        return this.quizStart();
    },

    quizClose() {
        this.quiz.rid++; // batalkan permintaan yang masih berjalan
        if (this.quiz.stage === 'loading') this.quiz.stage = 'setup';
        this.quiz.open = false;
    },

    quizContext() {
        const list = this.messages
            .filter((m) => !m.failed)
            .slice(-8)
            .map((m) => ({ role: m.role, content: m.content.slice(0, 1500) }));
        while (list.length && list[0].role !== 'user') list.shift();
        return list;
    },

    async quizStart(opts = {}) {
        const q = this.quiz;
        const topic = String(opts.topic ?? '').trim();

        if (!topic && !this.messages.length) {
            q.error = 'Mulai bertanya dulu di chat, atau tulis topik yang ingin dilatih.';
            return;
        }

        q.open = true;
        q.error = null;
        q.stage = 'loading';
        q.loadingTopic = topic;
        this.quizScrollTop();
        const rid = ++q.rid;

        const last = [...this.quizProgress].reverse().find((h) => h.key === topic.toLowerCase());
        const level = opts.level ?? (last ? nextLevel(last.pct) : 'menengah');

        try {
            const res = await fetch('/quiz', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    topic: topic || null,
                    history: topic ? [] : this.quizContext(),
                    level,
                    weak_concepts: opts.weak ?? [],
                    previous: q.previous.slice(-15),
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (rid !== q.rid) return; // dibatalkan

            if (!res.ok) {
                if (res.status === 419) throw new Error('Sesi sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                const validation = data.errors && Object.values(data.errors)[0]?.[0];
                throw new Error(data.error || validation || 'Soal gagal dibuat. Coba lagi.');
            }

            q.topic = data.topic;
            q.level = data.level;
            q.questions = data.questions;
            q.previous = [...q.previous, ...data.questions.map((x) => x.question)].slice(-15);
            q.sources = data.sources ?? [];
            q.grounded = Boolean(data.grounded);
            q.index = 0;
            q.selected = null;
            q.answers = [];
            q.result = null;
            q.stage = 'question';
            this.quizScrollTop();
        } catch (err) {
            if (rid !== q.rid) return;
            q.stage = 'setup';
            q.error =
                err instanceof TypeError ? 'Tidak bisa terhubung ke server. Periksa koneksi internetmu.' : err.message;
        }
    },

    quizSelect(i) {
        const q = this.quiz;
        if (q.selected !== null) return;
        const cur = this.quizCur();
        q.selected = i;
        q.answers.push({ concept: cur.concept, correct: i === cur.answer });
    },

    quizNext() {
        const q = this.quiz;
        if (q.selected === null) return;
        if (q.index + 1 < q.questions.length) {
            q.index++;
            q.selected = null;
            this.quizScrollTop();
        } else {
            this.quizFinish();
        }
    },

    quizFinish() {
        const q = this.quiz;
        const total = q.answers.length;
        const score = q.answers.filter((a) => a.correct).length;
        const pct = total ? Math.round((score / total) * 100) : 0;

        // Rekap per konsep
        const map = new Map();
        for (const a of q.answers) {
            const c = map.get(a.concept) ?? { concept: a.concept, correct: 0, total: 0 };
            c.total++;
            if (a.correct) c.correct++;
            map.set(a.concept, c);
        }
        const concepts = [...map.values()];
        const weak = concepts.filter((c) => c.correct < c.total).map((c) => c.concept);

        const entry = {
            topic: q.topic,
            key: q.topic.toLowerCase().trim(),
            score,
            total,
            pct,
            weak,
            at: new Date().toISOString(),
        };
        this.quizProgress = [...this.quizProgress, entry].slice(-40);
        try {
            localStorage.setItem(PROGRESS_KEY, JSON.stringify(this.quizProgress));
        } catch {
            /* abaikan */
        }

        q.result = {
            score,
            total,
            pct,
            level: levelInfo(pct),
            concepts,
            weak,
            history: this.quizProgress.filter((h) => h.key === entry.key).slice(-6).map((h) => h.pct),
            recommendations: [], // diisi server: bagian materi guru untuk konsep yang salah
        };
        q.stage = 'result';
        this.quizScrollTop();
        this.quizReport(entry, q.level);
    },

    // Kirim hasil (tanpa identitas) ke server untuk dashboard guru, lalu ambil rekomendasi materi
    async quizReport(entry, level) {
        const q = this.quiz;
        try {
            const res = await fetch('/quiz/result', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    device_id: getDeviceId(),
                    topic: entry.topic,
                    level,
                    score: entry.score,
                    total: entry.total,
                    weak: entry.weak.slice(0, 5),
                }),
            });
            if (!res.ok) return;
            const data = await res.json();
            if (q.result && q.topic === entry.topic) q.result.recommendations = data.recommendations ?? [];
        } catch {
            /* laporan gagal tidak mengganggu siswa */
        }
    },

    // Latihan lagi: fokus ke konsep yang salah, kesulitan menyesuaikan hasil terakhir
    quizRetry() {
        const q = this.quiz;
        if (!q.result) return;
        return this.quizStart({ topic: q.topic, weak: q.result.weak, level: nextLevel(q.result.pct) });
    },

    // Minta tutor menjelaskan ulang konsep yang belum dipahami
    quizExplain(concept) {
        const topic = this.quiz.topic;
        this.quiz.open = false;
        this.send(
            `Aku masih belum paham tentang "${concept}" (topik: ${topic}). ` +
                'Tolong jelaskan lagi dengan cara yang berbeda dan beri contoh sederhana.',
        );
    },

    quizOptionClass(i) {
        const q = this.quiz;
        const cur = this.quizCur();
        if (q.selected === null) {
            return 'border-slate-200 bg-white hover:border-indigo-400 hover:bg-indigo-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-indigo-500 dark:hover:bg-slate-700';
        }
        if (i === cur.answer) return 'border-emerald-500 bg-emerald-50 dark:border-emerald-500 dark:bg-emerald-950/40';
        if (i === q.selected) return 'border-red-500 bg-red-50 dark:border-red-500 dark:bg-red-950/40';
        return 'border-slate-200 bg-white opacity-60 dark:border-slate-700 dark:bg-slate-800';
    },

    quizBadgeClass(i) {
        const q = this.quiz;
        const cur = this.quizCur();
        if (q.selected !== null && i === cur.answer) return 'bg-emerald-500 text-white';
        if (q.selected !== null && i === q.selected) return 'bg-red-500 text-white';
        return 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
    },
});
