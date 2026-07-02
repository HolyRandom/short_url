<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ShortLinkVisited;
use App\Models\Click;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_visiting_a_short_link_redirects_to_the_original_url(): void
    {
        ShortLink::factory()->create([
            'code' => 'abc123',
            'original_url' => 'https://example.com/some/page',
        ]);

        $this->get('/abc123')->assertRedirect('https://example.com/some/page');
    }

    public function test_visiting_a_short_link_records_a_click_with_ip_timestamp_and_agent(): void
    {
        $link = ShortLink::factory()->create(['code' => 'abc123']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->get('/abc123', ['User-Agent' => 'PHPUnit-Agent']);

        $this->assertDatabaseCount('clicks', 1);

        $click = Click::first();
        $this->assertSame($link->id, $click->short_link_id);
        $this->assertSame('203.0.113.7', $click->ip_address);
        $this->assertSame('PHPUnit-Agent', $click->user_agent);
        $this->assertNotNull($click->created_at);
    }

    public function test_each_visit_increments_the_click_count(): void
    {
        $link = ShortLink::factory()->create(['code' => 'abc123']);

        $this->get('/abc123');
        $this->get('/abc123');
        $this->get('/abc123');

        $this->assertSame(3, $link->clicks()->count());
    }

    public function test_an_unknown_code_returns_404(): void
    {
        $this->get('/zzzzzz')->assertNotFound();

        $this->assertDatabaseCount('clicks', 0);
    }

    /**
     * Маршрут редиректа должен совпадать РОВНО с config('shortener.code_length')
     * символами base62, чтобы он никогда не перекрывал панель Filament или другие
     * маршруты приложения. Путь неверной длины не должен считаться кодом.
     */
    public function test_the_route_does_not_match_wrong_length_paths(): void
    {
        Event::fake([ShortLinkVisited::class]);

        // Слишком короткий и слишком длинный (code_length по умолчанию равен 6).
        $this->get('/abcde')->assertNotFound();   // 5 символов
        $this->get('/abcdefg')->assertNotFound(); // 7 символов

        // До контроллера редиректа так и не дошли, поэтому событие визита не отправлялось.
        Event::assertNotDispatched(ShortLinkVisited::class);
    }

    public function test_the_redirect_route_does_not_shadow_the_dashboard_panel(): void
    {
        Event::fake([ShortLinkVisited::class]);

        // /dashboard — это маршрут Filament; гости перенаправляются на страницу входа, и он
        // НЕ должен перехватываться универсальным контроллером редиректа.
        $this->get('/dashboard')->assertRedirect(route('filament.admin.auth.login'));

        Event::assertNotDispatched(ShortLinkVisited::class);
    }
}
