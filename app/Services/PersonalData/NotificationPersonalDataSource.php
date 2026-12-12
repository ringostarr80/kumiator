<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\DataTransferObjects\PersonalDataSectionData;
use App\Enums\PersonalDataSection;
use App\Models\DatabaseNotification;
use App\Models\User;
use App\Services\PersonalData\Contracts\PersonalDataSourceContract;
use Illuminate\Support\Facades\Config;

/**
 * Statt der gespeicherten Parameter stehen Text und Ziel in der Auskunft, gebildet in der Sprache des Exports
 * (ADR-0009). Die Parameter allein sagten der Person nichts.
 */
final readonly class NotificationPersonalDataSource implements PersonalDataSourceContract
{
    public function section(): PersonalDataSection
    {
        return PersonalDataSection::NOTIFICATIONS;
    }

    /**
     * @return list<class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public function models(): array
    {
        return [DatabaseNotification::class];
    }

    public function collect(User $user): PersonalDataSectionData
    {
        $rows = [];

        foreach ($user->notifications()->get() as $notification) {
            $rows[] = [
                'id' => $notification->id,
                'type' => $notification->type->value,
                'text' => $notification->text(),
                'url' => $notification->url(),
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
                'updated_at' => $notification->updated_at?->toIso8601String(),
            ];
        }

        return new PersonalDataSectionData($rows, ['days' => Config::integer('notifications.prune_after_days')]);
    }
}
