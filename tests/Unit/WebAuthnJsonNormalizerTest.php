<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\WebAuthn\WebAuthnJsonNormalizer;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WebAuthnJsonNormalizerTest extends TestCase
{
    #[Test]
    public function passthroughsScalarValues(): void
    {
        $this->assertSame('hello', WebAuthnJsonNormalizer::stripNulls('hello'));
        $this->assertSame(42, WebAuthnJsonNormalizer::stripNulls(42));
        $this->assertFalse(WebAuthnJsonNormalizer::stripNulls(false));
    }

    #[Test]
    public function returnsNullAsIs(): void
    {
        $this->assertNull(WebAuthnJsonNormalizer::stripNulls(null));
    }

    #[Test]
    public function removesTopLevelNullValues(): void
    {
        $input = ['a' => 'value', 'b' => null, 'c' => 123];

        $result = WebAuthnJsonNormalizer::stripNulls($input);

        $this->assertSame(['a' => 'value', 'c' => 123], $result);
    }

    #[Test]
    public function removesNestedNullValues(): void
    {
        $input = [
            'rp' => ['name' => 'My App', 'id' => null],
            'user' => ['id' => 'abc', 'name' => 'user@example.com', 'displayName' => 'User'],
        ];

        $result = WebAuthnJsonNormalizer::stripNulls($input);

        $this->assertSame([
            'rp' => ['name' => 'My App'],
            'user' => ['id' => 'abc', 'name' => 'user@example.com', 'displayName' => 'User'],
        ], $result);
    }

    #[Test]
    public function preservesFalseAndZeroAndEmptyString(): void
    {
        $input = ['falsy_bool' => false, 'zero' => 0, 'empty' => '', 'null' => null];

        $result = WebAuthnJsonNormalizer::stripNulls($input);

        $this->assertSame(['falsy_bool' => false, 'zero' => 0, 'empty' => ''], $result);
    }

    #[Test]
    public function handlesEmptyArray(): void
    {
        $this->assertSame([], WebAuthnJsonNormalizer::stripNulls([]));
    }

    #[Test]
    public function handlesDeeplyNestedStructure(): void
    {
        $input = [
            'extensions' => [
                'credProps' => true,
                'unused' => null,
                'nested' => ['keep' => 'yes', 'drop' => null],
            ],
        ];

        $result = WebAuthnJsonNormalizer::stripNulls($input);

        $this->assertSame([
            'extensions' => [
                'credProps' => true,
                'nested' => ['keep' => 'yes'],
            ],
        ], $result);
    }

    #[Test]
    public function normalizeOptionsJsonDecodesAndStripsNulls(): void
    {
        $json = (string) json_encode(['rp' => ['name' => 'App', 'id' => null], 'timeout' => 60_000]);

        $result = WebAuthnJsonNormalizer::normalizeOptionsJson($json);

        $this->assertSame(['rp' => ['name' => 'App'], 'timeout' => 60_000], $result);
    }

    #[Test]
    public function normalizeOptionsJsonReturnsEmptyArrayForInvalidJson(): void
    {
        $result = WebAuthnJsonNormalizer::normalizeOptionsJson('not-valid-json{{{');

        $this->assertSame([], $result);
    }

    #[Test]
    public function normalizeOptionsJsonReturnsEmptyArrayForNonObjectJson(): void
    {
        $result = WebAuthnJsonNormalizer::normalizeOptionsJson('"just a string"');

        $this->assertSame([], $result);
    }
}
