<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LocaleControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function localeCanBeSwitchedToEnglish(): void
    {
        $response = $this->get(route('locale.switch', ['locale' => 'en']));

        $response->assertRedirect();
        $this->assertEquals('en', session('locale'));
    }

    #[Test]
    public function localeCanBeSwitchedToGerman(): void
    {
        $response = $this->get(route('locale.switch', ['locale' => 'de']));

        $response->assertRedirect();
        $this->assertEquals('de', session('locale'));
    }

    #[Test]
    public function unsupportedLocaleIsIgnored(): void
    {
        session(['locale' => 'de']);

        $response = $this->get(route('locale.switch', ['locale' => 'fr']));

        $response->assertRedirect();
        $this->assertEquals('de', session('locale'));
    }
}
