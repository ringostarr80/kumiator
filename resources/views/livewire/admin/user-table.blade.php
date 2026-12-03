@php($th = 'px-4 py-2 text-left text-xs font-semibold uppercase text-gray-600 dark:text-gray-300')
@php($td = 'px-4 py-2 text-xs text-gray-700 dark:text-gray-200 whitespace-nowrap')
<div>
    @if (session('users_status'))
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ session('users_status') }}
        </div>
    @endif

    <div class="mb-4">
        <label for="filter-pending" class="inline-flex items-center">
            <x-checkbox id="filter-pending" wire:model.live="pending" />
            <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">{{ __('app.users_filter_pending') }}</span>
        </label>
    </div>

    @if ($users->isEmpty())
        {{-- Ohne Filter ist die Liste nie leer, das eigene Konto steht darin. --}}
        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ __('app.users_none_pending') }}
        </p>
    @else
        <div class="mb-4">
            {{ $users->links() }}
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-full divide-y divide-gray-200 dark:divide-gray-700 table-auto">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th scope="col" class="{{ $th }}">{{ __('app.users_name') }}</th>
                        <th scope="col" class="{{ $th }}">{{ __('app.users_email') }}</th>
                        <th scope="col" class="{{ $th }}">{{ __('app.users_roles') }}</th>
                        <th scope="col" class="{{ $th }}">{{ __('app.users_verified') }}</th>
                        <th scope="col" class="{{ $th }}">{{ __('app.users_approved') }}</th>
                        <th scope="col" class="{{ $th }}">{{ __('app.users_created_at') }}</th>
                        @if ($canApprove)
                            <th scope="col" class="{{ $th }}">{{ __('app.users_actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-800">
                    @foreach ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td class="{{ $td }}">{{ $user->name }}</td>
                            <td class="{{ $td }}">{{ $user->email }}</td>
                            <td class="{{ $td }}">{{ $user->getRoleNames()->sort()->implode(', ') ?: '—' }}</td>
                            <td class="{{ $td }}">{{ $user->hasVerifiedEmail() ? __('app.users_yes') : __('app.users_no') }}</td>
                            <td class="{{ $td }}">{{ $user->isApproved() ? __('app.users_yes') : __('app.users_no') }}</td>
                            <td class="{{ $td }}">
                                {{ $user->created_at?->timezone(\App\Enums\AppTimezone::DISPLAY->value)->isoFormat('L') }}
                            </td>
                            @if ($canApprove)
                                <td class="{{ $td }}">
                                    @unless ($user->isApproved())
                                        <x-secondary-button wire:click="approve({{ $user->id }})" wire:loading.attr="disabled">
                                            {{ __('app.users_approve') }}
                                        </x-secondary-button>
                                    @endunless
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif
</div>
