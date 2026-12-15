<?php

namespace App\Services;

/**
 * Memecah materi yang sangat panjang menjadi beberapa bagian di batas paragraf,
 * supaya tiap bagian muat di batas ModuleIndexer. Penanda "DOKUMEN n: ..."
 * (jika ada) dipakai sebagai label bagian.
 */
class ModuleSplitter
{
    /** Ukuran maksimum satu bagian (karakter); di bawah batas indeks 200.000 & 300 potongan. */
    public const PART_CHARS = 150000;

    /** @return array<int, array{label: string, text: string}> */
    public function split(string $text): array
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));

        if ($text === '') {
            return [];
        }

        if (mb_strlen($text) <= self::PART_CHARS) {
            return [['label' => '', 'text' => $text]];
        }

        $parts = [];

        foreach ($this->sections($text) as $section) {
            foreach ($this->bySize($section['text']) as $i => $chunk) {
                $parts[] = [
                    'label' => $section['label'] !== '' ? $section['label'] : 'Bagian',
                    'text' => $chunk,
                    'sub' => $i + 1,
                ];
            }
        }

        // Beri nomor bagian bila satu dokumen terpecah lebih dari satu.
        $count = [];
        foreach ($parts as $p) {
            $count[$p['label']] = ($count[$p['label']] ?? 0) + 1;
        }

        return array_map(function ($p) use ($count) {
            $label = $count[$p['label']] > 1 ? $p['label'].' · bag. '.$p['sub'] : $p['label'];

            return ['label' => $label, 'text' => $p['text']];
        }, $parts);
    }

    /** @return array<int, array{label: string, text: string}> */
    private function sections(string $text): array
    {
        $pattern = '/^(DOKUMEN\s+\d+\s*:[^\n]*)$/mu';

        if (! preg_match_all($pattern, $text, $m, PREG_OFFSET_CAPTURE)) {
            return [['label' => '', 'text' => $text]];
        }

        $sections = [];
        $offsets = array_map(fn ($x) => $x[1], $m[1]);

        foreach ($offsets as $k => $start) {
            $end = $offsets[$k + 1] ?? strlen($text);
            $chunk = trim(substr($text, $start, $end - $start));
            $label = trim(preg_replace('/\s*\(.*$/u', '', $m[1][$k][0]) ?? $m[1][$k][0]);

            if ($chunk !== '') {
                $sections[] = ['label' => mb_substr($label, 0, 60), 'text' => $chunk];
            }
        }

        return $sections ?: [['label' => '', 'text' => $text]];
    }

    /** @return array<int, string> */
    private function bySize(string $text): array
    {
        $out = [];
        $current = '';

        foreach (preg_split("/\n{2,}/", $text) ?: [] as $paragraph) {
            foreach (mb_strlen($paragraph) > self::PART_CHARS
                ? mb_str_split($paragraph, self::PART_CHARS)
                : [$paragraph] as $piece) {
                if ($current !== '' && mb_strlen($current) + mb_strlen($piece) + 2 > self::PART_CHARS) {
                    $out[] = $current;
                    $current = '';
                }
                $current = $current === '' ? $piece : $current."\n\n".$piece;
            }
        }

        if (trim($current) !== '') {
            $out[] = $current;
        }

        return $out;
    }
}
