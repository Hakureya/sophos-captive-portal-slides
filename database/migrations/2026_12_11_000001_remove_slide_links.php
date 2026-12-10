<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fitur tautan/klik slide dihapus: bersihkan kolom/tabel bila sebelumnya sudah dibuat. Aman dijalankan di instalasi baru. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('slides', 'link_url')) {
            Schema::table('slides', fn (Blueprint $t) => $t->dropColumn('link_url'));
        }
        Schema::dropIfExists('slide_clicks');
    }

    public function down(): void
    {
        // tidak dikembalikan: fitur tautan/klik sudah dihapus
    }
};
