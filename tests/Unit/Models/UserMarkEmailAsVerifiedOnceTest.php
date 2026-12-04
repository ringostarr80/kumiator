<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UserMarkEmailAsVerifiedOnceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Die Instanz geht mit `Verified` an die Listener und muss die Bestätigung schon tragen. Ein späteres `save()`
     * soll die Spalte nicht noch einmal schreiben.
     */
    #[Test]
    public function instanceCarriesTheConfirmationAsSaved(): void
    {
        $user = User::factory()->unverified()->create();

        $this->assertTrue($user->markEmailAsVerifiedOnce());

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue($user->isClean('email_verified_at'));
    }
}
