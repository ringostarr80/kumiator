<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ApproveCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'john@example.com';

    #[Test]
    public function userCanBeApproved(): void
    {
        $user = User::factory()->unapproved()->create([
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:approve');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.approve_user.success', [
                'name' => $user->name,
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();

        $this->assertNotNull($user->fresh()?->approved_at);
    }

    /**
     * Der Name stammt aus der Selbstregistrierung. Steuersequenzen oder
     * Formatter-Tags darin verfälschten die Meldung, an der der Admin die
     * Freigabe abliest.
     */
    #[Test]
    public function theNameCannotControlTheTerminal(): void
    {
        User::factory()->unapproved()->create([
            'name' => "<href=https://evil.test>Opfer</>\e[2K",
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:approve');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.approve_user.success', [
                'name' => '<href=https://evil.test>Opfer</>[2K',
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();
    }

    /**
     * Eine zweite Freischaltung überschriebe den Zeitpunkt der ersten,
     * hinterließe dafür einen Eintrag im Audit-Log und schickte die Mail
     * zur Freischaltung ein zweites Mal.
     */
    #[Test]
    public function alreadyApprovedUserShowsWarning(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => self::TEST_EMAIL,
        ]);
        $approvedAt = $user->approved_at;
        $this->travel(1)->days();

        $command = $this->artisan('user:approve');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.approve_user.already_approved', [
                'name' => $user->name,
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();

        $this->assertEquals($approvedAt, $user->fresh()?->approved_at);
        Notification::assertNothingSent();
    }

    #[Test]
    public function approveNonExistentUserFails(): void
    {
        $command = $this->artisan('user:approve');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(__('commands.common.not_found', ['email' => 'unknown@example.com']))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.approve_user.title');

        $command = $this->artisan('user:approve');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Die unbekannte E-Mail ist nur der kürzeste Weg bis zum Ende des Commands.
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->assertFailed()
            ->run();
    }
}
