<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Audit;

use App\Services\Audit\AuditIdHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Sichert, dass Audit-Ziel-IDs als HMAC mit einem Schlüssel aus dem APP_KEY
 * gehasht werden, nicht als ungesalzener SHA-256 — niedrig-entropische
 * Integer-Primärschlüssel wären sonst per Vorabtabelle offline reversibel.
 * Nicht-skalare/fehlende Keys → `null`.
 */
final class AuditIdHasherTest extends TestCase
{
    /**
     * Jede Änderung der Ableitung bricht die Korrelation zu bestehenden
     * Einträgen. Der feste Wert zwingt dazu, das bewusst zu entscheiden.
     */
    #[Test]
    public function hashMatchesTheKnownValue(): void
    {
        Config::set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');

        $this->assertSame(
            '6db34bb61247605ce6f7d39d2dceae5b84970e26654335723329e55d5d499efa',
            AuditIdHasher::hash(42),
        );
    }

    #[Test]
    public function hashesScalarKeyWithTheAppKey(): void
    {
        $hash = AuditIdHasher::hash(42);

        // Integer- und String-Repräsentation desselben Schlüssels sind gleich.
        $this->assertSame($hash, AuditIdHasher::hash('42'));

        Config::set('app.key', 'base64:' . base64_encode(random_bytes(32)));

        $this->assertNotSame($hash, AuditIdHasher::hash(42));
    }

    /**
     * Wer den Audit-Trail liest, darf damit nicht im Namen der App signieren.
     */
    #[Test]
    public function theHashOfAUrlIsNoSignatureForIt(): void
    {
        $url = url('/beliebig');

        $request = Request::create($url . '?signature=' . AuditIdHasher::hash($url));

        $this->assertFalse(URL::hasCorrectSignature($request));
    }

    #[Test]
    public function differentIdsYieldDifferentHashes(): void
    {
        $this->assertNotSame(AuditIdHasher::hash(42), AuditIdHasher::hash(43));
    }

    #[Test]
    #[DataProvider('nonScalarProvider')]
    public function nonScalarKeyYieldsNull(mixed $key): void
    {
        $this->assertNull(AuditIdHasher::hash($key));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonScalarProvider(): array
    {
        return [
            'null → null' => [null],
            'array → null' => [[1, 2]],
        ];
    }
}
