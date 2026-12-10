<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Notifications\Contracts\InboxNotification;
use Illuminate\Notifications\Channels\DatabaseChannel;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class DatabaseChannelIsUsedOnlyByInboxNotificationsTest
{
    #[TestRule]
    public function onlyInboxNotificationsUseTheDatabaseChannel(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App'))
            ->excluding(Selector::implements(InboxNotification::class))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::classname(DatabaseChannel::class))
            ->because(
                'Ein Hinweis im Postfach braucht einen Typ aus NotificationType und als Daten nur die Parameter '
                . 'seines Textes (ADR-0009). Beides legt InboxNotification fest. Ohne die Regel fiele ein '
                . 'fehlendes Interface erst beim Verschicken auf.',
            );
    }
}
