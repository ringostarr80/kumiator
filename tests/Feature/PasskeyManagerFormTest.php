<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Profile\PasskeyManagerForm;
use App\Models\PasskeyCredential;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ConfirmsPassword;
use Tests\TestCase;

final class PasskeyManagerFormTest extends TestCase
{
    use ConfirmsPassword;
    use RefreshDatabase;

    #[Test]
    public function componentRendersForAuthenticatedUser(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertOk();
    }

    #[Test]
    public function componentListsUsersPasskeys(): void
    {
        $user = User::factory()->create();
        PasskeyCredential::factory()->for($user)->count(2)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertCount('passkeys', 2);
    }

    #[Test]
    public function componentDoesNotListOtherUsersPasskeys(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        PasskeyCredential::factory()->for($other)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertCount('passkeys', 0);
    }

    #[Test]
    public function passkeysAreOrderedNewestFirst(): void
    {
        $user = User::factory()->create();
        $old = PasskeyCredential::factory()->for($user)->create(['created_at' => now()->subDay()]);
        $new = PasskeyCredential::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertSet('passkeys.0.id', $new->id)
            ->assertSet('passkeys.1.id', $old->id);
    }

    /**
     * Der interne Schlüssel wird über alle Konten der Instanz hochgezählt. Erreichte er
     * den Browser, verriete er jedem Nutzer ungefähr, wie viele Passkeys die Instanz je
     * registriert hat.
     */
    #[Test]
    public function theInternalKeyDoesNotReachTheBrowser(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['id' => 987_654_321]);

        $html = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->html();

        $this->assertStringContainsString(
            $passkey->uuid,
            $html,
            'Ohne den Eintrag prüft die Abfrage darunter nichts.',
        );
        $this->assertStringNotContainsString('987654321', $html);
    }

    #[Test]
    public function componentAbortsWhenAuthUserIsNull(): void
    {
        Livewire::test(PasskeyManagerForm::class)->assertStatus(401);
    }

    #[Test]
    public function ownerCanDeletePasskey(): void
    {
        $this->confirmPassword();

        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('deletePasskey', $passkey->uuid)
            ->assertSee(__('app.passkey_deleted'));

        $this->assertModelMissing($passkey);
    }

    /**
     * Auch ein Passkey, den ein anderer Tab inzwischen angelegt hat, gehört nach
     * dem Löschen in die Liste, nicht erst nach dem nächsten Seitenaufbau.
     */
    #[Test]
    public function deletePasskeyRefreshesPasskeyList(): void
    {
        $this->confirmPassword();

        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create();

        $component = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertCount('passkeys', 1);

        $added = PasskeyCredential::factory()->for($user)->create();

        $component
            ->call('deletePasskey', $passkey->uuid)
            ->assertCount('passkeys', 1)
            ->assertSet('passkeys.0.id', $added->id);
    }

    #[Test]
    public function passkeyRegisteredEventRefreshesPasskeyList(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertCount('passkeys', 0);

        PasskeyCredential::factory()->for($user)->create();

        $component->dispatch('passkey-registered')
            ->assertCount('passkeys', 1); // @phpstan-ignore method.nonObject
    }

    #[Test]
    public function aSinglePasskeyGetsTheAdviceToAddASecond(): void
    {
        $user = User::factory()->create();
        PasskeyCredential::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertSee(__('app.passkey_second_hint'));
    }

    /**
     * Gerade ohne Passwort-Login führt der Verlust des einzigen Passkeys nur noch
     * über die Administration zurück.
     */
    #[Test]
    public function theAdviceStaysWhilePasswordLoginIsTurnedOff(): void
    {
        $user = User::factory()->create(['password_login_disabled_at' => now()]);
        PasskeyCredential::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertSee(__('app.passkey_second_hint'));
    }

    #[Test]
    public function noAdviceWithoutAPasskey(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(PasskeyManagerForm::class)
            ->assertDontSee(__('app.passkey_second_hint'));
    }

    #[Test]
    public function noAdviceOnceASecondPasskeyExists(): void
    {
        $user = User::factory()->create();
        PasskeyCredential::factory()->for($user)->count(2)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertDontSee(__('app.passkey_second_hint'));
    }

    #[Test]
    public function otherUserCannotDeletePasskey(): void
    {
        $this->confirmPassword();

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($owner)->create();

        Livewire::actingAs($other)
            ->test(PasskeyManagerForm::class)
            ->call('deletePasskey', $passkey->uuid)
            ->assertForbidden();

        $this->assertModelExists($passkey);
    }

    #[Test]
    public function startRenamingPrefillsCurrentName(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'Mein iPhone']);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->assertSet('editingPasskeyId', $passkey->uuid)
            ->assertSet('editingPasskeyName', 'Mein iPhone');
    }

    #[Test]
    public function cancelRenamingResetsEditingState(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'MacBook']);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->call('cancelRenaming')
            ->assertSet('editingPasskeyId', null)
            ->assertSet('editingPasskeyName', '');
    }

    #[Test]
    public function ownerCanRenamePasskey(): void
    {
        $this->confirmPassword();

        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'Alt']);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->set('editingPasskeyName', 'Neu')
            ->call('renamePasskey')
            ->assertSet('editingPasskeyId', null)
            ->assertSet('editingPasskeyName', '')
            ->assertSee(__('app.passkey_renamed'));

        $this->assertSame('Neu', $passkey->fresh()?->name);
    }

    /**
     * Wie beim Löschen: Auch ein inzwischen anderswo angelegter Passkey gehört
     * nach dem Speichern in die Liste.
     */
    #[Test]
    public function renamePasskeyRefreshesPasskeyList(): void
    {
        $this->confirmPassword();

        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['created_at' => now()->subDay()]);

        $component = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid);

        $added = PasskeyCredential::factory()->for($user)->create();

        $component
            ->set('editingPasskeyName', 'Neu')
            ->call('renamePasskey')
            ->assertCount('passkeys', 2)
            ->assertSet('passkeys.0.id', $added->id);
    }

    #[Test]
    public function renamePasskeyTrimsWhitespace(): void
    {
        $this->confirmPassword();

        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'Alt']);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->set('editingPasskeyName', '  Mein YubiKey  ')
            ->call('renamePasskey');

        $this->assertSame('Mein YubiKey', $passkey->fresh()?->name);
    }

    #[Test]
    public function renamePasskeyRejectsEmptyName(): void
    {
        $this->confirmPassword();

        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'Alt']);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->set('editingPasskeyName', '')
            ->call('renamePasskey')
            ->assertHasErrors(['editingPasskeyName' => 'required']);

        $this->assertSame('Alt', $passkey->fresh()?->name);
    }

    /**
     * Der Fehler aus dem letzten Versuch soll nicht unter dem Feld stehen
     * bleiben, während der nächste Klick die Bestätigung abfragt.
     */
    #[Test]
    public function startingAConfirmationClearsEarlierErrors(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'Alt']);

        $component = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->set('editingPasskeyName', '')
            ->call('renamePasskey');

        $component->assertHasErrors('editingPasskeyName');

        $component
            ->call('startConfirmingPassword', md5('renamePasskey'))
            ->assertSet('confirmingPassword', true)
            ->assertHasNoErrors();
    }

    /**
     * `startRenaming()` verlangt keine eigene Bestätigung und kann sich deshalb
     * nicht auf den Reset des Passwortdialogs verlassen. Der Fehler zum einen
     * Passkey soll nicht unter dem Feld des nächsten stehen.
     */
    #[Test]
    public function switchingToAnotherPasskeyClearsTheEarlierError(): void
    {
        $user = User::factory()->create();
        $first = PasskeyCredential::factory()->for($user)->create();
        $second = PasskeyCredential::factory()->for($user)->create();

        $component = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $first->uuid)
            ->set('editingPasskeyName', '')
            ->call('renamePasskey');

        $component->assertHasErrors('editingPasskeyName');

        $component
            ->call('startRenaming', $second->uuid)
            ->assertHasNoErrors();
    }

    #[Test]
    public function renamePasskeyRejectsTooLongName(): void
    {
        $this->confirmPassword();

        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'Alt']);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->set('editingPasskeyName', str_repeat('x', 81))
            ->call('renamePasskey')
            ->assertHasErrors(['editingPasskeyName' => 'max']);

        $this->assertSame('Alt', $passkey->fresh()?->name);
    }

    #[Test]
    public function otherUserCannotStartRenamingPasskey(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($owner)->create();

        Livewire::actingAs($other)
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkey->uuid)
            ->assertForbidden();
    }

    #[Test]
    public function otherUserCannotRenamePasskey(): void
    {
        $this->confirmPassword();

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($owner)->create(['name' => 'Owner-Name']);

        Livewire::actingAs($other)
            ->test(PasskeyManagerForm::class)
            ->set('editingPasskeyId', $passkey->uuid)
            ->set('editingPasskeyName', 'Hijacked')
            ->call('renamePasskey')
            ->assertForbidden();

        $this->assertSame('Owner-Name', $passkey->fresh()?->name);
    }

    #[Test]
    #[DataProvider('invalidPasskeyIdProvider')]
    public function startRenamingAnInvalidIdEndsInNotFound(string $passkeyId): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(PasskeyManagerForm::class)
            ->call('startRenaming', $passkeyId)
            ->assertNotFound();
    }

    #[Test]
    #[DataProvider('invalidPasskeyIdProvider')]
    public function renamingAnInvalidIdEndsInNotFound(string $passkeyId): void
    {
        $this->confirmPassword();

        Livewire::actingAs(User::factory()->create())
            ->test(PasskeyManagerForm::class)
            ->set('editingPasskeyId', $passkeyId)
            ->set('editingPasskeyName', 'Neu')
            ->call('renamePasskey')
            ->assertNotFound();
    }

    #[Test]
    #[DataProvider('invalidPasskeyIdProvider')]
    public function deletingAnInvalidIdEndsInNotFound(string $passkeyId): void
    {
        $this->confirmPassword();

        Livewire::actingAs(User::factory()->create())
            ->test(PasskeyManagerForm::class)
            ->call('deletePasskey', $passkeyId)
            ->assertNotFound();
    }

    #[Test]
    public function deletePasskeyRequiresConfirmedPassword(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('deletePasskey', $passkey->uuid)
            ->assertForbidden();

        $this->assertModelExists($passkey);
    }

    #[Test]
    public function renamePasskeyRequiresConfirmedPassword(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create(['name' => 'Alt']);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->set('editingPasskeyId', $passkey->uuid)
            ->set('editingPasskeyName', 'Neu')
            ->call('renamePasskey')
            ->assertForbidden();

        $this->assertSame('Alt', $passkey->fresh()?->name);
    }

    #[Test]
    public function startPasskeyRegistrationRequiresConfirmedPassword(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startPasskeyRegistration')
            ->assertForbidden();
    }

    #[Test]
    public function startPasskeyRegistrationReleasesTheFormWhenPasswordIsConfirmed(): void
    {
        $user = User::factory()->create();

        $this->confirmPassword();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startPasskeyRegistration')
            ->assertDispatched('passkey-registration-confirmed');
    }

    /**
     * Ein neuer Passkey meldet ohne Passwort und 2FA an, auch nachdem die
     * Sitzung, aus der er kam, beendet ist. Die Bestätigung von vor Stunden, mit
     * der Umbenennen und Löschen auskommen, reicht dafür nicht.
     */
    #[Test]
    public function anAgedConfirmationNoLongerStartsTheRegistration(): void
    {
        $user = User::factory()->create();

        $this->confirmPassword(600);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startPasskeyRegistration')
            ->assertForbidden();
    }

    /** Sonst liefe der Klick ohne Dialog in das 403 der Aktion. */
    #[Test]
    public function anAgedConfirmationReopensTheDialogBeforeTheRegistration(): void
    {
        $user = User::factory()->create();

        $this->confirmPassword(600);

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->call('startConfirmingPassword', md5('startPasskeyRegistration'))
            ->assertSet('confirmingPassword', true)
            ->assertDispatched('confirming-password');
    }

    /**
     * Beide Aktionen verlangen in der Komponente eine frische Bestätigung; ein
     * roher `wire:click` überspränge den Dialog und liefe in ihr 403.
     */
    #[Test]
    public function confirmedActionsHangOnThePasswordDialog(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertSeeHtml("wire:then=\"deletePasskey('{$passkey->uuid}')\"")
            ->assertSeeHtml('wire:then="startPasskeyRegistration"');
    }

    /**
     * `startRenaming()` verlangt selbst keine Bestätigung; der Dialog am
     * Einstieg holt sie ein, bevor der Name überhaupt eingetippt wird.
     */
    #[Test]
    public function enteringRenameModeHangsOnThePasswordDialog(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create();

        Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->assertSeeHtml("wire:then=\"startRenaming('{$passkey->uuid}')\"");
    }

    /**
     * Innerhalb des Bestätigungsfensters öffnet der Dialog sich nicht mehr, ein
     * Klick löscht dann sofort. Die Rückfrage muss am selben Element hängen wie
     * die Aktion, weil Livewire sie nur dort auswertet.
     */
    #[Test]
    public function deletingAsksForConfirmationBeforeItRuns(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create();

        $html = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->html();

        $pattern = '/' . preg_quote("wire:then=\"deletePasskey('{$passkey->uuid}')\"", '/')
            . '\s+' . preg_quote('wire:confirm="' . __('app.passkey_delete_confirm') . '"', '/') . '/';

        $this->assertMatchesRegularExpression($pattern, $html);

        // Umbenennen und Registrieren sind umkehrbar und bleiben ohne Rückfrage.
        $this->assertSame(1, substr_count($html, 'wire:confirm='));
    }

    /**
     * Der Bearbeitungsmodus wird über den Dialog betreten, aber erst das
     * Speichern trifft auf `ensurePasswordIsConfirmed()`. Läuft das
     * Bestätigungsfenster dazwischen ab, endet ein roher `wire:click` im 403,
     * statt erneut nach dem Passwort zu fragen.
     */
    #[Test]
    public function savingARenameHangsOnThePasswordDialog(): void
    {
        $user = User::factory()->create();
        $passkey = PasskeyCredential::factory()->for($user)->create();

        $html = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->set('editingPasskeyId', $passkey->uuid)
            ->html();

        $this->assertStringContainsString('wire:then="renamePasskey"', $html);
        $this->assertStringNotContainsString('wire:click="renamePasskey"', $html);
        $this->assertStringNotContainsString('wire:keydown.enter="renamePasskey"', $html);

        // Die Enter-Taste klickt den Button und nimmt damit denselben Weg.
        $this->assertStringContainsString("id=\"passkey-save-{$passkey->uuid}\"", $html);
        $this->assertStringContainsString("getElementById('passkey-save-{$passkey->uuid}')", $html);
    }

    /**
     * Jeder Bereich der Profilseite platziert seinen eigenen Dialog. Fehlt er
     * im Passkey-Bereich, reagiert dort kein Button mehr auf einen Klick.
     */
    #[Test]
    public function passkeySectionRendersItsOwnPasswordDialog(): void
    {
        $user = User::factory()->create();

        // Allein die Komponente rendern: ein Treffer darin kann nur ihrer sein.
        $html = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->html();

        $this->assertSame(1, substr_count($html, 'wire:model="confirmablePassword"'));
    }

    /**
     * Beide Dialoge hängen an einem `confirmingPassword`, aus dem sie ohne
     * eigenen Schlüssel dieselbe DOM-`id` ableiten würden.
     */
    #[Test]
    public function passwordDialogsCarryDistinctIds(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/user/profile')->content();

        $this->assertSame(1, substr_count($html, 'id="confirm-password-two-factor"'));
        $this->assertSame(1, substr_count($html, 'id="confirm-password-passkeys"'));
    }

    /**
     * Alpine blendet den Registrierungsbereich aus, sobald das Formular offen
     * ist. Ein darin gerenderter Dialog wäre für den Nutzer unsichtbar, und
     * welcher Button ihn ausgibt, hängt vom Zustand der Liste ab.
     */
    #[Test]
    public function passwordDialogSitsOutsideTheRegistrationBlockInEveryState(): void
    {
        $user = User::factory()->create();

        $this->assertDialogSitsOutsideTheRegistrationBlock(
            Livewire::actingAs($user)->test(PasskeyManagerForm::class)->html(),
        );

        $passkey = PasskeyCredential::factory()->for($user)->create();

        $this->assertDialogSitsOutsideTheRegistrationBlock(
            Livewire::actingAs($user)->test(PasskeyManagerForm::class)->html(),
        );

        $this->assertDialogSitsOutsideTheRegistrationBlock(
            Livewire::actingAs($user)
                ->test(PasskeyManagerForm::class)
                ->set('editingPasskeyId', $passkey->uuid)
                ->html(),
        );
    }

    /**
     * Der Wortlaut bleibt draußen, geprüft wird die Argument-Position: An
     * zweiter Stelle stünde der Text als Erfolgsmeldung im Formular.
     */
    #[Test]
    public function registrationErrorTextIsPassedAsTheFallbackArgument(): void
    {
        $user = User::factory()->create();

        $html = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->html();

        $pattern = '/' . preg_quote(e(__('app.passkey_added')), '/')
            . '\',\s*\'' . preg_quote(e(__('app.passkey_registration_aborted')), '/') . '\',/';

        $this->assertMatchesRegularExpression($pattern, $html);
    }

    /**
     * Antworten aus der Middleware tragen einen im Framework fest verdrahteten
     * Text. Fehlt die Übersetzung im x-data, zeigt die Oberfläche ihn unverändert
     * auf Englisch an — beim abgelaufenen Login das englische `Unauthenticated.`.
     */
    #[Test]
    public function middlewareResponsesCarryTranslatedMessages(): void
    {
        $user = User::factory()->create();

        $html = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->html();

        $this->assertStringContainsString("401: '" . e(__('app.passkey_login_expired')) . "'", $html);
        $this->assertStringContainsString("419: '" . e(__('app.passkey_page_expired')) . "'", $html);
        $this->assertStringContainsString("423: '" . e(__('app.passkey_confirmation_expired')) . "'", $html);
        $this->assertStringContainsString("429: '" . e(__('app.passkey_too_many_attempts')) . "'", $html);

        // Ein fehlender Schlüssel käme als Rohtext durch und würde sonst durchgehen.
        $this->assertStringNotContainsString('app.passkey_', $html);
    }

    /**
     * Der Dialog bleibt beim Schließen ausgeblendet im DOM stehen, also überlebt
     * sein Alpine-Zustand. Ohne diesen Listener begrüßte die Meldung eines
     * abgebrochenen Versuchs die nächste, völlig andere Bestätigung.
     */
    #[Test]
    public function theDialogClearsAStalePasskeyErrorWhenItOpens(): void
    {
        $user = User::factory()->create();
        PasskeyCredential::factory()->for($user)->create();

        $html = Livewire::actingAs($user)
            ->test(PasskeyManagerForm::class)
            ->html();

        $xpath = $this->parseHtml($html);

        $block = $xpath->query('//*[starts-with(@x-data, "passkeyConfirmation(")]');
        $this->assertNotFalse($block);
        $this->assertSame(1, $block->length, 'Ohne diesen Anker prüft die Abfrage darunter nichts.');

        $element = $block->item(0);
        $this->assertInstanceOf(DOMElement::class, $element);
        $this->assertSame("errorMessage = ''", $element->getAttribute('x-on:confirming-password.window'));
    }

    /**
     * Die ID kommt vom Browser und kann beliebig sein. Nähme die Spalte nur gültige
     * Werte an, scheiterte die Abfrage mit HTTP 500, statt nichts zu finden: der
     * Typ uuid auf PostgreSQL an allem, was keine UUID ist, eine ASCII-Spalte auf
     * MariaDB an jedem Umlaut.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidPasskeyIdProvider(): iterable
    {
        yield 'keine UUID' => ['not-a-uuid'];
        yield 'Umlaut' => ['schlüssel'];
    }

    private function assertDialogSitsOutsideTheRegistrationBlock(string $html): void
    {
        $xpath = $this->parseHtml($html);

        $block = $xpath->query('//*[@x-show="!showForm"]');
        $this->assertNotFalse($block);
        $this->assertSame(1, $block->length, 'Ohne diesen Anker prüft die Abfrage darunter nichts.');

        $dialog = $xpath->query('//*[@id="confirm-password-passkeys"][not(ancestor::*[@x-show="!showForm"])]');
        $this->assertNotFalse($dialog);
        $this->assertSame(1, $dialog->length);
    }

    /**
     * Alpine-Attribute wie `@keydown.escape.window` sind kein gültiges XML;
     * libxml überspringt sie, die hier abgefragten bleiben erhalten.
     */
    private function parseHtml(string $html): DOMXPath
    {
        $document = new DOMDocument();

        $internalErrors = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($internalErrors);

        return new DOMXPath($document);
    }
}
