<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Models\Club;
use App\Services\PersonalData\Contracts\PersonalDataSourceContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Ein Model, das keine Quelle nennt, fehlte still in der Auskunft (ADR-0010). Wer ein Model anlegt, entscheidet
 * deshalb: Eine Quelle nennt es, oder es steht mit Begründung in der Liste ohne Personenbezug.
 */
final class PersonalDataCoverageTest extends TestCase
{
    /**
     * Models, die keine Daten zu einer natürlichen Person speichern, jeweils mit dem Grund dafür.
     */
    private const array WITHOUT_PERSONAL_DATA = [
        Club::class => 'Name und Anschrift beschreiben den Verein, keine natürliche Person (ErwG 14 DSGVO).',
    ];

    /**
     * @param class-string<Model> $class
     */
    #[Test]
    #[DataProvider('modelsProvider')]
    public function everyModelIsCoveredBySourceOrListedWithoutPersonalData(string $class): void
    {
        $covered = [];

        foreach (App::tagged(PersonalDataSourceContract::class) as $source) {
            $this->assertInstanceOf(PersonalDataSourceContract::class, $source);
            array_push($covered, ...$source->models());
        }

        $isCovered = in_array($class, $covered, true);
        $isListed = array_key_exists($class, self::WITHOUT_PERSONAL_DATA);

        $this->assertTrue(
            $isCovered || $isListed,
            sprintf(
                'Das Model %s fehlt in der Auskunft. Eine Quelle muss es in models() nennen, oder es steht mit '
                . 'Begründung in WITHOUT_PERSONAL_DATA, weil es keine Daten zu einer Person speichert.',
                $class,
            ),
        );
        // Sonst behauptete die Begründung in der Liste etwas, das die Quelle widerlegt.
        $this->assertFalse(
            $isCovered && $isListed,
            sprintf(
                'Das Model %s wird von einer Quelle abgedeckt und steht trotzdem in WITHOUT_PERSONAL_DATA.',
                $class,
            ),
        );
    }

    /**
     * @return iterable<string, array{class-string<Model>}>
     */
    public static function modelsProvider(): iterable
    {
        // Data Provider laufen vor dem Boot der Application, `app_path()` gibt es hier noch nicht.
        $finder = Finder::create()
            ->in(dirname(__DIR__, 3) . '/app/Models')
            ->files()
            ->name('*.php');

        foreach ($finder as $file) {
            $class = 'App\\Models\\' . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (!is_subclass_of($class, Model::class) || (new ReflectionClass($class))->isAbstract()) {
                continue;
            }

            yield $class => [$class];
        }
    }
}
