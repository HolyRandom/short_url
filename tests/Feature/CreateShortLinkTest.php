<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\ShortLinks\CreateShortLink;
use App\Exceptions\InvalidDestinationUrlException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateShortLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_link_owned_by_the_user_with_a_generated_code(): void
    {
        $user = User::factory()->create();

        $link = app(CreateShortLink::class)->handle($user, 'https://example.com/page');

        $this->assertDatabaseHas('short_links', [
            'id' => $link->id,
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
        ]);
        $this->assertSame(config('shortener.code_length'), strlen($link->code));
        $this->assertTrue($user->is($link->user));
    }

    public function test_it_generates_a_distinct_code_for_each_link(): void
    {
        $user = User::factory()->create();
        $action = app(CreateShortLink::class);

        $first = $action->handle($user, 'https://a.example.com');
        $second = $action->handle($user, 'https://b.example.com');

        $this->assertNotSame($first->code, $second->code);
    }

    /**
     * Доменное действие - а не только форма Filament - должно отклонять опасные
     * схемы, чтобы гарантия соблюдалась для каждого вызывающего (seeder, API и т.д.).
     */
    public function test_it_rejects_a_dangerous_scheme_at_the_domain_boundary(): void
    {
        $user = User::factory()->create();

        $this->expectException(InvalidDestinationUrlException::class);

        app(CreateShortLink::class)->handle($user, 'javascript:alert(document.cookie)');
    }

    public function test_it_rejects_a_malformed_url_at_the_domain_boundary(): void
    {
        $user = User::factory()->create();

        $this->expectException(InvalidDestinationUrlException::class);

        app(CreateShortLink::class)->handle($user, 'not-a-real-url');
    }
}
