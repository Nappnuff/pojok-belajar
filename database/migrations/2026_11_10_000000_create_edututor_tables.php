<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modul/materi yang diunggah guru
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subject')->nullable();
            $table->string('source_name')->nullable();
            $table->longText('body');                       // teks asli, untuk indeks ulang
            $table->boolean('approved')->default(false);    // hanya materi disetujui yang dipakai AI
            $table->unsignedInteger('chunks_count')->default(0);
            $table->timestamps();
        });

        // Potongan materi + embedding (basis data vektor sederhana)
        Schema::create('chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('content');
            $table->longText('embedding');                  // JSON array float (ternormalisasi)
            $table->timestamps();
        });

        // Catatan tanya-jawab (tanpa nama siswa; hanya kode perangkat acak)
        Schema::create('chat_logs', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 64)->nullable()->index();
            $table->text('question');
            $table->longText('answer');
            $table->json('sources')->nullable();
            $table->boolean('grounded')->default(false);
            $table->float('top_score')->nullable();
            $table->tinyInteger('rating')->nullable();      // 1 = membantu, -1 = kurang membantu
            $table->string('teacher_review', 30)->nullable(); // benar | perlu_diperbaiki
            $table->timestamps();
        });

        // Hasil latihan soal
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 64)->nullable()->index();
            $table->string('topic');
            $table->string('level', 20)->nullable();
            $table->unsignedTinyInteger('score');
            $table->unsignedTinyInteger('total');
            $table->unsignedTinyInteger('pct');
            $table->json('weak')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('chat_logs');
        Schema::dropIfExists('chunks');
        Schema::dropIfExists('modules');
    }
};
