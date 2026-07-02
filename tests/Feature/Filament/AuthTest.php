<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use Filament\Pages\Auth\Login;
use Filament\Pages\Auth\Register;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_and_register_pages_are_reachable(): void
    {
        $this->get('/dashboard/login')->assertOk();
        $this->get('/dashboard/register')->assertOk();
    }

    public function test_a_visitor_can_register_and_is_logged_in(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Новый Пользователь',
                'email' => 'new@example.com',
                'password' => 'password123',
                'passwordConfirmation' => 'password123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'name' => 'Новый Пользователь',
        ]);
        $this->assertAuthenticated();
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'name' => 'Test',
                'email' => 'mismatch@example.com',
                'password' => 'password123',
                'passwordConfirmation' => 'different456',
            ])
            ->call('register')
            ->assertHasFormErrors(['password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_login_page_uses_the_expected_component(): void
    {
        // Убеждаемся, что процесс входа панели подключён к странице Login из Filament.
        $this->assertTrue(class_exists(Login::class));
        $this->get('/dashboard')->assertRedirect(route('filament.admin.auth.login'));
    }
}
