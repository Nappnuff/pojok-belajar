<?php

namespace App\Services;

/**
 * Memotong materi menjadi bagian-bagian kecil untuk di-embedding.
 */
class TextChunker
{
    /** @return array<int, string> */
    public function split(string $text, int $max = 900): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);

        $chunks = [];
        $current = '';

        foreach (preg_split("/\n{2,}/", $text) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            foreach ($this->breakLong($paragraph, $max) as $piece) {
                if ($current !== '' && mb_strlen($current) + mb_strlen($piece) + 2 > $max) {
                    $chunks[] = $current;
                    $current = '';
                }
                $current = $current === '' ? $piece : $current."\n\n".$piece;
            }
        }

        if (trim($current) !== '') {
            $chunks[] = $current;
        }

        return array_values(array_filter(array_map('trim', $chunks), fn ($c) => mb_strlen($c) >= 20));
    }

    /** @return array<int, string> */
    private function breakLong(string $paragraph, int $max): array
    {
        if (mb_strlen($paragraph) <= $max) {
            return [$paragraph];
        }

        $pieces = [];
        $current = '';

        foreach (preg_split('/(?<=[.!?])\s+/u', $paragraph) ?: [] as $sentence) {
            if (mb_strlen($sentence) > $max) {
                if ($current !== '') {
                    $pieces[] = $current;
                    $current = '';
                }
                foreach (mb_str_split($sentence, $max) as $part) {
                    $pieces[] = $part;
                }

                continue;
            }

            if ($current !== '' && mb_strlen($current) + mb_strlen($sentence) + 1 > $max) {
                $pieces[] = $current;
                $current = '';
            }
            $current = $current === '' ? $sentence : $current.' '.$sentence;
        }

        if ($current !== '') {
            $pieces[] = $current;
        }

        return $pieces;
    }
}
