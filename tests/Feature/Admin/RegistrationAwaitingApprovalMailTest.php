<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ActivityEvent;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Activity;
use App\Models\User;
use App\Notifications\RegistrationAwaitingApprovalNotification;
use App\Services\User\Contracts\SelfEmailVerifierContract;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RegistrationAwaitingApprovalMailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Wer die Rechte pro Person bekommen hat, schaltet genauso frei wie ein Admin.
     */
    #[Test]
    public function settingThePasswordNotifiesEveryoneWhoMayApprove(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);
        $approver = $this->withRole(RoleName::MEMBER);
        $approver->givePermissionTo(PermissionName::USERS_VIEW->value, PermissionName::USERS_APPROVE->value);
        $member = $this->withRole(RoleName::MEMBER);
        $registrant = $this->registrant();
        Notification::fake();

        $this->setPassword($registrant);

        Notification::assertSentTo([$admin, $approver], RegistrationAwaitingApprovalNotification::class);
        Notification::assertNotSentTo([$member, $registrant], RegistrationAwaitingApprovalNotification::class);
    }

    /**
     * Ohne `users.view` endet der Link in der Mail im 403, ohne `users.approve` fehlt auf der Seite der Knopf.
     */
    #[Test]
    public function eitherPermissionAloneTriggersNoMail(): void
    {
        $this->seed(RoleSeeder::class);
        $approver = $this->withRole(RoleName::MEMBER);
        $approver->givePermissionTo(PermissionName::USERS_APPROVE->value);
        $viewer = $this->withRole(RoleName::MEMBER);
        $viewer->givePermissionTo(PermissionName::USERS_VIEW->value);
        Notification::fake();

        $this->setPassword($this->registrant());

        Notification::assertNotSentTo([$approver, $viewer], RegistrationAwaitingApprovalNotification::class);
    }

    /**
     * Ein gelöschtes Konto kann nicht mehr freischalten, auch wenn es seine Rolle behält.
     */
    #[Test]
    public function deletedAdminIsNotNotified(): void
    {
        $this->seed(RoleSeeder::class);
        $deleted = $this->withRole(RoleName::ADMIN);
        $deleted->deleteOrFail();
        Notification::fake();

        $this->setPassword($this->registrant());

        Notification::assertSentTimes(RegistrationAwaitingApprovalNotification::class, 0);
    }

    #[Test]
    public function confirmationLinkNotifiesTheApprovers(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Notification::fake();

        app(SelfEmailVerifierContract::class)->verify($registrant->id, sha1($registrant->email));

        Notification::assertSentTo($admin, RegistrationAwaitingApprovalNotification::class);
    }

    /**
     * Ein Konto aus `user:create` ist schon freigeschaltet, wenn sein Inhaber die Adresse bestätigt.
     */
    #[Test]
    public function approvedAccountTriggersNoMail(): void
    {
        $this->seed(RoleSeeder::class);
        $this->withRole(RoleName::ADMIN);
        $account = User::factory()->unverified()->create();
        Notification::fake();

        $this->setPassword($account);

        $this->assertTrue($account->refresh()->hasVerifiedEmail());
        Notification::assertSentTimes(RegistrationAwaitingApprovalNotification::class, 0);
    }

    /**
     * Wer später sein Passwort zurücksetzt, wartet vielleicht noch immer. Die Admins wissen es aber schon.
     */
    #[Test]
    public function confirmedAccountTriggersNoSecondMail(): void
    {
        $this->seed(RoleSeeder::class);
        $this->withRole(RoleName::ADMIN);
        $account = User::factory()->unapproved()->create();
        Notification::fake();

        $this->setPassword($account);

        Notification::assertSentTimes(RegistrationAwaitingApprovalNotification::class, 0);
    }

    /**
     * Ein doppelt abgeschicktes Formular: Beide Requests laden das Konto, bevor der erste es bestätigt.
     */
    #[Test]
    public function doubleSubmittedPasswordSendsOneMail(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Notification::fake();

        $this->setPassword($registrant);
        app(ResetsUserPasswords::class)->reset(
            $registrant,
            ['password' => 'password', 'password_confirmation' => 'password'],
        );

        Notification::assertSentToTimes($admin, RegistrationAwaitingApprovalNotification::class, 1);
    }

    /**
     * Treffen zwei Aufrufe des Links gleichzeitig ein, kommen beide an der Prüfung im Controller vorbei.
     */
    #[Test]
    public function secondConfirmationSendsNoSecondMail(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Notification::fake();

        $verifier = app(SelfEmailVerifierContract::class);
        $verifier->verify($registrant->id, sha1($registrant->email));
        $verifier->verify($registrant->id, sha1($registrant->email));

        Notification::assertSentToTimes($admin, RegistrationAwaitingApprovalNotification::class, 1);
    }

    #[Test]
    public function nobodyWithThePermissionMeansNoMail(): void
    {
        $this->seed(RoleSeeder::class);
        $this->withRole(RoleName::MEMBER);
        $registrant = $this->registrant();
        Notification::fake();

        $this->setPassword($registrant);

        $this->assertTrue($registrant->refresh()->hasVerifiedEmail());
        Notification::assertSentTimes(RegistrationAwaitingApprovalNotification::class, 0);
    }

    /**
     * Ohne gelaufenen Seeder fehlt das Recht in der Datenbank. Die Registrierung soll trotzdem abschließen.
     */
    #[Test]
    public function missingPermissionDoesNotBreakTheRegistration(): void
    {
        $registrant = $this->registrant();
        Notification::fake();

        $this->setPassword($registrant);

        $this->assertTrue($registrant->refresh()->hasVerifiedEmail());
        Notification::assertSentTimes(RegistrationAwaitingApprovalNotification::class, 0);
    }

    /**
     * Der Registrant soll nicht warten, bis der Mailserver allen Admins geantwortet hat.
     */
    #[Test]
    public function mailIsQueued(): void
    {
        $this->seed(RoleSeeder::class);
        $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Queue::fake();

        $this->setPassword($registrant);

        Queue::assertPushed(
            SendQueuedNotifications::class,
            static fn (SendQueuedNotifications $job): bool => $job->notification
                instanceof RegistrationAwaitingApprovalNotification,
        );
    }

    /**
     * Die Sprache, die der Registrant gewählt hat, sagt nichts über die der Admins.
     */
    #[Test]
    public function mailUsesTheAppLocaleInsteadOfTheRegistrantsLanguage(): void
    {
        config(['app.default_locale' => 'en']);
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Notification::fake();

        $this->withSession(['locale' => 'de'])
            ->post('/reset-password', $this->resetInput($registrant))
            ->assertRedirect(route('login', absolute: false));

        Notification::assertSentTo(
            $admin,
            RegistrationAwaitingApprovalNotification::class,
            static fn (RegistrationAwaitingApprovalNotification $notification, array $channels, User $notifiable,
                ?string $locale,): bool => $locale === 'en',
        );
    }

    /**
     * Mails laufen über fremde Server. Wer sich registriert hat, steht deshalb nur hinter dem Link.
     */
    #[Test]
    public function mailNamesNeitherNameNorAddressOfTheRegistrant(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Notification::fake();

        $this->setPassword($registrant);

        Notification::assertSentTo(
            $admin,
            RegistrationAwaitingApprovalNotification::class,
            function (RegistrationAwaitingApprovalNotification $notification) use ($admin, $registrant): bool {
                $mail = (string) $notification->toMail($admin)->render();
                $this->assertStringNotContainsString($registrant->name, $mail);
                $this->assertStringNotContainsString($registrant->email, $mail);

                return true;
            },
        );
    }

    /**
     * Passwort und Bestätigung sind beim Versand schon gespeichert. Ein Abbruch ließe den Reset halb fertig zurück,
     * und ein zweiter Versuch holte die Mail nicht nach, weil die Adresse dann schon bestätigt ist.
     */
    #[Test]
    public function failingMailDoesNotBreakTheReset(): void
    {
        $this->seed(RoleSeeder::class);
        $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Exceptions::fake();
        config(['mail.default' => 'unconfigured']);

        $this->setPassword($registrant);

        $this->assertEmailVerifiedIsAudited($registrant);
        Exceptions::assertReported(\InvalidArgumentException::class);
    }

    /**
     * Ein zweiter Klick auf den Link feuert `Verified` nicht mehr, der Audit-Eintrag fehlte sonst endgültig.
     */
    #[Test]
    public function failingMailDoesNotBreakTheConfirmationLink(): void
    {
        $this->seed(RoleSeeder::class);
        $this->withRole(RoleName::ADMIN);
        $registrant = $this->registrant();
        Exceptions::fake();
        config(['mail.default' => 'unconfigured']);

        app(SelfEmailVerifierContract::class)->verify($registrant->id, sha1($registrant->email));

        $this->assertEmailVerifiedIsAudited($registrant);
        Exceptions::assertReported(\InvalidArgumentException::class);
    }

    private function assertEmailVerifiedIsAudited(User $user): void
    {
        $this->assertTrue(
            Activity::query()
                ->where('event', ActivityEvent::EMAIL_VERIFIED->value)
                ->where('subject_id', $user->id)
                ->exists(),
        );
    }

    private function withRole(RoleName $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    private function registrant(): User
    {
        return User::factory()->unverified()->unapproved()->create([
            'name' => 'Erika Registrantin',
            'email' => 'erika@example.com',
        ]);
    }

    /**
     * Die Weiterleitung zur Anmeldung zeigt, dass das Festlegen durchlief. Sonst bliebe ein Fehler im Versand
     * unbemerkt: Das Passwort ist dann schon gespeichert, nur die Antwort ist eine 500.
     */
    private function setPassword(User $user): void
    {
        $this->post('/reset-password', $this->resetInput($user))->assertRedirect(route('login', absolute: false));
    }

    /**
     * @return array<string, string>
     */
    private function resetInput(User $user): array
    {
        return [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
    }
}
