<div>
    <x-dropdown align="right" width="60">
        <x-slot name="trigger">
            <button type="button" x-bind:aria-expanded="open"
                    aria-label="{{ trans_choice('app.notifications_bell_label', $unreadCount, ['count' => $unreadCount]) }}"
                    class="relative inline-flex items-center p-2 rounded-md text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 focus-ring transition ease-in-out duration-150">
                <x-heroicon-o-bell class="size-6" aria-hidden="true" />

                @if ($unreadCount > 0)
                    <span aria-hidden="true" class="absolute top-0.5 end-0.5 min-w-5 px-1 rounded-full bg-red-600 text-white text-xs font-semibold leading-5 text-center">{{ $unreadCount }}</span>
                @endif
            </button>
        </x-slot>

        <x-slot name="content">
            <div class="flex items-center justify-between gap-2 px-4 py-2">
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ __('app.notifications_title') }}</span>

                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllAsRead"
                            class="text-xs text-gray-600 dark:text-gray-300 underline hover:text-gray-900 dark:hover:text-white focus-ring rounded-sm">
                        {{ __('app.notifications_mark_all_read') }}
                    </button>
                @endif
            </div>

            <div class="border-t border-gray-200 dark:border-gray-600"></div>

            @forelse ($notifications as $notification)
                <x-dropdown-link wire:key="notification-{{ $notification->id }}"
                                 href="{{ route('notifications.open', $notification->id) }}"
                                 @class(['font-semibold' => $notification->unread()])>
                    @if ($notification->unread())
                        <span class="sr-only">{{ __('app.notifications_unread') }}:</span>
                    @endif
                    <span class="block">{{ $notification->text() }}</span>
                    <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">{{ $notification->created_at?->diffForHumans() }}</span>
                </x-dropdown-link>
            @empty
                <p class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ __('app.notifications_empty') }}</p>
            @endforelse
        </x-slot>
    </x-dropdown>
</div>
