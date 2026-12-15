<?php

namespace App\Services;

use App\Contracts\ChatModel;
use Illuminate\Support\Str;
use RuntimeException;

class QuizGenerator
{
    private const SYSTEM = 'Kamu adalah pembuat soal latihan untuk siswa SMP/SMA di Indonesia. '
        .'Keluarkan HANYA JSON yang valid, tanpa teks lain.';

    private const LEVELS = [
        'dasar' => 'MUDAH: menguji pemahaman dasar (definisi, contoh sederhana, hitungan satu langkah).',
        'menengah' => 'SEDANG: menguji penerapan konsep (hitungan beberapa langkah, membedakan konsep yang mirip).',
        'lanjut' => 'MENANTANG: menguji analisis (soal cerita, gabungan beberapa konsep, jebakan miskonsepsi).',
    ];

    public function __construct(private ChatModel $ai, private Retriever $retriever) {}

    /**
     * @param  array{topic?: ?string, level?: ?string, history?: array, weak_concepts?: array, previous?: array}  $input
     */
    public function make(array $input): array
    {
        $level = $input['level'] ?? 'menengah';
        $level = array_key_exists($level, self::LEVELS) ? $level : 'menengah';
        $topic = trim((string) ($input['topic'] ?? ''));

        $material = $this->material($input, $topic);

        $data = $this->ai->json(self::SYSTEM, $this->prompt($input, $topic, $level, $material['text']));
        $questions = $this->cleanQuestions($data['questions'] ?? []);

        if (count($questions) < 3) {
            report(new RuntimeException('Soal dari AI tidak lengkap: '.json_encode($data)));
            throw new RuntimeException('Soal belum berhasil dibuat. Coba lagi.');
        }

        // Kalau siswa menulis topik sendiri, pakai persis itu (supaya riwayat konsisten).
        $aiTopic = is_scalar($data['topic'] ?? null) ? trim((string) $data['topic']) : '';

        return [
            'topic' => Str::limit($topic !== '' ? $topic : ($aiTopic !== '' ? $aiTopic : 'Topik belajar'), 80, ''),
            'level' => $level,
            'questions' => $questions,
            'grounded' => $material['text'] !== '',
            'sources' => $material['modules'],
        ];
    }

    /**
     * Ambil materi guru yang relevan dengan topik/percakapan sebagai dasar soal.
     *
     * @return array{text: string, modules: array<int, string>}
     */
    private function material(array $input, string $topic): array
    {
        $query = $topic;

        if ($query === '') {
            $userTexts = [];
            foreach ($input['history'] ?? [] as $m) {
                if ($m['role'] === 'user') {
                    $userTexts[] = $m['content'];
                }
            }
            $query = implode(' ', array_slice($userTexts, -2));
        }

        try {
            $hits = $this->retriever->search(Str::limit($query, 500, ''), 5);
        } catch (\Throwable $e) {
            report($e);

            return ['text' => '', 'modules' => []];
        }

        $min = (float) config('services.rag.min_score');
        $hits = array_values(array_filter($hits, fn ($h) => $h['score'] >= $min));

        if (! $hits) {
            return ['text' => '', 'modules' => []];
        }

        $text = implode("\n\n", array_map(fn ($h) => '(Modul: '.$h['module'].")\n".$h['content'], $hits));
        $modules = array_values(array_unique(array_map(fn ($h) => $h['module'], $hits)));

        return ['text' => $text, 'modules' => $modules];
    }

    private function prompt(array $input, string $topic, string $level, string $material = ''): string
    {
        $parts = [];

        if ($topic !== '') {
            $parts[] = "TOPIK dari siswa: {$topic}\nBuat soal tepat tentang topik ini.";
        } else {
            $lines = [];
            foreach ($input['history'] ?? [] as $m) {
                $who = $m['role'] === 'user' ? 'Siswa' : 'Tutor';
                $lines[] = $who.': '.Str::limit($m['content'], 600);
            }
            $parts[] = "PERCAKAPAN siswa dengan tutor (urut dari lama ke baru):\n".implode("\n", $lines)
                ."\n\nTentukan SATU topik utama yang ditanyakan atau belum dipahami siswa "
                .'(perhatikan pertanyaan yang diulang atau kata seperti "bingung" dan "tidak paham"). '
                .'Buat soal tentang topik itu.';
        }

        if ($material !== '') {
            $parts[] = "MATERI GURU (dasar pembuatan soal):\n".$material
                ."\n\nBuat soal berdasarkan materi di atas supaya sesuai dengan yang diajarkan guru. "
                .'Jika ada bagian topik yang tidak termuat di materi, boleh memakai pengetahuan umum yang akurat.';
        }

        $parts[] = 'TINGKAT KESULITAN: '.self::LEVELS[$level];

        $weak = array_values(array_filter((array) ($input['weak_concepts'] ?? [])));
        if ($weak) {
            $parts[] = 'Siswa sebelumnya SALAH pada konsep: '.implode('; ', $weak).'. '
                .'Minimal 3 dari 5 soal harus menguji konsep-konsep itu dengan soal yang BERBEDA dari sebelumnya.';
        }

        $previous = array_values(array_filter((array) ($input['previous'] ?? [])));
        if ($previous) {
            $parts[] = "JANGAN ulangi soal-soal ini:\n- ".implode("\n- ", array_map(fn ($p) => Str::limit($p, 150), $previous));
        }

        $parts[] = <<<'TXT'
ATURAN:
- Buat tepat 5 soal pilihan ganda dalam bahasa Indonesia yang sederhana.
- Tiap soal punya 4 pilihan, hanya 1 yang benar. Pilihan salah harus masuk akal (miskonsepsi yang umum), bukan asal-asalan.
- Letak jawaban benar bervariasi.
- "explanation": 1-3 kalimat yang menjelaskan mengapa jawaban benar itu benar.
- "concept": nama sub-konsep singkat (2-5 kata) yang diuji soal itu. Soal yang menguji konsep sama harus memakai nama yang sama persis.
- Jangan memberi nomor pada soal dan jangan menyebut "percakapan tadi".

FORMAT JSON:
{
  "topic": "nama topik singkat",
  "questions": [
    {
      "question": "teks soal",
      "options": ["pilihan 1", "pilihan 2", "pilihan 3", "pilihan 4"],
      "answer_index": 0,
      "explanation": "penjelasan singkat",
      "concept": "nama sub-konsep"
    }
  ]
}
TXT;

        return implode("\n\n", $parts);
    }

    private function cleanQuestions(mixed $raw): array
    {
        $str = fn ($v) => is_scalar($v) ? trim((string) $v) : '';
        $out = [];

        foreach ((array) $raw as $q) {
            if (! is_array($q)) {
                continue;
            }

            $text = $str($q['question'] ?? null);
            $options = array_map($str, array_values((array) ($q['options'] ?? [])));
            $answer = $q['answer_index'] ?? null;

            if ($text === '' || count($options) !== 4 || in_array('', $options, true)
                || ! is_numeric($answer) || (int) $answer < 0 || (int) $answer > 3) {
                continue;
            }

            // Acak urutan pilihan supaya jawaban benar tidak selalu di posisi yang sama.
            $pairs = [];
            foreach ($options as $i => $opt) {
                $pairs[] = ['text' => Str::limit($opt, 200, ''), 'ok' => $i === (int) $answer];
            }
            shuffle($pairs);

            $correct = 0;
            foreach ($pairs as $i => $p) {
                if ($p['ok']) {
                    $correct = $i;
                }
            }

            $concept = $str($q['concept'] ?? null);

            $out[] = [
                'question' => Str::limit($text, 500, ''),
                'options' => array_column($pairs, 'text'),
                'answer' => $correct,
                'explanation' => Str::limit($str($q['explanation'] ?? null), 600, ''),
                'concept' => Str::limit($concept !== '' ? $concept : 'Konsep dasar', 60, ''),
            ];

            if (count($out) === 5) {
                break;
            }
        }

        return $out;
    }
}
