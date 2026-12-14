<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fitur 2FA dihapus: bersihkan kolom bila sebelumnya sudah dibuat. Aman dijalankan di instalasi baru. */
return new class extends Migration {
    public function up(): void
    {
        foreach (['two_factor_secret', 'two_factor_enabled', 'two_factor_recovery'] as $col) {
            if (Schema::hasColumn('users', $col)) {
                Schema::table('users', fn (Blueprint $t) => $t->dropColumn($col));
            }
        }
    }

    public function down(): void
    {
        // tidak dikembalikan: fitur 2FA sudah dihapus
    }
};
