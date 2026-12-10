<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fitur teks alternatif dihapus: bersihkan kolom bila sebelumnya sudah dibuat. Aman dijalankan di instalasi baru. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('slides', 'alt')) {
            Schema::table('slides', fn (Blueprint $t) => $t->dropColumn('alt'));
        }
    }

    public function down(): void
    {
        // tidak dikembalikan: fitur teks alternatif sudah dihapus
    }
};
