<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\UnableToGenerateShortCodeException;
use App\Models\ShortLink;
use App\Services\ShortCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_a_code_of_the_configured_length_and_alphabet(): void
    {
        $generator = new ShortCodeGenerator('abc', 6, 5);

        $code = $generator->generate();

        $this->assertSame(6, strlen($code));
        $this->assertMatchesRegularExpression('/^[abc]{6}$/', $code);
    }

    public function test_it_skips_codes_that_already_exist(): void
    {
        // Алфавит "ab" длины 1 => возможны только "a" и "b". Поскольку "a"
        // уже занят, генератор обязан вернуть "b".
        ShortLink::factory()->create(['code' => 'a']);

        $generator = new ShortCodeGenerator('ab', 1, 25);

        $this->assertSame('b', $generator->generate());
    }

    public function test_it_throws_when_the_code_space_is_exhausted(): void
    {
        // Алфавит "a" длины 1 => единственный возможный код — "a", и он
        // уже занят, поэтому генерация никогда не может завершиться успешно.
        ShortLink::factory()->create(['code' => 'a']);

        $generator = new ShortCodeGenerator('a', 1, 3);

        $this->expectException(UnableToGenerateShortCodeException::class);

        $generator->generate();
    }

    public function test_the_container_builds_the_generator_from_config(): void
    {
        config()->set('shortener.code_length', 8);

        // Пересоздаём привязку, чтобы синглтон подхватил переопределённое значение конфига.
        $this->app->forgetInstance(ShortCodeGenerator::class);

        $code = app(ShortCodeGenerator::class)->generate();

        $this->assertSame(8, strlen($code));
    }
}
