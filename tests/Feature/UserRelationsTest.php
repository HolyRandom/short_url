<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Click;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRelationsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Связь User::clicks() hasManyThrough (используется для итогов на дашборде)
     * должна учитывать только клики по ссылкам, которыми владеет пользователь.
     */
    public function test_user_clicks_relation_is_scoped_to_owned_links(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = ShortLink::factory()->for($user)->create();
        Click::factory()->count(3)->for($mine, 'shortLink')->create();

        $theirs = ShortLink::factory()->for($other)->create();
        Click::factory()->count(5)->for($theirs, 'shortLink')->create();

        $this->assertSame(1, $user->shortLinks()->count());
        $this->assertSame(3, $user->clicks()->count());
    }
}
