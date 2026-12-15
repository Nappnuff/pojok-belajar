<?php

namespace App\Contracts;

/**
 * Kontrak untuk model bahasa (LLM) yang dipakai aplikasi.
 * Implementasi: OllamaChat (lokal).
 */
interface ChatModel
{
    /**
     * Jawaban chat biasa.
     *
     * @param  array<int, array{role: string, content: string}>  $history
     * @param  string  $context  tambahan instruksi/materi (hasil RAG) untuk prompt sistem
     */
    public function ask(string $message, array $history = [], string $context = ''): string;

    /**
     * Minta model membalas JSON, lalu kembalikan sebagai array.
     */
    public function json(string $system, string $prompt, int $maxTokens = 8000): array;
}
