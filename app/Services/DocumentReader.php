<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

/**
 * Mengambil teks dari file modul (txt, md, docx, pdf).
 */
class DocumentReader
{
    public function read(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $text = match ($ext) {
            'txt', 'md' => $this->plain($path),
            'docx' => $this->docx($path),
            'pdf' => $this->pdf($path),
            default => throw new RuntimeException('Format file belum didukung. Gunakan txt, md, docx, atau pdf.'),
        };

        return $this->clean($text);
    }

    /** Buang BOM dan karakter kontrol tak terlihat (sisa ekstraksi PDF), tanpa menyentuh tab/baris baru. */
    private function clean(string $text): string
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? $text;
    }

    private function plain(string $path): string
    {
        $text = (string) file_get_contents($path);

        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        return $text;
    }

    private function docx(string $path): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif, jadi file docx belum bisa dibaca.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File docx tidak bisa dibuka.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            throw new RuntimeException('Isi file docx tidak ditemukan.');
        }

        $xml = preg_replace('/<\/w:p>/', "\n\n", $xml) ?? $xml;
        $xml = preg_replace('/<w:(tab|br)[^>]*\/>/', ' ', $xml) ?? $xml;

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function pdf(string $path): string
    {
        if (! class_exists(\Smalot\PdfParser\Parser::class)) {
            throw new RuntimeException('Untuk membaca PDF, jalankan dulu: composer require smalot/pdfparser');
        }

        return (new \Smalot\PdfParser\Parser)->parseFile($path)->getText();
    }
}
