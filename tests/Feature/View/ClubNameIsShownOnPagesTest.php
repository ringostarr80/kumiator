<?php

declare(strict_types=1);

namespace Tests\Feature\View;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ClubNameIsShownOnPagesTest extends TestCase
{
    use RefreshDatabase;

    private const string CLUB_NAME = 'TSV Beispielstadt';
    private const string TITLE = '<title>' . self::CLUB_NAME . '</title>';

    #[Test]
    public function guestLayoutShowsTheClubNameAsTitle(): void
    {
        $this->get(route('login'))->assertSee(self::TITLE, escape: false);
    }

    #[Test]
    public function appLayoutShowsTheClubNameAsTitle(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertSee(self::TITLE, escape: false);
    }

    /**
     * Titel, Kopfzeile und Begrüßung, in dieser Reihenfolge.
     */
    #[Test]
    #[DataProvider('welcomeTitleProvider')]
    public function welcomePageShowsTheClubName(string $locale, string $welcomeTitle): void
    {
        $this->withSession(['locale' => $locale])
            ->get('/')
            ->assertSeeInOrder([self::TITLE, self::CLUB_NAME, $welcomeTitle], escape: false);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function welcomeTitleProvider(): iterable
    {
        yield 'de' => ['de', 'Willkommen bei ' . self::CLUB_NAME];
        yield 'en' => ['en', 'Welcome to ' . self::CLUB_NAME];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Club::query()->sole()->updateOrFail(['name' => self::CLUB_NAME]);
    }
}
