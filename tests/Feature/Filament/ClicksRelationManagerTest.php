<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\ShortLinkResource\Pages\ViewShortLink;
use App\Filament\Resources\ShortLinkResource\RelationManagers\ClicksRelationManager;
use App\Models\Click;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClicksRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_the_clicks_for_the_link(): void
    {
        $user = User::factory()->create();
        $link = ShortLink::factory()->for($user)->create();
        $clicks = Click::factory()->count(3)->for($link, 'shortLink')->create();

        $this->actingAs($user);

        Livewire::test(ClicksRelationManager::class, [
            'ownerRecord' => $link,
            'pageClass' => ViewShortLink::class,
        ])->assertCanSeeTableRecords($clicks);
    }

    public function test_it_does_not_list_clicks_belonging_to_another_link(): void
    {
        $user = User::factory()->create();
        $link = ShortLink::factory()->for($user)->create();
        $otherLink = ShortLink::factory()->for($user)->create();
        $foreignClicks = Click::factory()->count(2)->for($otherLink, 'shortLink')->create();

        $this->actingAs($user);

        Livewire::test(ClicksRelationManager::class, [
            'ownerRecord' => $link,
            'pageClass' => ViewShortLink::class,
        ])->assertCanNotSeeTableRecords($foreignClicks);
    }

    public function test_the_clicks_table_is_read_only(): void
    {
        $this->assertTrue((new ClicksRelationManager)->isReadOnly());
    }
}
