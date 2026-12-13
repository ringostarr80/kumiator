<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Livewire\Profile\Concerns\RequiresFreshPasswordConfirmation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Ohne frische Bestätigung führte der Download über die Bestätigungsseite, und danach käme keine Datei. Der Dialog
 * bestätigt deshalb vorher, im Profil, danach schickt das Event das Formular ab. Die Route verlangt die Bestätigung
 * trotzdem selbst, und die Datei läuft nicht durch Livewire.
 */
final class DownloadPersonalDataForm extends Component
{
    use RequiresFreshPasswordConfirmation;

    public function downloadPersonalData(): void
    {
        $this->dispatch('personal-data-download-confirmed');
    }

    public function render(): View
    {
        return view('livewire.profile.download-personal-data-form');
    }
}
