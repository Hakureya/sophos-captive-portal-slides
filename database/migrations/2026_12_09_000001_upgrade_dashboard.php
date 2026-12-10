<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('admin');            // admin | editor | viewer
            $t->boolean('must_change_password')->default(false);
            $t->text('two_factor_secret')->nullable();
            $t->boolean('two_factor_enabled')->default(false);
            $t->text('two_factor_recovery')->nullable();
        });

        Schema::table('slides', function (Blueprint $t) {
            $t->string('thumb')->nullable();
            $t->time('start_time')->nullable();
            $t->time('end_time')->nullable();
            $t->string('days', 20)->nullable();                  // "1,2,3,4,5" (0=Min ... 6=Sab), null = tiap hari
            $t->softDeletes();
        });

        Schema::create('slide_devices', function (Blueprint $t) {   // perangkat unik per slide per hari
            $t->id();
            $t->unsignedBigInteger('slide_id');
            $t->date('view_date');
            $t->string('device', 40);
            $t->unique(['slide_id', 'view_date', 'device']);
            $t->index('view_date');
        });

        Schema::create('view_hours', function (Blueprint $t) {      // tayangan per jam (semua slide)
            $t->id();
            $t->date('view_date');
            $t->unsignedTinyInteger('hour');
            $t->unsignedInteger('views')->default(0);
            $t->unique(['view_date', 'hour']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_name', 100)->nullable();
            $t->string('action', 60);
            $t->string('subject', 190)->nullable();
            $t->text('detail')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('view_hours');
        Schema::dropIfExists('slide_devices');
        Schema::table('slides', fn (Blueprint $t) => $t->dropColumn(['thumb', 'start_time', 'end_time', 'days', 'deleted_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'must_change_password', 'two_factor_secret', 'two_factor_enabled', 'two_factor_recovery']));
    }
};
