<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('slides', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('image');
            $t->unsignedInteger('sort_order')->default(0);
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->unsignedSmallInteger('duration')->nullable(); // detik, null = ikut default
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });

        Schema::create('slide_views', function (Blueprint $t) {
            $t->id();
            $t->foreignId('slide_id')->constrained()->cascadeOnDelete();
            $t->date('view_date');
            $t->unsignedInteger('views')->default(0);
            $t->unique(['slide_id', 'view_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slide_views');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('slides');
    }
};
