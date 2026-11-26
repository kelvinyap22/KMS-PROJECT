<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaan_views', function (Blueprint $table) {
            $table->string('periode_bulan', 7)->default(now()->format('Y-m'))->after('mahasiswa_id');
        });

        // Isi data lama (jika ada) dengan bulan saat ini
        DB::table('pertanyaan_views')->update([
            'periode_bulan' => now()->format('Y-m')
        ]);

        Schema::table('pertanyaan_views', function (Blueprint $table) {
            // Hapus unique constraint lama, ganti dengan yang menyertakan periode_bulan
            $table->dropUnique('unique_mahasiswa_pertanyaan');
            $table->unique(
                ['pertanyaan_id', 'mahasiswa_id', 'periode_bulan'],
                'unique_mahasiswa_pertanyaan_bulan'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pertanyaan_views', function (Blueprint $table) {
            $table->dropUnique('unique_mahasiswa_pertanyaan_bulan');
            $table->unique(
                ['pertanyaan_id', 'mahasiswa_id'],
                'unique_mahasiswa_pertanyaan'
            );
            $table->dropColumn('periode_bulan');
        });
    }
};