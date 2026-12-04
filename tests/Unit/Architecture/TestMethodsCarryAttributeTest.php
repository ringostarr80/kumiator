<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use Illuminate\Support\Facades\File;
use PHPat\Test\Attributes\TestRule;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;

/**
 * PHPUnit überspringt eine öffentliche Methode ohne `test`-Präfix stillschweigend, wenn ihr
 * `#[Test]` fehlt, phpat ebenso ohne `#[TestRule]` — der Test oder die Regel steht im Code, greift
 * aber nie. Dieser Guard verlangt das Attribut an jeder öffentlichen Methode einer Testklasse und
 * verbietet das Präfix, damit nur eine Schreibweise im Umlauf ist und ein vergessenes Attribut
 * auffällt.
 */
final class TestMethodsCarryAttributeTest extends TestCase
{
    #[Test]
    public function everyPublicMethodCarriesTheAttributeInsteadOfThePrefix(): void
    {
        $violations = [];
        $attributes = ['Unit' => Test::class, 'Feature' => Test::class, 'Architecture' => TestRule::class];

        foreach ($attributes as $suite => $attribute) {
            foreach (File::allFiles(base_path("tests/{$suite}")) as $file) {
                if (!str_ends_with($file->getFilename(), 'Test.php')) {
                    continue;
                }

                $class = "Tests\\{$suite}\\"
                    . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

                if (!class_exists($class)) {
                    $violations[] = "{$class}: Klasse nicht ladbar";

                    continue;
                }

                $reflection = new ReflectionClass($class);

                foreach ($reflection->getMethods() as $method) {
                    // Methoden aus Traits wie RefreshDatabase meldet Reflection als in der Klasse deklariert.
                    if ($method->getFileName() !== $reflection->getFileName()) {
                        continue;
                    }

                    $name = "{$class}::{$method->getName()}";

                    if (str_starts_with($method->getName(), 'test')) {
                        $violations[] = "{$name}: test-Präfix";
                    }

                    if ($method->isPublic() && !$method->isStatic() && $method->getAttributes($attribute) === []) {
                        $violations[] = "{$name}: ohne #[" . class_basename($attribute) . ']';
                    }
                }
            }
        }

        $this->assertSame([], $violations);
    }
}
