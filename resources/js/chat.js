import { renderMarkdown } from './markdown';
import quizMixin from './quiz';
import { getDeviceId } from './device';

const STORE_KEY = 'pojok-belajar:chat:v1';

export default () => ({
    ...quizMixin(),

    deviceId: null,
    messages: [],
    input: '',
    loading: false, // menunggu respons server
    typingId: null, // pesan AI yang sedang "diketik"
    error: null,
    dark: document.documentElement.classList.contains('dark'),
    copiedId: null,
    confirmReset: false,
    maxLength: 1000,
    suggestions: [
        { icon: '🧮', text: 'Jelaskan cara menghitung luas lingkaran' },
        { icon: '🔬', text: 'Apa itu fotosintesis? Jelaskan dengan sederhana' },
        { icon: '📝', text: 'Bantu aku memahami teks eksposisi' },
        { icon: '🌏', text: 'Kenapa bisa terjadi gempa bumi?' },
    ],

    init() {
        this.deviceId = getDeviceId();
        this.quizInit();
        try {
            const saved = JSON.parse(localStorage.getItem(STORE_KEY) || '[]');
            this.messages = saved.filter((m) => ['user', 'assistant'].includes(m.role) && typeof m.content === 'string');
        } catch {
            this.messages = [];
        }
        this.$nextTick(() => {
            this.scrollDown(false);
            this.$refs.input?.focus();
        });
    },

    get busy() {
        return this.loading || this.typingId !== null;
    },

    get canOfferQuiz() {
        return this.messages.length > 0 && this.messages[this.messages.length - 1].role === 'assistant' && !this.busy;
    },

    get canSend() {
        return this.input.trim().length > 0 && !this.busy;
    },

    render(text) {
        return renderMarkdown(text);
    },

    uid() {
        return Date.now() + Math.random();
    },

    formatTime(iso) {
        return new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    },

    save() {
        try {
            localStorage.setItem(
                STORE_KEY,
                JSON.stringify(this.messages.filter((m) => m.id !== this.typingId).slice(-60)),
            );
        } catch {
            /* penyimpanan penuh / diblokir: abaikan */
        }
    },

    scrollDown(smooth = true) {
        this.$nextTick(() => {
            const el = this.$refs.scroller;
            if (el) el.scrollTo({ top: el.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
        });
    },

    resize() {
        const el = this.$refs.input;
        if (!el) return;
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 160) + 'px';
    },

    onEnter(e) {
        if (e.shiftKey || e.isComposing) return;
        e.preventDefault();
        this.send();
    },

    async send(text = this.input) {
        text = String(text).trim();
        if (!text || this.busy) return;

        this.error = null;
        this.input = '';
        this.$nextTick(() => this.resize());

        this.messages.push({ id: this.uid(), role: 'user', content: text, at: new Date().toISOString() });
        this.save();
        await this.ask();
    },

    async retry() {
        const last = this.messages[this.messages.length - 1];
        if (!last || last.role !== 'user' || this.busy) return;
        this.error = null;
        last.failed = false;
        await this.ask();
    },

    async ask() {
        const last = this.messages[this.messages.length - 1];
        this.loading = true;
        this.scrollDown();

        // Riwayat: maks 10 pesan sebelum pertanyaan ini, harus diawali "user",
        // dan tiap isi dipotong 4000 karakter (batas validasi di server).
        const history = this.messages
            .slice(0, -1)
            .filter((m) => !m.failed)
            .slice(-10)
            .map((m) => ({ role: m.role, content: m.content.slice(0, 4000) }));
        while (history.length && history[0].role !== 'user') history.shift();

        try {
            const res = await fetch('/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ message: last.content, history, device_id: this.deviceId }),
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                if (res.status === 419) throw new Error('Sesi sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                const validation = data.errors && Object.values(data.errors)[0]?.[0];
                throw new Error(data.error || validation || 'Terjadi kesalahan. Coba lagi.');
            }

            this.loading = false;
            await this.reveal(data.reply, data);
        } catch (err) {
            this.loading = false;
            last.failed = true;
            this.error =
                err instanceof TypeError ? 'Tidak bisa terhubung ke server. Periksa koneksi internetmu.' : err.message;
            this.scrollDown();
        }
    },

    // Efek mengetik: teks muncul bertahap (maks ± 1,5 detik).
    async reveal(full, meta = {}) {
        const msg = {
            id: this.uid(),
            role: 'assistant',
            content: '',
            at: new Date().toISOString(),
            sources: meta.sources ?? [],
            grounded: meta.grounded ?? null, // true = dari materi guru, false = di luar materi
            logId: meta.log_id ?? null,
            rating: null,
        };
        this.messages.push(msg);
        const live = this.messages[this.messages.length - 1];
        this.typingId = msg.id;

        const step = Math.max(3, Math.ceil(full.length / 90));
        for (let i = step; i < full.length; i += step) {
            live.content = full.slice(0, i);
            this.scrollDown(false);
            await new Promise((r) => setTimeout(r, 16));
        }
        live.content = full;
        this.typingId = null;
        this.save();
        this.scrollDown();
        this.$refs.input?.focus();
    },

    async copy(m) {
        try {
            await navigator.clipboard.writeText(m.content);
        } catch {
            const ta = document.createElement('textarea');
            ta.value = m.content;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
        this.copiedId = m.id;
        setTimeout(() => {
            if (this.copiedId === m.id) this.copiedId = null;
        }, 1500);
    },

    // Umpan balik siswa: 1 = membantu, -1 = kurang membantu (klik lagi untuk batal)
    async rate(m, value) {
        if (!m.logId) return;
        const prev = m.rating;
        const next = m.rating === value ? 0 : value;
        m.rating = next === 0 ? null : next;
        this.save();

        try {
            const res = await fetch(`/chat/${m.logId}/rating`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ rating: next, device_id: this.deviceId }),
            });
            if (!res.ok) throw new Error('gagal');
        } catch {
            m.rating = prev;
            this.save();
        }
    },

    reset() {
        this.messages = [];
        this.error = null;
        this.confirmReset = false;
        this.save();
        this.$nextTick(() => this.$refs.input?.focus());
    },

    toggleDark() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try {
            localStorage.setItem('theme', this.dark ? 'dark' : 'light');
        } catch {
            /* abaikan */
        }
    },
});
