# Pojok Belajar + Ollama (AI lokal)

Chat tutor, pembuat soal, dan RAG materi guru sekarang bisa berjalan 100% di komputer sendiri lewat
[Ollama](https://ollama.com), tanpa API key dan tanpa batas kuota.

## 1. Install Ollama (Windows)
1. Jalankan `OllamaSetup.exe`. Tunggu sampai ikon Ollama muncul di system tray.
2. **Tutup lalu buka ulang** Terminal Laragon supaya perintah `ollama` terbaca.
3. Cek: `ollama --version`

## 2. Siapkan project (cukup sekali)
Dari Terminal Laragon, di folder project:

```
setup-ollama.bat
```

Skrip ini mengunduh model, menjalankan migrasi, lalu mengecek semuanya. Atau manual:

```
ollama pull qwen2.5:7b
ollama pull bge-m3
php artisan config:clear
php artisan ollama:check
php artisan rag:reindex
php artisan serve
```

## 3. Wajib: indeks ulang materi
Embedding dari model yang berbeda **tidak kompatibel**. Setiap kali ganti `OLLAMA_EMBEDDING_MODEL` (dan setelah pindah dari Gemini),
jalankan `php artisan rag:reindex` supaya semua materi guru diindeks ulang. Tanpa ini, pencarian materi
tidak menemukan apa pun.

## 4. Pilih model sesuai RAM
Ubah `OLLAMA_MODEL` di `.env` (lalu `ollama pull <nama>` dan `php artisan config:clear`).

| RAM komputer | Model chat | Catatan |
|---|---|---|
| 8 GB | `gemma3:4b` atau `qwen2.5:3b` | ringan, cukup untuk tanya-jawab |
| 16 GB | `qwen2.5:7b` (bawaan) atau `llama3.1:8b` | seimbang |
| 16 GB + GPU | `qwen2.5:14b` | jawaban lebih rapi |

Tanpa GPU, jawaban muncul lebih lambat (puluhan detik untuk model 7B). Itu wajar; `OLLAMA_TIMEOUT=300` sudah disiapkan.

Embedding bawaan `bge-m3` (multibahasa, bagus untuk bahasa Indonesia, ±1,2 GB).
Alternatif lebih ringan: `nomic-embed-text` (aktifkan dua baris `OLLAMA_EMBED_*_PREFIX` di `.env.example`).

## 5. Menyetel RAG
Skor kemiripan tiap model embedding berbeda. Uji dengan pertanyaan nyata:

```
php artisan rag:test "apa itu fotosintesis?"
```

Perintah ini menampilkan potongan materi yang ditemukan beserta skornya. Naikkan `RAG_MIN_SCORE` jika
materi tidak nyambung ikut terpakai; turunkan jika materi yang jelas relevan malah dibuang.

## Troubleshooting
| Gejala | Solusi |
|---|---|
| "Ollama belum berjalan" | Buka aplikasi Ollama, atau jalankan `ollama serve` |
| "Model Ollama belum diunduh" | `ollama pull <nama model di .env>` |
| Jawaban tidak memakai materi guru | Pastikan modul **disetujui**, jalankan `rag:reindex`, cek skor dengan `rag:test` |
| Perubahan `.env` tidak terbaca | `php artisan config:clear` |
| Komputer lemot/RAM penuh | Pakai model lebih kecil, atau turunkan `OLLAMA_NUM_CTX` ke 4096 |
| Jawaban sesekali bukan bahasa Indonesia | Model kecil kadang melantur; coba `qwen2.5:7b` atau `gemma3` |
| Diagnosa umum | `php artisan ollama:check` |

Catatan keamanan: model lokal tidak punya filter keamanan bawaan seperti layanan cloud. Aplikasi tetap memakai `SafetyFilter`
untuk pertanyaan siswa dan instruksi sistem yang menolak topik tidak pantas, tetapi model kecil bisa kurang ketat.
Guru sebaiknya rutin meninjau log di dashboard.
