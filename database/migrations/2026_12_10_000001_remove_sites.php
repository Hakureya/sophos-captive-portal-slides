<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fitur Lokasi dihapus: bersihkan kolom/tabel bila sebelumnya sudah dibuat. Aman dijalankan di instalasi baru. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('slides', 'site_id')) {
            Schema::table('slides', fn (Blueprint $t) => $t->dropIndex(['site_id']));
            Schema::table('slides', fn (Blueprint $t) => $t->dropColumn('site_id'));
        }
        Schema::dropIfExists('sites');
    }

    public function down(): void
    {
        // tidak dikembalikan: fitur Lokasi sudah dihapus
    }
};
