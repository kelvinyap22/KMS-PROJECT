<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pertanyaan_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pertanyaan_id');
            $table->unsignedBigInteger('mahasiswa_id');

            // Satu mahasiswa hanya dihitung satu kali
            // untuk setiap pertanyaan.
            $table->unique(
                ['pertanyaan_id', 'mahasiswa_id'],
                'unique_mahasiswa_pertanyaan'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pertanyaan_views');
    }
};
