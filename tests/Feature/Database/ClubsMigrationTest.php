<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Club;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ClubsMigrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seiten und Mails setzen den Datensatz voraus, auch auf einer Instanz, die schon vor den
     * Stammdaten lief. Bis ein Admin ihn umbenennt, trägt er den Namen der Instanz.
     */
    #[Test]
    public function theMigrationCreatesOneClubNamedAfterTheInstance(): void
    {
        $migration = require database_path('migrations/2026_12_06_000000_create_clubs_table.php');
        $this->assertInstanceOf(Migration::class, $migration);
        $this->assertTrue(method_exists($migration, 'up'));
        $this->assertTrue(method_exists($migration, 'down'));

        $migration->down();
        config(['app.name' => 'TSV Beispielstadt']);
        $migration->up();

        $club = Club::query()->sole();
        $this->assertSame('TSV Beispielstadt', $club->name);
        $this->assertNull($club->street);
        $this->assertNull($club->postal_code);
        $this->assertNull($club->city);
    }
}
