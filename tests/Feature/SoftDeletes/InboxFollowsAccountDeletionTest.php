<?php

declare(strict_types=1);

namespace Tests\Feature\SoftDeletes;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\NotificationType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Die Benachrichtigungen hängen polymorph am Konto, ohne Fremdschlüssel. Kein Constraint nimmt sie mit, wenn das
 * Konto geht (DSGVO Art. 17).
 */
final class InboxFollowsAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function selfDeleteRemovesTheNotificationsOfTheAccountOnly(): void
    {
        $user = $this->userWithNotification();
        $other = $this->userWithNotification();

        app(DeleteUser::class)->delete($user);

        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame(1, $other->notifications()->count());
    }

    #[Test]
    public function forceDeleteRemovesTheNotificationsOfTheAccountOnly(): void
    {
        $user = $this->userWithNotification();
        $other = $this->userWithNotification();
        $user->deleteOrFail();

        $command = $this->artisan('user:force-delete');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), $user->email)
            ->expectsConfirmation(__('commands.force_delete_user.confirm_force_delete'), 'yes')
            ->assertSuccessful()
            ->run();

        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame(1, $other->notifications()->count());
    }

    /** Ein wiederhergestelltes Konto soll sein Postfach so vorfinden, wie es war. */
    #[Test]
    public function softDeleteKeepsTheNotifications(): void
    {
        $user = $this->userWithNotification();

        $command = $this->artisan('user:delete');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), $user->email)
            ->expectsConfirmation(__('commands.delete_user.confirm_delete'), 'yes')
            ->assertSuccessful()
            ->run();

        $this->assertTrue($user->refresh()->trashed());
        $this->assertSame(1, $user->notifications()->count());
    }

    private function userWithNotification(): User
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => NotificationType::REGISTRATION_AWAITING_APPROVAL,
            'data' => [],
        ]);

        return $user;
    }
}
