<?php
namespace Tests\Feature;

use App\Models\Slide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function slide(array $o = []): Slide
    {
        return Slide::create($o + ['title' => 'S', 'image' => 'slides/x.webp']);
    }

    public function test_only_live_slides_are_returned(): void
    {
        $this->slide(['title' => 'A']);
        $this->slide(['title' => 'Mati', 'is_active' => false]);
        $this->slide(['title' => 'Besok', 'start_date' => now()->addDay()->toDateString()]);
        $this->slide(['title' => 'Kemarin', 'end_date' => now()->subDay()->toDateString()]);

        $this->getJson('/api/v1/slides')->assertOk()->assertJsonCount(1, 'slides')->assertJsonPath('slides.0.title', 'A')->assertJsonPath('version', 1);
        $this->getJson('/api/slides')->assertOk()->assertJsonCount(1, 'slides'); // rute lama tetap hidup
    }

    public function test_day_and_time_window(): void
    {
        $other = ((now()->dayOfWeek + 1) % 7);
        $this->slide(['title' => 'HariLain', 'days' => (string) $other]);
        $this->slide(['title' => 'HariIni', 'days' => (string) now()->dayOfWeek]);
        $this->getJson('/api/v1/slides')->assertJsonCount(1, 'slides')->assertJsonPath('slides.0.title', 'HariIni');
    }

    public function test_etag_returns_304_and_cache_is_invalidated_on_change(): void
    {
        $this->slide();
        $first = $this->getJson('/api/v1/slides');
        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);
        $this->getJson('/api/v1/slides', ['If-None-Match' => $etag])->assertStatus(304);

        $this->slide(['title' => 'Baru']);                       // perubahan harus membatalkan cache
        $this->getJson('/api/v1/slides')->assertJsonCount(2, 'slides');
    }

    public function test_view_counts_views_and_unique_devices(): void
    {
        $s = $this->slide();
        $dev = str_repeat('a1', 16);
        $this->postJson("/api/v1/slides/{$s->id}/view", ['d' => $dev])->assertNoContent();
        $this->postJson("/api/v1/slides/{$s->id}/view", ['d' => $dev])->assertNoContent();

        $this->assertSame(2, (int) DB::table('slide_views')->where('slide_id', $s->id)->value('views'));
        $this->assertSame(1, DB::table('slide_devices')->where('slide_id', $s->id)->count());
        $this->assertSame(2, (int) DB::table('view_hours')->sum('views'));
    }

    public function test_view_is_ignored_for_slide_that_is_not_live(): void
    {
        $s = $this->slide(['is_active' => false]);
        $this->postJson("/api/v1/slides/{$s->id}/view", ['d' => str_repeat('b', 32)])->assertNoContent();
        $this->assertSame(0, DB::table('slide_views')->count());
    }

    public function test_archived_slide_is_hidden_but_keeps_stats(): void
    {
        $s = $this->slide();
        $this->postJson("/api/v1/slides/{$s->id}/view", ['d' => str_repeat('c', 32)]);
        $s->delete();
        $this->getJson('/api/v1/slides')->assertJsonCount(0, 'slides');
        $this->assertSame(1, DB::table('slide_views')->count());
    }
}
