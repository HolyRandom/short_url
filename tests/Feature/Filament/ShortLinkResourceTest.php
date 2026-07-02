<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\ShortLinkResource\Pages\CreateShortLink;
use App\Filament\Resources\ShortLinkResource\Pages\ListShortLinks;
use App\Filament\Widgets\LinkStatsOverview;
use App\Models\Click;
use App\Models\ShortLink;
use App\Models\User;
use Filament\Tables\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Throwable;

class ShortLinkResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/dashboard/short-links')
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_a_user_can_create_a_short_link_through_the_panel(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateShortLink::class)
            ->fillForm(['original_url' => 'https://example.com/page'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('short_links', [
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
        ]);
    }

    public function test_the_create_form_rejects_an_invalid_url(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateShortLink::class)
            ->fillForm(['original_url' => 'not-a-valid-url'])
            ->call('create')
            ->assertHasFormErrors(['original_url']);

        $this->assertDatabaseCount('short_links', 0);
    }

    public function test_the_list_only_shows_the_current_users_links(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = ShortLink::factory()->for($user)->create();
        $theirs = ShortLink::factory()->for($other)->create();

        $this->actingAs($user);

        Livewire::test(ListShortLinks::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs]);
    }

    public function test_the_list_shows_the_click_count_per_link(): void
    {
        $user = User::factory()->create();
        $link = ShortLink::factory()->for($user)->create();
        $link->clicks()->createMany([
            ['ip_address' => '10.0.0.1', 'user_agent' => 'a'],
            ['ip_address' => '10.0.0.2', 'user_agent' => 'b'],
        ]);

        $this->actingAs($user);

        Livewire::test(ListShortLinks::class)
            ->assertCanSeeTableRecords([$link])
            ->assertTableColumnStateSet('clicks_count', 2, $link->loadCount('clicks'));
    }

    public function test_a_user_can_delete_their_own_link(): void
    {
        $user = User::factory()->create();
        $link = ShortLink::factory()->for($user)->create();

        $this->actingAs($user);

        Livewire::test(ListShortLinks::class)
            ->callTableAction(DeleteAction::class, $link);

        $this->assertModelMissing($link);
    }

    public function test_a_user_cannot_view_another_users_link(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $theirs = ShortLink::factory()->for($other)->create();

        $this->actingAs($user)
            ->get("/dashboard/short-links/{$theirs->getKey()}")
            ->assertNotFound();
    }

    public function test_a_user_cannot_delete_another_users_link(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $theirs = ShortLink::factory()->for($other)->create();

        $this->actingAs($user);

        try {
            // Запрос, ограниченный владельцем, отказывается разрешать чужую запись, поэтому
            // разрушительное действие никогда не сможет её затронуть.
            Livewire::test(ListShortLinks::class)
                ->callTableAction(DeleteAction::class, $theirs);
        } catch (Throwable) {
            // Ошибка разрешения записи — приемлемый (и безопасный) исход.
        }

        $this->assertModelExists($theirs);
    }

    public function test_the_create_form_rejects_a_dangerous_scheme(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateShortLink::class)
            ->fillForm(['original_url' => 'javascript:alert(document.cookie)'])
            ->call('create')
            ->assertHasFormErrors(['original_url']);

        $this->assertDatabaseCount('short_links', 0);
    }

    public function test_link_creation_is_rate_limited_per_user(): void
    {
        config()->set('shortener.create_rate_limit', 1);

        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateShortLink::class)
            ->fillForm(['original_url' => 'https://a.example.com'])
            ->call('create')
            ->assertHasNoFormErrors();

        // Повторное создание в течение той же минуты блокируется ограничителем частоты.
        Livewire::test(CreateShortLink::class)
            ->fillForm(['original_url' => 'https://b.example.com'])
            ->call('create');

        $this->assertSame(1, $user->shortLinks()->count());
    }

    public function test_the_stats_widget_shows_only_the_current_users_totals(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        // Текущий пользователь: 3 ссылки, всего 7 переходов.
        $myLinks = ShortLink::factory()->count(3)->for($user)->create();
        Click::factory()->count(7)->for($myLinks->first(), 'shortLink')->create();

        // Другой пользователь: 5 ссылок, всего 4 перехода.
        $theirLinks = ShortLink::factory()->count(5)->for($other)->create();
        Click::factory()->count(4)->for($theirLinks->first(), 'shortLink')->create();

        $this->actingAs($user);

        Livewire::test(LinkStatsOverview::class)
            ->assertSeeText('Ваши ссылки')
            ->assertSeeText('Всего переходов')
            ->assertSeeText('3')  // количество ссылок этого пользователя
            ->assertSeeText('7')  // количество переходов этого пользователя
            ->assertDontSeeText('8')   // было бы общее количество ссылок (3 + 5)
            ->assertDontSeeText('11'); // было бы общее количество переходов (7 + 4)
    }
}
