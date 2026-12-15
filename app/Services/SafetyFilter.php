<?php

namespace App\Services;

/**
 * Filter keamanan sederhana (lapisan keamanan untuk pertanyaan siswa (model lokal tidak punya filter bawaan)).
 * Ini baseline: daftar kata bisa diperluas sesuai kebijakan sekolah.
 */
class SafetyFilter
{
    /** Pesan dukungan bila siswa menulis tentang menyakiti diri. */
    public function selfHarmMessage(string $text): ?string
    {
        if (preg_match('/\b(bunuh diri|mengakhiri hidup|ingin mati|menyakiti diri|self[- ]?harm)\b/iu', $text)) {
            return 'Aku peduli dengan kamu. Kalau kamu sedang merasa sangat sedih atau tertekan, '
                .'ceritakan ke orang yang kamu percaya: guru, orang tua, atau konselor sekolah. '
                .'Kalau situasinya darurat, hubungi layanan darurat setempat (112). '
                .'Kalau pertanyaanmu untuk tugas pelajaran, tulis ulang topiknya dengan lebih spesifik ya.';
        }

        return null;
    }

    /** Pesan penolakan untuk topik yang tidak pantas untuk siswa. */
    public function blockedMessage(string $text): ?string
    {
        $patterns = [
            '/\b(porno|pornografi|bokep)\b/iu',
            '/\bcara\s+(membuat|merakit)\s+(bom|senjata|narkoba|racun)\b/iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return 'Pertanyaan itu tidak bisa aku bantu. Yuk tanyakan hal lain seputar pelajaran!';
            }
        }

        return null;
    }

    /** Samarkan data pribadi sebelum disimpan sebagai catatan. */
    public function mask(string $text): string
    {
        $text = preg_replace('/(?<!\d)\d{16}(?!\d)/', '[nomor]', $text) ?? $text;
        $text = preg_replace('/(?<!\d)(?:\+62|62|0)8\d{7,12}(?!\d)/', '[telepon]', $text) ?? $text;
        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $text) ?? $text;

        return $text;
    }
}
