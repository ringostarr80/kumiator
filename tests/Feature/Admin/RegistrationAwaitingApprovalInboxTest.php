<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\NotificationType;
use App\Enums\RoleName;
use App\Models\User;
use App\Services\User\Contracts\SelfEmailVerifierContract;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Wer den Hinweis bekommt, legt dieselbe Abfrage fest wie für die Mail.
 */
final class RegistrationAwaitingApprovalInboxTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function confirmationPutsTheNoticeIntoTheInboxOfTheApprovers(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);
        $member = $this->withRole(RoleName::MEMBER);
        $registrant = User::factory()->unverified()->unapproved()->create();

        $this->confirm($registrant);

        $notification = $admin->notifications()->sole();
        $this->assertSame(NotificationType::REGISTRATION_AWAITING_APPROVAL, $notification->type);
        $this->assertSame(route('admin.users', ['pending' => 1]), $notification->url());
        $this->assertFalse($member->notifications()->exists());
        $this->assertFalse($registrant->notifications()->exists());
    }

    /**
     * Name und Adresse zeigt erst die Liste hinter dem Link. Stünden sie im Hinweis, müsste das Löschen des
     * Registranten die Postfächer der Admins mit erfassen.
     */
    #[Test]
    public function noticeStoresNothingAboutTheRegistrant(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);

        $this->confirm(User::factory()->unverified()->unapproved()->create());

        $this->assertSame([], $admin->notifications()->sole()->data);
    }

    private function withRole(RoleName $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    private function confirm(User $registrant): void
    {
        app(SelfEmailVerifierContract::class)->verify($registrant->id, sha1($registrant->email));
    }
}
